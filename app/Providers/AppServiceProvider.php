<?php

namespace App\Providers;

use App\Listeners\DeleteOriginalAfterConversionsListener;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Laravel\Fortify\Fortify;
use OpenAI\Client;
use Spatie\MediaLibrary\Conversions\Events\ConversionHasBeenCompletedEvent;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        Fortify::ignoreRoutes();

        $this->app->singleton(Client::class, fn () => \OpenAI::factory()
            ->withApiKey(config('services.openai.key'))
            ->withHttpClient(new \GuzzleHttp\Client(['timeout' => 60, 'connect_timeout' => 10]))
            ->make()
        );
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->defineGates();
        $this->configureRouteBindings();

        Event::listen(ConversionHasBeenCompletedEvent::class, DeleteOriginalAfterConversionsListener::class);
    }

    protected function configureRouteBindings(): void
    {
        Route::bind('customer', fn ($value) => User::role('customer')->findOrFail($value));
    }

    protected function defineGates(): void
    {
        Gate::define('ai.access', fn ($user) => $user->hasPermissionTo('ai.text.create') || $user->hasPermissionTo('ai.image.create'));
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
