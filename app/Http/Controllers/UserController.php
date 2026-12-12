<?php

namespace App\Http\Controllers;

use App\Models\Petugas;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $userData = User::with(['petugas', 'role'])->orderBy('name', 'asc')->paginate(10);

        // Hanya petugas yang belum punya akun yang ditawarkan saat menambah user baru.
        $petugasOptions = Petugas::whereDoesntHave('user')->orderBy('nama', 'asc')->get();
        $roles = Role::orderBy('label')->get();
        $defaultRoleId = Role::where('name', 'user')->value('id');

        return view('user-management.index', compact('userData', 'petugasOptions', 'roles', 'defaultRoleId'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'nip' => ['required', 'string', 'max:20', Rule::unique('users', 'nip')],
            'role_id' => ['required', Rule::exists('roles', 'id')],
            'petugas_id' => [
                'nullable',
                Rule::exists('petugas', 'id')->whereNull('deleted_at'),
                Rule::unique('users', 'petugas_id'),
            ],
        ]);

        $user = new User([
            'name' => $request->name,
            'nip' => $request->nip,
            'role_id' => $request->role_id,
            'petugas_id' => $request->petugas_id ?: null,
        ]);
        $password = $user->aturPasswordAwal();

        return redirect()->route('user-management.index')
            ->with('success', 'Akun user berhasil ditambahkan.')
            ->with('password_awal', ['nama' => $user->name, 'nip' => $user->nip, 'password' => $password]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, User $user)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'nip' => ['required', 'string', 'max:20', Rule::unique('users', 'nip')->ignore($user->id)],
            'role_id' => ['required', Rule::exists('roles', 'id')],
            'petugas_id' => [
                'nullable',
                Rule::exists('petugas', 'id')->whereNull('deleted_at'),
                Rule::unique('users', 'petugas_id')->ignore($user->id),
            ],
        ]);

        // Minimal satu admin harus tetap ada: admin terakhir tidak boleh diturunkan rolenya.
        if ($this->isLastRemainingAdmin($user)) {
            $newRole = Role::find($request->role_id);
            if (! $newRole || ! $newRole->is_admin) {
                return redirect()->route('user-management.index')->with('error', 'Role tidak bisa diturunkan: ini admin terakhir, minimal 1 admin harus tetap ada di sistem.');
            }
        }

        $user->update([
            'name' => $request->name,
            'nip' => $request->nip,
            'role_id' => $request->role_id,
            'petugas_id' => $request->petugas_id ?: null,
        ]);

        return redirect()->route('user-management.index')->with('success', 'Akun user berhasil diperbarui.');
    }

    /**
     * Reset password akun ke password acak baru (wajib diganti saat login).
     */
    public function resetPassword(User $user)
    {
        $password = $user->aturPasswordAwal();

        return redirect()->route('user-management.index')
            ->with('success', 'Password '.$user->name.' berhasil direset.')
            ->with('password_awal', ['nama' => $user->name, 'nip' => $user->nip, 'password' => $password]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, User $user)
    {
        // Log aktivitas mencatat user yang sedang login sebagai pelaku (FK ke users),
        // jadi menghapus akun sendiri akan gagal di database.
        if ($user->id === $request->user()->id) {
            return redirect()->route('user-management.index')->with('error', 'Anda tidak bisa menghapus akun Anda sendiri.');
        }

        if ($this->isLastRemainingAdmin($user)) {
            return redirect()->route('user-management.index')->with('error', 'Akun tidak bisa dihapus: ini admin terakhir, minimal 1 admin harus tetap ada di sistem.');
        }

        $user->delete();

        return redirect()->route('user-management.index')->with('success', 'Akun user berhasil dihapus.');
    }

    /**
     * True bila $user adalah satu-satunya user admin (role is_admin) di seluruh sistem.
     */
    private function isLastRemainingAdmin(User $user): bool
    {
        if (! $user->role?->is_admin) {
            return false;
        }

        return User::whereHas('role', fn ($q) => $q->where('is_admin', true))->count() === 1;
    }
}
