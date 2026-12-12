<?php

namespace App\Http\Controllers;

use App\Models\ProfilKantor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Halaman System → Profil Kantor (khusus admin): identitas kantor yang dipakai
 * di kop surat, nomor dokumen, tanda tangan, dan nama aplikasi.
 */
class ProfilKantorController extends Controller
{
    public function edit(): View
    {
        $profil = ProfilKantor::query()->findOrFail(1);

        return view('profil-kantor.edit', [
            'profil' => $profil,
            'label' => ProfilKantor::LABEL,
            'wajib' => ProfilKantor::WAJIB,
            'contohNomor' => $profil->nomor('SBP', 12, now()->year, 'kantor').' · '.$profil->nomor('BA', 12, now()->year, 'seksi', 'RIKSA'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $profil = ProfilKantor::query()->findOrFail(1);

        $data = $request->validate(
            ProfilKantor::rules() + [
                'logo' => 'nullable|image|mimes:png,jpg,jpeg|max:2048',
                'hapus_logo' => 'nullable|boolean',
            ],
            [
                'kode_nomor_kantor.regex' => 'Kode nomor hanya boleh berisi huruf, angka, titik, dan tanda hubung.',
                'kode_nomor_seksi.regex' => 'Kode nomor hanya boleh berisi huruf, angka, titik, dan tanda hubung.',
                'logo.image' => 'Logo harus berupa gambar.',
                'logo.mimes' => 'Logo harus berformat PNG atau JPG.',
                'logo.max' => 'Ukuran logo maksimal 2 MB.',
            ],
            ProfilKantor::LABEL + ['logo' => 'Logo Kantor'],
        );

        $logoLama = $profil->logo_path;

        if ($request->hasFile('logo')) {
            $file = $request->file('logo');
            $data['logo_path'] = $file->storeAs('profil-kantor', 'logo-'.Str::random(20).'.'.$file->extension(), ProfilKantor::LOGO_DISK);
        } elseif ($request->boolean('hapus_logo')) {
            $data['logo_path'] = null;
        }

        unset($data['logo'], $data['hapus_logo']);
        $profil->update($data);

        if ($logoLama && $logoLama !== $profil->logo_path) {
            Storage::disk(ProfilKantor::LOGO_DISK)->delete($logoLama);
        }

        return redirect()->route('profil-kantor.edit')->with('success', 'Profil kantor berhasil disimpan.');
    }

    /**
     * Sajikan logo unggahan (disimpan di disk privat). Sengaja bisa diakses tanpa
     * login karena logo juga tampil di halaman login.
     */
    public function logo(): Response
    {
        $profil = ProfilKantor::current();

        if (! $profil->punyaLogoUnggahan()) {
            return redirect(asset(ProfilKantor::LOGO_BAWAAN));
        }

        return Storage::disk(ProfilKantor::LOGO_DISK)->response($profil->logo_path, null, [
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }
}
