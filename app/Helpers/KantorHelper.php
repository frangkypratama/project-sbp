<?php

use App\Models\ProfilKantor;

if (! function_exists('kantor')) {
    /**
     * Akses Profil Kantor dari mana saja (controller, model, view).
     *
     *   kantor()                  → instance ProfilKantor
     *   kantor('kota')            → "Banda Aceh"
     *   kantor()->kopKantor()     → nama kantor huruf kapital untuk kop surat
     */
    function kantor(?string $field = null): mixed
    {
        $profil = ProfilKantor::current();

        return $field === null ? $profil : $profil->{$field};
    }
}
