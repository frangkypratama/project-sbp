<?php

namespace Tests\Feature;

use Tests\TestCase;

class HalamanUtamaTest extends TestCase
{
    public function test_user_login_bisa_membuka_dashboard(): void
    {
        $this->loginSebagaiAdmin();

        $this->get('/')->assertOk();
    }

    public function test_tamu_diarahkan_ke_halaman_login(): void
    {
        $this->get('/')->assertRedirect();
    }
}
