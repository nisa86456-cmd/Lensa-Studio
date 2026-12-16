<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StudioProfileRequest extends FormRequest
{
    /**
     * Semua pengguna yang masuk adalah admin studio.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Aturan validasi profil studio.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'studio_name' => ['required', 'string', 'max:100'],
            'studio_phone' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\-\s]+$/'],
            'studio_email' => ['nullable', 'email', 'max:100'],
            'studio_address' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * Pesan validasi dalam bahasa Indonesia.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'studio_name.required' => 'Nama studio wajib diisi.',
            'studio_name.max' => 'Nama studio maksimal 100 karakter.',
            'studio_phone.max' => 'Nomor telepon maksimal 20 karakter.',
            'studio_phone.regex' => 'Nomor telepon hanya boleh berisi angka dan tanda +, -, atau spasi.',
            'studio_email.email' => 'Format alamat email tidak valid.',
            'studio_email.max' => 'Alamat email maksimal 100 karakter.',
            'studio_address.max' => 'Alamat maksimal 255 karakter.',
        ];
    }
}
