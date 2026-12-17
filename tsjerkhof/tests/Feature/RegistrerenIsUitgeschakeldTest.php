<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class RegistrerenIsUitgeschakeldTest extends TestCase
{
    use RefreshDatabase;

    public function test_registreren_bestaat_niet(): void
    {
        $this->assertFalse(Route::has('register'));
        $this->post('/register', ['name' => 'x', 'email' => 'x@voorbeeld.nl', 'password' => 'geheim123', 'password_confirmation' => 'geheim123']);
        $this->assertSame(0, User::count());
    }
}
