<?php

namespace App\Providers;

use Anthropic\Client as AnthropicClient;
use App\Models\Branch;
use App\Models\CandidateScore;
use App\Models\Claim;
use App\Models\Equation;
use App\Models\Experiment;
use App\Models\OpenProblem;
use App\Models\Person;
use App\Models\Regime;
use App\Models\Relation;
use App\Models\Theory;
use App\Models\Variable;
use App\Observers\GraphCacheObserver;
use App\Support\Llm\AnthropicDriver;
use App\Support\Llm\FakeDriver;
use App\Support\Llm\LlmClient;
use GuzzleHttp\Client as GuzzleClient;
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
    public function register(): void
    {
        // docs/08: LlmClient + driver dari .env (`LLM_DRIVER`); tes memakai `fake` (docs/13).
        $this->app->bind(LlmClient::class, function () {
            $config = config('services.llm');
            if ($config['driver'] === 'fake') {
                return new FakeDriver;
            }

            return new AnthropicDriver(
                new AnthropicClient(apiKey: $config['api_key'] ?: null, requestOptions: [
                    'transporter' => new GuzzleClient(['timeout' => $config['timeout']]),
                ]),
                $config['model'],
                $config['max_tokens'],
            );
        });
    }

    public function boot(): void
    {
        // claims/revisions.subject_type memakai nama pendek docs/07, bukan nama kelas PHP.
        MorphRelation::morphMap([
            'theory' => Theory::class,
            'experiment' => Experiment::class,
            'open_problem' => OpenProblem::class,
            'person' => Person::class,
            'variable' => Variable::class,
            'relation' => Relation::class,
            'candidate_score' => CandidateScore::class,
            'regime' => Regime::class,
        ]);

        // Entitas yang membentuk /graf.json. Tulis pivot lewat DB::table tidak memicu observer: bila tak ada
        // model yang ikut tertulis di transaksi yang sama, Service wajib memanggil GraphService::flush().
        $graphModels = [
            Branch::class, Theory::class, Equation::class, Experiment::class,
            OpenProblem::class, Variable::class, Relation::class, Claim::class,
        ];
        foreach ($graphModels as $model) {
            $model::observe(GraphCacheObserver::class);
        }

        // docs/21: /masuk, /daftar, /sandi/lupa dibatasi 5/menit per IP, dihitung per rute.
        RateLimiter::for('auth', fn (Request $request) => Limit::perMinute(5)->by($request->ip().'|'.$request->path()));

        // docs/21: POST /akun/usulan dibatasi 20/jam per pengguna.
        RateLimiter::for('proposals', fn (Request $request) => Limit::perHour(20)->by((string) $request->user()?->id));

        // docs/21: POST /jalur dibatasi 60/menit per IP (juga bagi pengguna yang masuk).
        RateLimiter::for('path', fn (Request $request) => Limit::perMinute(60)->by($request->ip()));

        // docs/21: POST /tanya dibatasi 10/menit dan 100/hari per IP (kunci dibedakan agar kedua batas terhitung sendiri).
        RateLimiter::for('ask', fn (Request $request) => [
            Limit::perMinute(10)->by('minute|'.$request->ip()),
            Limit::perDay(100)->by('day|'.$request->ip()),
        ]);

        // docs/21: /api/v1/* dibatasi 60/menit per IP [ASUMSI docs/02]; lewat batas → 429 amplop JSON.
        RateLimiter::for('api-v1', fn (Request $request) => Limit::perMinute(60)->by($request->ip()));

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
