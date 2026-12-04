<?php

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

it('memakai id sebagai bahasa bawaan', function () {
    $this->get('/masuk')->assertInertia(fn (Assert $page) => $page->where('locale', 'id'));
});

it('pengalih bahasa menyimpan pilihan pengunjung di sesi dan mengubah antarmuka', function () {
    $this->from('/masuk')->post('/bahasa', ['locale' => 'en'])->assertRedirect('/masuk');

    $this->assertEquals('en', session('locale'));
    $this->get('/masuk')->assertInertia(fn (Assert $page) => $page->where('locale', 'en'));
});

it('teks sisi server mengikuti bahasa pilihan', function () {
    $this->post('/bahasa', ['locale' => 'en']);
    $this->post('/masuk', ['email' => 'tidak-ada@example.test', 'password' => 'salah'])
        ->assertSessionHasErrors(['email' => 'These credentials do not match our records.']);

    $this->post('/bahasa', ['locale' => 'id']);
    $this->post('/masuk', ['email' => 'tidak-ada@example.test', 'password' => 'salah'])
        ->assertSessionHasErrors(['email' => 'Email atau sandi tidak cocok.']);
});

it('pilihan pengguna yang masuk tersimpan di users.locale dan bertahan lintas sesi', function () {
    $user = User::factory()->create(['locale' => 'id', 'password' => 'sandi-rahasia']);

    $this->actingAs($user)->post('/bahasa', ['locale' => 'en']);
    expect($user->fresh()->locale)->toBe('en');

    $this->post('/keluar');
    $this->flushSession();
    $this->post('/masuk', ['email' => $user->email, 'password' => 'sandi-rahasia']);

    $this->get('/akun/profil')->assertInertia(fn (Assert $page) => $page->where('locale', 'en'));
});

it('users.locale mengalahkan pilihan sesi', function () {
    $user = User::factory()->create(['locale' => 'en']);

    $this->withSession(['locale' => 'id'])->actingAs($user)
        ->get('/akun/profil')
        ->assertInertia(fn (Assert $page) => $page->where('locale', 'en'));
});

it('menolak bahasa selain id dan en', function () {
    $this->post('/bahasa', ['locale' => 'fr'])->assertSessionHasErrors('locale');

    expect(session('locale'))->toBeNull();
    $this->get('/masuk')->assertInertia(fn (Assert $page) => $page->where('locale', 'id'));
});

it('email verifikasi dikirim dalam bahasa pendaftar', function () {
    Notification::fake();

    $this->post('/bahasa', ['locale' => 'en']);
    $this->post('/daftar', [
        'name' => 'Reader',
        'email' => 'reader@example.test',
        'password' => 'sandi-rahasia',
        'password_confirmation' => 'sandi-rahasia',
    ]);

    $user = User::where('email', 'reader@example.test')->firstOrFail();
    expect($user->locale)->toBe('en');
    Notification::assertSentTo($user, VerifyEmail::class, function ($notification, $channels, $notifiable, $locale) {
        return $locale === 'en';
    });
});
