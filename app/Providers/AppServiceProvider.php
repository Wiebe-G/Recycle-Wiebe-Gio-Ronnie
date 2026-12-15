<?php

namespace App\Providers;

use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configureRateLimiting();
    }

    /**
     * Tegen spam: maximaal aantal keer per minuut per klant, met een gewone foutmelding bij het veld.
     */
    protected function configureRateLimiting(): void
    {
        foreach (['bids' => ['price', 20], 'listings' => ['name', 10], 'reports' => ['reason', 10]] as $name => [$field, $max]) {
            RateLimiter::for($name, fn (Request $request) => Limit::perMinute($max)
                ->by((string) $request->user()?->id)
                ->response(fn () => throw ValidationException::withMessages([
                    $field => 'Dit gaat te snel. Wacht een minuut en probeer het opnieuw.',
                ])));
        }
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

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
