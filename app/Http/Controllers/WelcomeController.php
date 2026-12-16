<?php

namespace App\Http\Controllers;

use App\Models\Package;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WelcomeController extends Controller
{
    /**
     * Halaman muka publik berisi katalog paket yang ditawarkan studio.
     */
    public function __invoke(Request $request): View
    {
        return view('welcome', [
            'packages' => Package::query()->active()->orderBy('name')->get(),
            'studio' => [
                'name' => Setting::get('studio_name', config('app.name')),
                'phone' => Setting::get('studio_phone'),
                'email' => Setting::get('studio_email'),
                'address' => Setting::get('studio_address'),
            ],
        ]);
    }
}
