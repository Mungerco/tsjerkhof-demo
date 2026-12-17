<?php

namespace Tests\Feature;

use Tests\TestCase;

class RegistrerenIsUitgeschakeldTest extends TestCase
{
    public function test_registreren_bestaat_niet(): void
    {
        $this->get('/register')->assertNotFound();
        $this->post('/register', ['name' => 'x', 'email' => 'x@voorbeeld.nl', 'password' => 'geheim123', 'password_confirmation' => 'geheim123'])->assertNotFound();
    }
}
