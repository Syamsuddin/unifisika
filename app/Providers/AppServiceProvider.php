<?php

namespace App\Providers;

use App\Models\Experiment;
use App\Models\OpenProblem;
use App\Models\Relation;
use App\Models\Theory;
use App\Models\Variable;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Relations\Relation as MorphRelation;
use Illuminate\Http\Request;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // claims/revisions.subject_type memakai nama pendek docs/07, bukan nama kelas PHP.
        MorphRelation::morphMap([
            'theory' => Theory::class,
            'experiment' => Experiment::class,
            'open_problem' => OpenProblem::class,
            'variable' => Variable::class,
            'relation' => Relation::class,
        ]);

        // docs/21: /masuk, /daftar, /sandi/lupa dibatasi 5/menit per IP, dihitung per rute.
        RateLimiter::for('auth', fn (Request $request) => Limit::perMinute(5)->by($request->ip().'|'.$request->path()));

        // Surel dikirim dalam locale penerima (User::preferredLocale), teks dari lang/{id,en}/mail.php.
        VerifyEmail::toMailUsing(fn (object $notifiable, string $url) => (new MailMessage)
            ->subject(__('mail.verify.subject'))
            ->line(__('mail.verify.line'))
            ->action(__('mail.verify.action'), $url)
            ->line(__('mail.verify.ignore')));

        ResetPassword::toMailUsing(fn (object $notifiable, string $token) => (new MailMessage)
            ->subject(__('mail.reset.subject'))
            ->line(__('mail.reset.line'))
            ->action(__('mail.reset.action'), route('password.reset', ['token' => $token, 'email' => $notifiable->getEmailForPasswordReset()]))
            ->line(__('mail.reset.expire', ['count' => config('auth.passwords.users.expire')]))
            ->line(__('mail.reset.ignore')));
    }
}
