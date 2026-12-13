<?php

namespace App\Http\Requests;

use App\Models\PembayaranSewa;
use App\Models\RekonsiliasiPembayaran;
use App\Models\Sewa;
use App\Services\SiklusSewaService;
use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PembayaranSewaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check() && auth()->user()->isAdmin();
    }

    public function rules(): array
    {
        $pembayaranId = $this->route('pembayaran_sewa')?->id;

        return [
            'sewa_id'           => ['required', 'integer', 'exists:sewa,id'],
            'tanggal_bayar'     => ['required', 'date'],
            'periode_mulai'     => [
                'required',
                'date',
                Rule::unique('pembayaran_sewa', 'periode_mulai')
                    ->where(fn ($q) => $q->where('sewa_id', $this->sewa_id)
                        ->where('periode_selesai', $this->periode_selesai))
                    ->ignore($pembayaranId),
            ],
            'periode_selesai'   => ['required', 'date', 'after_or_equal:periode_mulai'],
            'nominal'           => ['required', 'numeric', 'min:1'],
            'status_verifikasi' => ['required', Rule::in(['menunggu', 'diterima', 'ditolak'])],
            'catatan_admin'     => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $sewa = Sewa::find($this->input('sewa_id'));
            if (! $sewa) {
                return;
            }

            $pembayaran = $this->route('pembayaran_sewa');
            $mulai = Carbon::parse($this->input('periode_mulai'))->toDateString();
            $selesai = Carbon::parse($this->input('periode_selesai'))->toDateString();
            $nominal = (int) $this->input('nominal');
            $kewajiban = (int) $sewa->harga_sewa;

            // Jika pembayaran sudah direkonsiliasi, cegah perubahan yang merusak rekonsiliasi
            if ($pembayaran && $pembayaran->rekonsiliasi()->exists()) {
                if ((int) $this->input('sewa_id') !== (int) $pembayaran->sewa_id) {
                    $validator->errors()->add('sewa_id', 'Kontrak sewa tidak dapat diubah karena pembayaran ini sudah direkonsiliasi.');
                    return;
                }

                if (
                    $mulai !== Carbon::parse($pembayaran->periode_mulai)->toDateString()
                    || $selesai !== Carbon::parse($pembayaran->periode_selesai)->toDateString()
                    || $nominal !== (int) $pembayaran->nominal
                    || $this->input('status_verifikasi') === 'ditolak'
                ) {
                    $validator->errors()->add('periode_mulai', 'Pembayaran yang sudah direkonsiliasi tidak dapat diubah periode, nominal, atau ditolak karena akan merusak data rekonsiliasi.');
                    return;
                }

                return;
            }

            if ($nominal !== $kewajiban) {
                $validator->errors()->add(
                    'nominal',
                    'Nominal pembayaran harus tepat sama dengan harga sewa satu siklus sebesar Rp ' . number_format($kewajiban, 0, ',', '.') . '.'
                );
            }

            if (! app(SiklusSewaService::class)->isValidCycle($sewa, $mulai, $selesai)) {
                $validator->errors()->add(
                    'periode_mulai',
                    'Periode pembayaran harus cocok persis dengan salah satu siklus sewa yang berlaku.'
                );
                return;
            }

            $adaRekonsiliasi = RekonsiliasiPembayaran::where('sewa_id', $sewa->id)
                ->whereDate('siklus_mulai', $mulai)
                ->whereDate('siklus_selesai', $selesai)
                ->when($pembayaran, fn ($q) => $q->where('pembayaran_sewa_id', '!=', $pembayaran->id))
                ->exists();

            if ($adaRekonsiliasi) {
                $validator->errors()->add(
                    'periode_mulai',
                    'Siklus ini sudah ditempati oleh rekonsiliasi pembayaran historis lain.'
                );
                return;
            }

            $bentrokAktif = PembayaranSewa::where('sewa_id', $sewa->id)
                ->whereDate('periode_mulai', $mulai)
                ->whereDate('periode_selesai', $selesai)
                ->whereIn('status_verifikasi', ['menunggu', 'diterima'])
                ->when($pembayaran, fn ($q) => $q->where('id', '!=', $pembayaran->id))
                ->exists();

            if ($bentrokAktif) {
                $validator->errors()->add(
                    'periode_mulai',
                    'Siklus ini sudah memiliki pembayaran aktif (menunggu atau diterima).'
                );
            }
        });
    }

    public function messages(): array
    {
        return [
            'sewa_id.required'               => 'Kontrak sewa wajib dipilih.',
            'sewa_id.exists'                 => 'Kontrak sewa tidak ditemukan.',
            'tanggal_bayar.required'         => 'Tanggal bayar wajib diisi.',
            'periode_mulai.required'         => 'Periode mulai wajib diisi.',
            'periode_mulai.unique'           => 'Pembayaran untuk periode ini pada kontrak sewa terpilih sudah pernah dicatat.',
            'periode_selesai.required'       => 'Periode selesai wajib diisi.',
            'periode_selesai.after_or_equal' => 'Periode selesai harus sama atau setelah periode mulai.',
            'nominal.required'               => 'Nominal pembayaran wajib diisi.',
            'nominal.min'                    => 'Nominal pembayaran minimal Rp 1.',
            'status_verifikasi.required'     => 'Status verifikasi wajib dipilih.',
            'status_verifikasi.in'           => 'Status verifikasi harus salah satu dari: menunggu, diterima, atau ditolak.',
        ];
    }
}
