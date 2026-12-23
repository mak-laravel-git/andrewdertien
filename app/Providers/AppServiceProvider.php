<?php

namespace App\Providers;

use App\Support\Mail\MailSettings;
use App\Support\Payments\FeeSettings;
use App\Support\Payments\StripeSettings;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(StripeSettings::class);
        $this->app->singleton(FeeSettings::class);
        $this->app->singleton(MailSettings::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configureMail();
    }

    /**
     * Send email through the mailbox saved in the dashboard. The settings are only read when an
     * email is about to be sent, and again before each job, because a queue worker keeps running
     * long after an admin changes them.
     */
    protected function configureMail(): void
    {
        $this->callAfterResolving('mail.manager', fn () => $this->app->make(MailSettings::class)->apply());

        Queue::before(fn () => $this->app->make(MailSettings::class)->apply());
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(
            fn (): ?Password => app()->isProduction()
                ? Password::min(8)
                    ->mixedCase()
                    ->letters()
                    ->numbers()
                    ->symbols()
                    ->uncompromised()
                : null,
        );
    }
}
