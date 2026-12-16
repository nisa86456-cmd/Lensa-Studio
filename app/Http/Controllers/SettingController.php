<?php

namespace App\Http\Controllers;

use App\Http\Requests\PasswordUpdateRequest;
use App\Http\Requests\StudioProfileRequest;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SettingController extends Controller
{
    /**
     * Halaman pengaturan studio.
     */
    public function edit(): View
    {
        return view('settings.edit', [
            'studio' => [
                'name' => Setting::get('studio_name', config('app.name')),
                'phone' => Setting::get('studio_phone'),
                'email' => Setting::get('studio_email'),
                'address' => Setting::get('studio_address'),
            ],
        ]);
    }

    /**
     * Simpan profil studio.
     */
    public function update(StudioProfileRequest $request): RedirectResponse
    {
        Setting::put('studio_name', $request->validated('studio_name'));
        Setting::put('studio_phone', $request->validated('studio_phone'));
        Setting::put('studio_email', $request->validated('studio_email'));
        Setting::put('studio_address', $request->validated('studio_address'));

        return redirect()
            ->route('settings.edit')
            ->with('status', 'Profil studio berhasil diperbarui.');
    }

    /**
     * Ganti kata sandi pengguna yang sedang masuk.
     */
    public function updatePassword(PasswordUpdateRequest $request): RedirectResponse
    {
        $request->user()->update([
            'password' => $request->validated('password'),
        ]);

        return redirect()
            ->route('settings.edit')
            ->with('status', 'Kata sandi berhasil diperbarui.');
    }
}
