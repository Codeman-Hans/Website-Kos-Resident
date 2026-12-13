<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AdminUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check() && auth()->user()->isPemilik();
    }

    public function rules(): array
    {
        $adminId = $this->route('admin')?->id;

        $passwordRules = $this->isMethod('POST')
            ? ['required', 'string', 'min:8']
            : ['nullable', 'string', 'min:8'];

        return [
            'nama'      => ['required', 'string', 'max:255'],
            'email'     => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($adminId),
            ],
            'password'  => $passwordRules,
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'nama.required'     => 'Nama admin wajib diisi.',
            'nama.max'          => 'Nama admin maksimal 255 karakter.',
            'email.required'    => 'Email admin wajib diisi.',
            'email.email'       => 'Format email tidak valid.',
            'email.unique'      => 'Email sudah digunakan oleh akun lain.',
            'password.required' => 'Password wajib diisi untuk akun admin baru.',
            'password.min'      => 'Password minimal 8 karakter.',
        ];
    }
}
