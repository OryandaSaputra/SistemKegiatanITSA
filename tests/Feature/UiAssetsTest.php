<?php

namespace Tests\Feature;

use Tests\TestCase;

class UiAssetsTest extends TestCase
{
    public function test_login_page_includes_responsive_styles_and_sweetalert2(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('css/itsa.css')
            ->assertSee('sweetalert2@11')
            ->assertSee('js/itsa.js');
    }
}
