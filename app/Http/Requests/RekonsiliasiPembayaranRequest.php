<?php

namespace App\Http\Requests;

use App\Services\SiklusSewaService;
use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;

class RekonsiliasiPembayaranRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check() && auth()->user()->isAdmin();
    }

    public function rules(): array
    {
        return [
            'sewa_id'             => ['nullable', 'integer'],
            'siklus_mulai'        => ['required', 'date'],
            'siklus_selesai'      => ['required', 'date', 'after_or_equal:siklus_mulai'],
            'catatan_pemeriksaan' => ['required', 'string', 'max:1000'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $pembayaran = $this->route('pembayaran_sewa');
            $sewa = $pembayaran?->sewa;

            if (! $pembayaran || ! $sewa) {
                $validator->errors()->add('siklus_mulai', 'Data pembayaran atau kontrak sewa tidak ditemukan.');
                return;
            }

            if ($this->filled('sewa_id') && (int) $this->input('sewa_id') !== (int) $pembayaran->sewa_id) {
                $validator->errors()->add('sewa_id', 'Kontrak sewa tidak sesuai dengan data pembayaran.');
                return;
            }

            $siklusService = app(SiklusSewaService::class);
            $mulai = Carbon::parse($this->input('siklus_mulai'))->toDateString();
            $selesai = Carbon::parse($this->input('siklus_selesai'))->toDateString();

            if (! $siklusService->isValidCycle($sewa, $mulai, $selesai)) {
                $validator->errors()->add('siklus_mulai', 'Siklus target tidak valid untuk kontrak sewa ini menurut perhitungan siklus anniversary.');
            }
        });
    }

    public function messages(): array
    {
        return [
            'siklus_mulai.required'        => 'Tanggal mulai siklus target wajib diisi.',
            'siklus_mulai.date'            => 'Format tanggal mulai siklus tidak valid.',
            'siklus_selesai.required'      => 'Tanggal selesai siklus target wajib diisi.',
            'siklus_selesai.date'          => 'Format tanggal selesai siklus tidak valid.',
            'siklus_selesai.after_or_equal'=> 'Tanggal selesai siklus harus sama atau setelah tanggal mulai siklus.',
            'catatan_pemeriksaan.required' => 'Catatan pemeriksaan wajib diisi.',
            'catatan_pemeriksaan.max'      => 'Catatan pemeriksaan maksimal 1000 karakter.',
        ];
    }
}
