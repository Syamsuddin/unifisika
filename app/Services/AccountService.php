<?php

namespace App\Services;

use App\Models\SocialAccount;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Alur akun docs/06 P4. Tidak menyentuh request/sesi (docs/08): login dilakukan controller.
 */
class AccountService
{
    public function register(string $name, string $email, string $password, string $locale): User
    {
        $user = User::create([
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'locale' => $locale,
        ]);

        event(new Registered($user));

        return $user;
    }

    /**
     * Cari akun sosial → bila email sudah terdaftar, tautkan → bila baru, buat pengguna.
     * Email Google sudah diverifikasi penyedia, jadi pengguna dianggap terverifikasi (docs/21).
     */
    public function resolveSocialUser(string $provider, string $providerId, ?string $email, ?string $name, string $locale): User
    {
        $linked = SocialAccount::where('provider', $provider)->where('provider_id', $providerId)->first();
        if ($linked) {
            return $this->markVerified($linked->user);
        }

        if (blank($email)) {
            throw new InvalidArgumentException('Penyedia tidak mengirim alamat email.');
        }

        return DB::transaction(function () use ($provider, $providerId, $email, $name, $locale) {
            $user = User::where('email', $email)->first()
                ?? User::create(['name' => $name ?: $email, 'email' => $email, 'locale' => $locale]);

            $user->socialAccounts()->create(['provider' => $provider, 'provider_id' => $providerId]);

            return $this->markVerified($user);
        });
    }

    public function updateProfile(User $user, string $name, string $locale): User
    {
        $user->update(['name' => $name, 'locale' => $locale]);

        return $user;
    }

    public function updateLocale(User $user, string $locale): void
    {
        $user->update(['locale' => $locale]);
    }

    private function markVerified(User $user): User
    {
        if (! $user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
        }

        return $user;
    }
}
