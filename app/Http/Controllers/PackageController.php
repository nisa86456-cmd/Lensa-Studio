<?php

namespace App\Http\Controllers;

use App\Http\Requests\PackageRequest;
use App\Models\Package;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PackageController extends Controller
{
    /**
     * Katalog paket foto studio.
     */
    public function index(): View
    {
        $packages = Package::query()
            ->withCount('bookings')
            ->orderBy('name')
            ->get();

        return view('packages.index', [
            'packages' => $packages,
        ]);
    }

    /**
     * Formulir paket foto baru.
     */
    public function create(): View
    {
        return view('packages.create', [
            'package' => new Package,
        ]);
    }

    /**
     * Simpan paket foto baru.
     */
    public function store(PackageRequest $request): RedirectResponse
    {
        $package = Package::create($request->validated());

        return redirect()
            ->route('packages.index')
            ->with('status', 'Paket '.$package->name.' berhasil dibuat.');
    }

    /**
     * Formulir ubah paket foto.
     */
    public function edit(Package $package): View
    {
        return view('packages.edit', [
            'package' => $package,
        ]);
    }

    /**
     * Perbarui paket foto.
     */
    public function update(PackageRequest $request, Package $package): RedirectResponse
    {
        $package->update($request->validated());

        return redirect()
            ->route('packages.index')
            ->with('status', 'Paket '.$package->name.' berhasil diperbarui.');
    }

    /**
     * Hapus paket foto yang belum pernah dipakai booking.
     */
    public function destroy(Package $package): RedirectResponse
    {
        try {
            $package->delete();
        } catch (QueryException) {
            return redirect()
                ->route('packages.index')
                ->with('error', 'Paket '.$package->name.' tidak dapat dihapus karena masih dipakai booking. Nonaktifkan saja bila tidak lagi ditawarkan.');
        }

        return redirect()
            ->route('packages.index')
            ->with('status', 'Paket '.$package->name.' berhasil dihapus.');
    }
}
