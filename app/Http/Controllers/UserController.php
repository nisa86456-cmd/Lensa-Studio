<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Http\Requests\UserRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class UserController extends Controller
{
    /**
     * Daftar akun staf yang dapat mengakses panel studio.
     */
    public function index(): View
    {
        return view('users.index', [
            'users' => User::query()->orderBy('name')->paginate(10),
        ]);
    }

    /**
     * Formulir akun pengguna baru.
     */
    public function create(): View
    {
        return view('users.create', [
            'user' => new User,
        ]);
    }

    /**
     * Simpan akun pengguna baru.
     */
    public function store(UserRequest $request): RedirectResponse
    {
        $user = User::create($request->safe()->except(['password_confirmation']));

        return redirect()
            ->route('users.index')
            ->with('status', 'Akun '.$user->name.' berhasil dibuat.');
    }

    /**
     * Formulir ubah akun pengguna.
     */
    public function edit(User $user): View
    {
        return view('users.edit', [
            'user' => $user,
        ]);
    }

    /**
     * Perbarui akun pengguna.
     */
    public function update(UserRequest $request, User $user): RedirectResponse
    {
        $role = UserRole::from($request->validated('role'));

        if ($this->demotesLastSuperAdmin($user, $role)) {
            return redirect()
                ->route('users.edit', $user)
                ->with('error', 'Tidak dapat menurunkan peran admin super terakhir. Buat admin super lain terlebih dahulu.');
        }

        $user->fill($request->safe()->except(['password', 'password_confirmation']));

        if ($request->validated('password') !== null) {
            $user->password = $request->validated('password');
        }

        $user->save();

        return redirect()
            ->route('users.index')
            ->with('status', 'Akun '.$user->name.' berhasil diperbarui.');
    }

    /**
     * Hapus akun pengguna lain.
     */
    public function destroy(User $user): RedirectResponse
    {
        if ($user->is(auth()->user())) {
            return redirect()
                ->route('users.index')
                ->with('error', 'Anda tidak dapat menghapus akun Anda sendiri.');
        }

        $userName = $user->name;
        $user->delete();

        return redirect()
            ->route('users.index')
            ->with('status', 'Akun '.$userName.' berhasil dihapus.');
    }

    /**
     * Apakah perubahan akan menurunkan admin super terakhir sekaligus.
     */
    private function demotesLastSuperAdmin(User $user, UserRole $role): bool
    {
        if (! $user->isSuperAdmin() || $role === UserRole::SuperAdmin) {
            return false;
        }

        return User::query()->where('role', UserRole::SuperAdmin->value)->count() === 1;
    }
}
