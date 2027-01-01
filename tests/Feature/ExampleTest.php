<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_the_application_redirects_to_the_login_page(): void
    {
        $this->withoutVite();
        $this->get('/')->assertRedirectToRoute('login');
        $this->get(route('login'))->assertOk()->assertViewIs('login');
    }
}
