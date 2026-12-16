<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PackageRequest extends FormRequest
{
    /**
     * Semua pengguna yang masuk adalah admin studio.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Ubah nilai checkbox menjadi boolean sebelum divalidasi.
     */
    protected function prepareForValidation(): void
    {
        $this->merge(['is_active' => $this->boolean('is_active')]);
    }

    /**
     * Aturan validasi paket foto.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100', Rule::unique('packages', 'name')->ignore($this->route('package'))],
            'description' => ['nullable', 'string', 'max:1000'],
            'price' => ['required', 'integer', 'min:0'],
            'duration_minutes' => ['required', 'integer', 'in:30,60,90,120,180,240'],
            'is_active' => ['required', 'boolean'],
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
            'name.required' => 'Nama paket wajib diisi.',
            'name.max' => 'Nama paket maksimal 100 karakter.',
            'name.unique' => 'Nama paket sudah dipakai.',
            'description.max' => 'Deskripsi maksimal 1000 karakter.',
            'price.required' => 'Harga paket wajib diisi.',
            'price.integer' => 'Harga paket harus berupa angka.',
            'price.min' => 'Harga paket tidak boleh negatif.',
            'duration_minutes.required' => 'Durasi sesi wajib dipilih.',
            'duration_minutes.in' => 'Durasi sesi tidak valid.',
            'is_active.required' => 'Status aktif wajib dipilih.',
        ];
    }
}
