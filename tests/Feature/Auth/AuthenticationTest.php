<?php

use App\Models\User;
use Illuminate\Support\Facades\RateLimiter;
use Laravel\Fortify\Features;

test('login screen can be rendered', function () {
    $response = $this->get(route('login'));

    $response->assertOk();
});

test('users can authenticate using username and password', function () {
    $user = User::factory()->create(['username' => 'petugas']);

    $response = $this->post(route('login.store'), [
        'username' => 'petugas',
        'password' => 'password',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect('/admin/tamu');
});

test('users with two factor enabled are redirected to two factor challenge', function () {
    $this->skipUnlessFortifyHas(Features::twoFactorAuthentication());

    Features::twoFactorAuthentication([
        'confirm' => true,
        'confirmPassword' => true,
    ]);

    $user = User::factory()->withTwoFactor()->create(['username' => 'petugas']);

    $response = $this->post(route('login'), [
        'username' => 'petugas',
        'password' => 'password',
    ]);

    $response->assertRedirect(route('two-factor.login'));
    $response->assertSessionHas('login.id', $user->id);
    $this->assertGuest();
});

test('users can not authenticate with invalid password', function () {
    $user = User::factory()->create(['username' => 'petugas']);

    $this->post(route('login.store'), [
        'username' => 'petugas',
        'password' => 'wrong-password',
    ]);

    $this->assertGuest();
});

test('users can logout', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post(route('logout'));

    $response->assertRedirect(route('home'));

    $this->assertGuest();
});

test('users are rate limited', function () {
    $user = User::factory()->create(['username' => 'petugas']);

    RateLimiter::increment(md5('login'.implode('|', ['petugas', '127.0.0.1'])), amount: 5);

    $response = $this->post(route('login.store'), [
        'username' => 'petugas',
        'password' => 'wrong-password',
    ]);

    $response->assertTooManyRequests();
});
