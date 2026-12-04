<?php

use App\Models\SocialAccount;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;

function googleUser(string $id, ?string $email, string $name = 'Pengguna Google'): SocialiteUser
{
    return (new SocialiteUser)->map(['id' => $id, 'email' => $email, 'name' => $name]);
}

function fakeGoogle(SocialiteUser $user): void
{
    Socialite::shouldReceive('driver->user')->andReturn($user);
}

describe('daftar dan verifikasi email', function () {
    it('membuat akun berperan user dan mengirim email verifikasi', function () {
        Notification::fake();

        $this->post('/daftar', [
            'name' => 'Pengguna Baru',
            'email' => 'baru@example.test',
            'password' => 'sandi-rahasia',
            'password_confirmation' => 'sandi-rahasia',
        ])->assertRedirect('/email/verifikasi');

        $user = User::where('email', 'baru@example.test')->firstOrFail();
        expect($user->role)->toBe('user')
            ->and($user->hasVerifiedEmail())->toBeFalse()
            ->and(Hash::check('sandi-rahasia', $user->password))->toBeTrue();
        $this->assertAuthenticatedAs($user);
        Notification::assertSentTo($user, VerifyEmail::class);
    });

    it('menolak sandi kurang dari 8 karakter dan email ganda', function () {
        User::factory()->create(['email' => 'ada@example.test']);

        $this->post('/daftar', [
            'name' => 'X',
            'email' => 'ada@example.test',
            'password' => 'pendek',
            'password_confirmation' => 'pendek',
        ])->assertSessionHasErrors(['email', 'password']);

        expect(User::count())->toBe(1);
    });

    it('menolak rute pengguna sebelum email diverifikasi', function () {
        $this->actingAs(User::factory()->unverified()->create())
            ->get('/akun/profil')
            ->assertRedirect('/email/verifikasi');
    });

    it('mengalihkan tamu ke /masuk pada rute pengguna', function () {
        $this->get('/akun/profil')->assertRedirect('/masuk');
    });

    it('memverifikasi email lewat tautan bertanda tangan', function () {
        $user = User::factory()->unverified()->create();
        $url = URL::temporarySignedRoute('verification.verify', now()->addHour(), [
            'id' => $user->id,
            'hash' => sha1($user->getEmailForVerification()),
        ]);

        $this->actingAs($user)->get($url)->assertRedirect('/akun/profil');

        expect($user->fresh()->hasVerifiedEmail())->toBeTrue();
        $this->actingAs($user->fresh())->get('/akun/profil')->assertOk();
    });

    it('menolak tautan verifikasi dengan hash salah', function () {
        $user = User::factory()->unverified()->create();
        $url = URL::temporarySignedRoute('verification.verify', now()->addHour(), ['id' => $user->id, 'hash' => sha1('lain')]);

        $this->actingAs($user)->get($url)->assertForbidden();

        expect($user->fresh()->hasVerifiedEmail())->toBeFalse();
    });

    it('mengirim ulang email verifikasi', function () {
        Notification::fake();
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)->post('/email/verifikasi/kirim')->assertSessionHas('status');

        Notification::assertSentTo($user, VerifyEmail::class);
    });

    it('pengguna belum terverifikasi tetap bisa membuka halaman verifikasi dan keluar', function () {
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)->get('/email/verifikasi')
            ->assertInertia(fn (Assert $page) => $page->component('Auth/VerifyEmail'));
        $this->post('/keluar')->assertRedirect('/masuk');
        $this->assertGuest();
    });
});

describe('masuk dan keluar', function () {
    it('masuk dengan kredensial benar', function () {
        $user = User::factory()->create(['password' => 'sandi-rahasia']);

        $this->post('/masuk', ['email' => $user->email, 'password' => 'sandi-rahasia'])
            ->assertRedirect('/akun/profil');

        $this->assertAuthenticatedAs($user);
    });

    it('menolak kredensial salah tanpa membocorkan field mana yang salah', function () {
        $user = User::factory()->create(['password' => 'sandi-rahasia']);

        $this->post('/masuk', ['email' => $user->email, 'password' => 'salah'])
            ->assertSessionHasErrors(['email' => __('auth.failed')]);

        $this->assertGuest();
    });

    it('akun khusus Google (sandi NULL) tidak bisa masuk dengan sandi', function () {
        $user = User::factory()->create(['password' => null]);

        $this->post('/masuk', ['email' => $user->email, 'password' => ''])->assertSessionHasErrors('password');
        $this->post('/masuk', ['email' => $user->email, 'password' => 'apa-saja'])->assertSessionHasErrors('email');

        $this->assertGuest();
    });

    it('membalas 429 pada percobaan masuk salah ke-6 dalam semenit', function () {
        $user = User::factory()->create();

        foreach (range(1, 5) as $attempt) {
            $this->post('/masuk', ['email' => $user->email, 'password' => 'salah'])->assertStatus(302);
        }

        $this->post('/masuk', ['email' => $user->email, 'password' => 'salah'])->assertStatus(429);
    });

    it('membatasi /daftar dan /sandi/lupa 5 per menit per IP', function (string $path) {
        foreach (range(1, 5) as $attempt) {
            $this->post($path, [])->assertStatus(302);
        }

        $this->post($path, [])->assertStatus(429);
    })->with(['/daftar', '/sandi/lupa']);

    it('keluar mengakhiri sesi', function () {
        $this->actingAs(User::factory()->create())->post('/keluar')->assertRedirect('/masuk');

        $this->assertGuest();
    });

    it('pengguna yang sudah masuk dialihkan dari halaman masuk', function () {
        $this->actingAs(User::factory()->create())->get('/masuk')->assertRedirect('/akun/profil');
    });
});

describe('reset sandi', function () {
    it('mengirim tautan reset ke email terdaftar', function () {
        Notification::fake();
        $user = User::factory()->create();

        $this->post('/sandi/lupa', ['email' => $user->email])->assertSessionHas('status', __('passwords.sent'));

        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use ($user) {
            $mail = $notification->toMail($user);

            return str_contains($mail->actionUrl, '/sandi/reset/'.$notification->token);
        });
    });

    it('memberi pesan yang sama untuk email tak terdaftar', function () {
        Notification::fake();

        $this->post('/sandi/lupa', ['email' => 'tidak-ada@example.test'])->assertSessionHas('status', __('passwords.sent'));

        Notification::assertNothingSent();
    });

    it('mengganti sandi lewat token yang sah', function () {
        Notification::fake();
        $user = User::factory()->create(['password' => 'sandi-lama-1']);
        $this->post('/sandi/lupa', ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use ($user) {
            $this->get('/sandi/reset/'.$notification->token.'?email='.$user->email)
                ->assertInertia(fn (Assert $page) => $page->component('Auth/ResetPassword')->where('token', $notification->token));

            $this->post('/sandi/reset', [
                'token' => $notification->token,
                'email' => $user->email,
                'password' => 'sandi-baru-123',
                'password_confirmation' => 'sandi-baru-123',
            ])->assertRedirect('/masuk')->assertSessionHasNoErrors();

            return true;
        });

        $this->post('/masuk', ['email' => $user->email, 'password' => 'sandi-baru-123'])->assertRedirect('/akun/profil');
        $this->assertAuthenticatedAs($user);
    });

    it('menolak token yang tidak sah', function () {
        $user = User::factory()->create(['password' => 'sandi-lama-1']);

        $this->post('/sandi/reset', [
            'token' => 'token-palsu',
            'email' => $user->email,
            'password' => 'sandi-baru-123',
            'password_confirmation' => 'sandi-baru-123',
        ])->assertSessionHasErrors('email');

        expect(Hash::check('sandi-lama-1', $user->fresh()->password))->toBeTrue();
    });
});

describe('masuk dengan Google', function () {
    it('membuat pengguna baru yang langsung terverifikasi dan menautkan akun', function () {
        fakeGoogle(googleUser('g-100', 'google@example.test', 'Pengguna Google'));

        $this->get('/masuk/google/callback')->assertRedirect('/akun/profil');

        $user = User::where('email', 'google@example.test')->firstOrFail();
        expect($user->hasVerifiedEmail())->toBeTrue()
            ->and($user->password)->toBeNull()
            ->and($user->role)->toBe('user')
            ->and($user->socialAccounts()->where('provider', 'google')->value('provider_id'))->toBe('g-100');
        $this->assertAuthenticatedAs($user);
        $this->get('/akun/profil')->assertOk();
    });

    it('menautkan ke akun email yang sudah ada dan memverifikasinya', function () {
        $existing = User::factory()->unverified()->create(['email' => 'ada@example.test', 'role' => 'curator']);
        fakeGoogle(googleUser('g-200', 'ada@example.test'));

        $this->get('/masuk/google/callback')->assertRedirect('/akun/profil');

        expect(User::count())->toBe(1)
            ->and($existing->fresh()->hasVerifiedEmail())->toBeTrue()
            ->and($existing->fresh()->role)->toBe('curator')
            ->and(SocialAccount::where('user_id', $existing->id)->value('provider_id'))->toBe('g-200');
        $this->assertAuthenticatedAs($existing);
    });

    it('masuk lewat akun sosial yang sudah tertaut tanpa membuat akun baru', function () {
        $user = User::factory()->create();
        $user->socialAccounts()->create(['provider' => 'google', 'provider_id' => 'g-300']);
        fakeGoogle(googleUser('g-300', 'email-berubah@example.test'));

        $this->get('/masuk/google/callback')->assertRedirect('/akun/profil');

        expect(User::count())->toBe(1)->and(SocialAccount::count())->toBe(1);
        $this->assertAuthenticatedAs($user);
    });

    it('kembali ke /masuk dengan pesan bila Google gagal', function () {
        Socialite::shouldReceive('driver->user')->andThrow(new RuntimeException('invalid state'));

        $this->get('/masuk/google/callback')
            ->assertRedirect('/masuk')
            ->assertSessionHasErrors(['email' => __('auth.google_failed')]);

        $this->assertGuest();
    });

    it('menolak profil Google tanpa email', function () {
        fakeGoogle(googleUser('g-400', null));

        $this->get('/masuk/google/callback')->assertRedirect('/masuk')->assertSessionHasErrors('email');

        expect(User::count())->toBe(0);
        $this->assertGuest();
    });
});

describe('profil', function () {
    it('menampilkan profil sendiri tanpa data sensitif lain', function () {
        $user = User::factory()->create(['name' => 'Nama Saya']);

        $this->actingAs($user)->get('/akun/profil')->assertInertia(fn (Assert $page) => $page
            ->component('Account/Profile')
            ->where('profile', ['name' => 'Nama Saya', 'email' => $user->email, 'locale' => 'id'])
            ->where('auth.user', ['name' => 'Nama Saya', 'role' => 'user', 'verified' => true]));
    });

    it('menyimpan nama dan bahasa, tetapi tidak bisa mengubah peran', function () {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->patch('/akun/profil', ['name' => 'Nama Baru', 'locale' => 'en', 'role' => 'admin'])
            ->assertSessionHas('success');

        expect($user->fresh())
            ->name->toBe('Nama Baru')
            ->locale->toBe('en')
            ->role->toBe('user');
    });
});
