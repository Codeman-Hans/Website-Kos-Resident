<?php

namespace App\Http\Requests;

use App\Models\Kamar;
use App\Models\Sewa;
use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SewaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check() && auth()->user()->isAdmin();
    }

    public function rules(): array
    {
        $sewaId = $this->route('sewa')?->id;

        return [
            'pengajuan_id' => [
                'required',
                'integer',
                'exists:pengajuan,id',
                Rule::unique('sewa', 'pengajuan_id')->ignore($sewaId),
            ],
            'kamar_id' => [
                'required',
                'integer',
                'exists:kamar,id',
            ],
            'penghuni_id' => [
                'required',
                'integer',
                'exists:penghuni,id',
            ],
            'tanggal_mulai' => [
                'required',
                'date',
            ],
            'tanggal_selesai' => [
                'nullable',
                'date',
                'after_or_equal:tanggal_mulai',
            ],
            'harga_sewa' => [
                'required',
                'numeric',
                'min:1',
            ],
            'pola_bayar' => [
                'required',
                'in:tahunan,semester,bulanan',
            ],
            'status_sewa' => [
                'required',
                'in:aktif,selesai',
            ],
        ];
    }

    /**
     * Validasi tambahan setelah aturan dasar:
     * 1. Cegah kontrak sewa aktif ganda pada kamar yang sama.
     * 2. Tolak transisi aktif -> selesai lewat form edit (wajib lewat sewa.checkout).
     * 3. Kunci harga_sewa, pola_bayar, dan tanggal_mulai jika sudah ada pembayaran.
     */
    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $sewa = $this->route('sewa');
            $sewaId = $sewa?->id;
            $kamarId = $this->input('kamar_id');
            $statusSewa = $this->input('status_sewa');

            if ($statusSewa === 'aktif' && $kamarId) {
                $adaSewaAktifLain = Sewa::where('kamar_id', $kamarId)
                    ->where('status_sewa', 'aktif')
                    ->when($sewaId, fn ($q) => $q->where('id', '!=', $sewaId))
                    ->exists();

                if ($adaSewaAktifLain) {
                    $validator->errors()->add('status_sewa', 'Kamar ini masih memiliki kontrak sewa aktif lain. Selesaikan kontrak sewa sebelumnya terlebih dahulu.');
                }
            }

            if ($sewa) {
                if ($sewa->status_sewa === 'aktif' && $statusSewa === 'selesai') {
                    $validator->errors()->add('status_sewa', 'Penutupan kontrak sewa aktif hanya dapat dilakukan melalui aksi Checkout Resmi pada halaman Detail Sewa.');
                }

                if ($sewa->pembayaran()->exists()) {
                    if ($this->filled('harga_sewa') && (int) $this->input('harga_sewa') !== (int) $sewa->harga_sewa) {
                        $validator->errors()->add('harga_sewa', 'Harga sewa tidak dapat diubah karena kontrak sudah memiliki riwayat pembayaran.');
                    }

                    if ($this->filled('pola_bayar') && $this->input('pola_bayar') !== $sewa->pola_bayar) {
                        $validator->errors()->add('pola_bayar', 'Pola bayar tidak dapat diubah karena kontrak sudah memiliki riwayat pembayaran.');
                    }

                    if ($this->filled('tanggal_mulai')) {
                        $tglInput = Carbon::parse($this->input('tanggal_mulai'))->toDateString();
                        $tglAsli = Carbon::parse($sewa->tanggal_mulai)->toDateString();
                        if ($tglInput !== $tglAsli) {
                            $validator->errors()->add('tanggal_mulai', 'Tanggal mulai sewa tidak dapat diubah karena kontrak sudah memiliki riwayat pembayaran.');
                        }
                    }
                }
            }
        });
    }

    public function messages(): array
    {
        return [
            'pengajuan_id.required'          => 'Pengajuan sewa wajib dipilih.',
            'pengajuan_id.exists'            => 'Pengajuan sewa tidak ditemukan.',
            'pengajuan_id.unique'            => 'Pengajuan sewa ini sudah terikat dengan kontrak sewa lain.',
            'kamar_id.required'              => 'Kamar wajib dipilih.',
            'kamar_id.exists'                => 'Kamar tidak ditemukan.',
            'penghuni_id.required'           => 'Penghuni wajib dipilih.',
            'penghuni_id.exists'             => 'Penghuni tidak ditemukan.',
            'tanggal_mulai.required'         => 'Tanggal mulai sewa wajib diisi.',
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai sewa harus sama atau setelah tanggal mulai.',
            'harga_sewa.required'            => 'Harga sewa wajib diisi.',
            'pola_bayar.required'            => 'Pola bayar wajib dipilih.',
            'pola_bayar.in'                  => 'Pola bayar harus tahunan, semester, atau bulanan.',
            'status_sewa.required'           => 'Status sewa wajib dipilih.',
            'status_sewa.in'                 => 'Status sewa harus berupa aktif atau selesai.',
        ];
    }
}
