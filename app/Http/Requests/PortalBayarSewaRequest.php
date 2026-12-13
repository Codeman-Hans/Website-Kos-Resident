<?php

namespace App\Http\Requests;

use App\Models\PembayaranSewa;
use App\Models\RekonsiliasiPembayaran;
use App\Services\SiklusSewaService;
use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;

class PortalBayarSewaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check() && auth()->user()->isPenghuni();
    }

    public function rules(): array
    {
        return [
            'tanggal_bayar'   => ['required', 'date', 'before_or_equal:today'],
            'periode_mulai'   => ['required', 'date'],
            'periode_selesai' => ['required', 'date', 'after_or_equal:periode_mulai'],
            'nominal'         => ['required', 'numeric', 'min:1'],
            'bukti_transfer'  => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $sewa = auth()->user()?->penghuni?->sewa()->where('status_sewa', 'aktif')->first();
            if (! $sewa) {
                return;
            }

            $kewajiban = (int) $sewa->harga_sewa;
            if ((int) $this->input('nominal') !== $kewajiban) {
                $validator->errors()->add(
                    'nominal',
                    'Nominal pembayaran harus tepat sama dengan harga sewa satu siklus sebesar Rp ' . number_format($kewajiban, 0, ',', '.') . '.'
                );
            }

            $mulai = Carbon::parse($this->input('periode_mulai'))->toDateString();
            $selesai = Carbon::parse($this->input('periode_selesai'))->toDateString();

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
                ->exists();

            if ($adaRekonsiliasi) {
                $validator->errors()->add(
                    'periode_mulai',
                    'Siklus ini telah ditempati oleh pembayaran historis yang direkonsiliasi Admin. Silakan hubungi Admin untuk penyelesaian konflik.'
                );
                return;
            }

            $adaPembayaranAktif = PembayaranSewa::where('sewa_id', $sewa->id)
                ->whereDate('periode_mulai', $mulai)
                ->whereDate('periode_selesai', $selesai)
                ->whereIn('status_verifikasi', ['menunggu', 'diterima'])
                ->exists();

            if ($adaPembayaranAktif) {
                $validator->errors()->add(
                    'periode_mulai',
                    'Pembayaran sewa untuk periode ini sudah diajukan dan sedang menunggu verifikasi atau sudah diterima.'
                );
            }
        });
    }

    public function messages(): array
    {
        return [
            'tanggal_bayar.required'         => 'Tanggal transfer pembayaran wajib diisi.',
            'tanggal_bayar.date'             => 'Format tanggal transfer tidak valid.',
            'tanggal_bayar.before_or_equal'  => 'Tanggal transfer tidak boleh melebihi hari ini.',
            'periode_mulai.required'         => 'Periode mulai sewa wajib diisi.',
            'periode_selesai.required'       => 'Periode selesai sewa wajib diisi.',
            'periode_selesai.after_or_equal' => 'Periode selesai sewa harus sama atau setelah tanggal mulai.',
            'nominal.required'               => 'Nominal transfer wajib diisi.',
            'nominal.numeric'                => 'Nominal transfer harus berupa angka.',
            'nominal.min'                    => 'Nominal transfer minimal Rp 1.',
            'bukti_transfer.required'        => 'File bukti transfer wajib diunggah.',
            'bukti_transfer.file'            => 'Bukti transfer harus berupa berkas valid.',
            'bukti_transfer.mimes'           => 'Bukti transfer harus berformat JPG, PNG, atau PDF.',
            'bukti_transfer.max'             => 'Ukuran file bukti transfer maksimal 2 MB.',
        ];
    }
}
