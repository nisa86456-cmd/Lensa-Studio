<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PublicBookingRequest extends FormRequest
{
    /**
     * Formulir booking publik terbuka untuk semua pengunjung.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Aturan validasi permintaan sesi dari pelanggan.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'max:20', 'regex:/^[0-9+\-\s]+$/'],
            'email' => ['nullable', 'email', 'max:100'],
            'package_id' => ['required', 'integer', Rule::exists('packages', 'id')->where('is_active', true)],
            'session_date' => ['required', 'date', 'after_or_equal:today'],
            'session_time' => ['required', 'date_format:H:i'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'terms_agreed' => ['accepted'],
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
            'name.required' => 'Nama Anda wajib diisi.',
            'name.max' => 'Nama maksimal 100 karakter.',
            'phone.required' => 'Nomor WhatsApp / telepon wajib diisi.',
            'phone.max' => 'Nomor telepon maksimal 20 karakter.',
            'phone.regex' => 'Nomor telepon hanya boleh berisi angka dan tanda +, -, atau spasi.',
            'email.email' => 'Format alamat email tidak valid.',
            'email.max' => 'Alamat email maksimal 100 karakter.',
            'package_id.required' => 'Silakan pilih paket foto yang diinginkan.',
            'package_id.exists' => 'Paket foto tidak tersedia atau sedang tidak ditawarkan.',
            'session_date.required' => 'Tanggal sesi wajib dipilih.',
            'session_date.date' => 'Tanggal sesi tidak valid.',
            'session_date.after_or_equal' => 'Tanggal sesi tidak boleh di masa lalu.',
            'session_time.required' => 'Jam sesi wajib dipilih.',
            'session_time.date_format' => 'Jam sesi tidak valid.',
            'notes.max' => 'Catatan maksimal 1000 karakter.',
            'terms_agreed.accepted' => 'Anda harus menyetujui Syarat & Ketentuan sebelum memesan.',
        ];
    }
}
