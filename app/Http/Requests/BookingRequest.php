<?php

namespace App\Http\Requests;

use App\Enums\BookingStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BookingRequest extends FormRequest
{
    /**
     * Semua pengguna yang masuk adalah admin studio.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Aturan validasi booking.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'client_id' => ['required', 'integer', Rule::exists('clients', 'id')],
            'package_id' => ['required', 'integer', Rule::exists('packages', 'id')],
            'session_date' => ['required', 'date'],
            'session_time' => ['required', 'date_format:H:i'],
            'price' => ['required', 'integer', 'min:0'],
            'status' => ['required', Rule::enum(BookingStatus::class)],
            'notes' => ['nullable', 'string', 'max:1000'],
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
            'client_id.required' => 'Klien wajib dipilih.',
            'client_id.exists' => 'Klien yang dipilih tidak ditemukan.',
            'package_id.required' => 'Paket foto wajib dipilih.',
            'package_id.exists' => 'Paket foto yang dipilih tidak ditemukan.',
            'session_date.required' => 'Tanggal sesi wajib diisi.',
            'session_date.date' => 'Format tanggal sesi tidak valid.',
            'session_time.required' => 'Jam sesi wajib diisi.',
            'session_time.date_format' => 'Format jam sesi tidak valid.',
            'price.required' => 'Harga wajib diisi.',
            'price.integer' => 'Harga harus berupa angka.',
            'price.min' => 'Harga tidak boleh negatif.',
            'status' => 'Status booking tidak valid.',
            'notes.max' => 'Catatan maksimal 1000 karakter.',
        ];
    }
}
