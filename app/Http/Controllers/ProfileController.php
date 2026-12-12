<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class ProfileController extends Controller
{
    /**
     * Halaman profil milik user yang sedang login (bukan untuk mengelola user lain).
     */
    public function edit(Request $request)
    {
        $user = $request->user()->load('petugas');

        return view('profile.edit', compact('user'));
    }

    /**
     * Update nama sendiri. NIP (username) sengaja tidak bisa diubah lewat sini
     * karena itu identitas login yang dikelola lewat User Management.
     */
    public function update(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
        ], [
            'required' => ':attribute wajib diisi.',
            'string' => ':attribute harus berupa teks.',
            'max' => ':attribute maksimal :max karakter.',
        ], [
            'name' => 'Nama',
        ]);

        $request->user()->update([
            'name' => $request->name,
        ]);

        return redirect()->route('profile.edit')->with('success', 'Profil berhasil diperbarui.');
    }

    /**
     * Ubah password sendiri. Wajib memasukkan password saat ini sebagai verifikasi.
     */
    public function updatePassword(Request $request)
    {
        $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(8), 'different:current_password', Rule::notIn([(string) $request->user()->nip])],
        ], [
            'different' => ':attribute harus berbeda dari password saat ini.',
            'not_in' => ':attribute tidak boleh sama dengan NIP.',
            'required' => ':attribute wajib diisi.',
            'confirmed' => 'Konfirmasi :attribute tidak cocok.',
            'min' => ':attribute minimal :min karakter.',
            'current_password.current_password' => 'Password saat ini yang Anda masukkan salah.',
        ], [
            'current_password' => 'Password saat ini',
            'password' => 'Password baru',
        ]);

        $request->user()->forceFill([
            'password' => $request->password,
            'must_change_password' => false,
        ])->save();

        return redirect()->route('profile.edit')->with('success', 'Password berhasil diubah.');
    }
}
