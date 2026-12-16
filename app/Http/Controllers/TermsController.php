<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use Illuminate\View\View;

class TermsController extends Controller
{
    /**
     * Halaman syarat dan ketentuan layanan studio untuk pengunjung publik.
     */
    public function __invoke(): View
    {
        return view('terms', [
            'studio' => [
                'name' => Setting::get('studio_name', config('app.name')),
                'phone' => Setting::get('studio_phone'),
                'email' => Setting::get('studio_email'),
                'address' => Setting::get('studio_address'),
            ],
        ]);
    }
}
