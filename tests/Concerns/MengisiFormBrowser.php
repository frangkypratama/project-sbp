<?php

namespace Tests\Concerns;

use Laravel\Dusk\Browser;

/**
 * Pengisi form untuk test Dusk: mengisi semua field wajib yang masih kosong DAN TERLIHAT.
 * Field tersembunyi (misalnya di dalam modal yang tertutup) sengaja tidak disentuh, supaya
 * field `required` tersembunyi yang memblokir submit di browser tetap ketahuan sebagai
 * kegagalan test, bukan tertutupi oleh pengisi ini.
 */
trait MengisiFormBrowser
{
    /**
     * @return list<string> id field yang diisi otomatis (berguna untuk debugging)
     */
    protected function isiFieldWajibKosong(Browser $browser, string $formSelector): array
    {
        // Browser::script() tidak meneruskan argumen, jadi nilainya disisipkan lewat json_encode.
        $selector = json_encode($formSelector, JSON_THROW_ON_ERROR);
        $hariIni = json_encode(date('Y-m-d'), JSON_THROW_ON_ERROR);

        $script = <<<JS
            const form = document.querySelector({$selector});
            const hariIni = {$hariIni};
            const diisi = [];
            form.querySelectorAll('input[required], select[required], textarea[required]').forEach(el => {
                if (['hidden', 'file', 'checkbox', 'radio'].includes(el.type)) return;
                if (!el.getClientRects().length) return; // tersembunyi: biarkan, biar ketahuan
                if (el.tagName === 'SELECT') {
                    const terpilih = el.selectedOptions[0];
                    if (el.value !== '' && terpilih && !terpilih.disabled) return;
                    const opsi = [...el.options].find(o => o.value !== '' && !o.disabled);
                    if (!opsi) return;
                    el.value = opsi.value;
                } else {
                    if (el.value !== '') return;
                    el.value = el.type === 'date' ? hariIni
                        : el.type === 'time' ? '10:00'
                        : el.type === 'number' ? '1'
                        : 'Isian uji browser';
                }
                el.dispatchEvent(new Event('input', { bubbles: true }));
                el.dispatchEvent(new Event('change', { bubbles: true }));
                diisi.push(el.id || el.name);
            });
            return diisi;
        JS;

        return $browser->script($script)[0];
    }
}
