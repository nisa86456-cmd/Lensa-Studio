<?php

namespace App\Http\Controllers;

use App\Http\Requests\ClientRequest;
use App\Models\Client;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\View\View;

class ClientController extends Controller
{
    /**
     * Daftar klien studio beserta jumlah bookingnya.
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));

        $clients = Client::sortedByName($search)->loadCount('bookings');

        $perPage = 10;
        $page = max(1, (int) $request->query('page', 1));
        $clients = new LengthAwarePaginator(
            $clients->forPage($page, $perPage),
            $clients->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()],
        );

        return view('clients.index', [
            'clients' => $clients,
            'search' => $search,
        ]);
    }

    /**
     * Formulir klien baru.
     */
    public function create(): View
    {
        return view('clients.create', [
            'client' => new Client,
        ]);
    }

    /**
     * Simpan klien baru.
     */
    public function store(ClientRequest $request): RedirectResponse
    {
        $client = Client::create($request->validated());

        return redirect()
            ->route('clients.index')
            ->with('status', 'Klien '.$client->name.' berhasil ditambahkan.');
    }

    /**
     * Formulir ubah data klien.
     */
    public function edit(Client $client): View
    {
        return view('clients.edit', [
            'client' => $client,
        ]);
    }

    /**
     * Perbarui data klien.
     */
    public function update(ClientRequest $request, Client $client): RedirectResponse
    {
        $client->update($request->validated());

        return redirect()
            ->route('clients.index')
            ->with('status', 'Data klien '.$client->name.' berhasil diperbarui.');
    }

    /**
     * Hapus klien yang tidak memiliki booking.
     */
    public function destroy(Client $client): RedirectResponse
    {
        try {
            $client->delete();
        } catch (QueryException) {
            return redirect()
                ->route('clients.index')
                ->with('error', 'Klien '.$client->name.' tidak dapat dihapus karena masih memiliki booking.');
        }

        return redirect()
            ->route('clients.index')
            ->with('status', 'Klien '.$client->name.' berhasil dihapus.');
    }
}
