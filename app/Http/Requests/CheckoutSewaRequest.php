<?php

namespace App\Http\Requests;

use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;

class CheckoutSewaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check() && auth()->user()->isAdmin();
    }

    public function rules(): array
    {
        $sewa = $this->route('sewa');
        $tanggalMulai = $sewa?->tanggal_mulai
            ? Carbon::parse($sewa->tanggal_mulai)->toDateString()
            : null;

        $tanggalRules = ['required', 'date', 'before_or_equal:today'];
        if ($tanggalMulai) {
            $tanggalRules[] = 'after_or_equal:' . $tanggalMulai;
        }

        return [
            'tanggal_checkout' => $tanggalRules,
            'catatan_checkout' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'tanggal_checkout.required'        => 'Tanggal checkout wajib diisi.',
            'tanggal_checkout.date'            => 'Format tanggal checkout tidak valid.',
            'tanggal_checkout.after_or_equal'  => 'Tanggal checkout tidak boleh lebih awal dari tanggal mulai sewa.',
            'tanggal_checkout.before_or_equal' => 'Tanggal checkout tidak boleh melebihi tanggal hari ini.',
            'catatan_checkout.max'             => 'Catatan checkout maksimal 1000 karakter.',
        ];
    }
}
