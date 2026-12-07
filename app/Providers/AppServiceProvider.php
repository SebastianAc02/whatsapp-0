<?php

namespace App\Providers;

use App\WhatsApp\EvolutionGateway;
use App\WhatsApp\FakeGateway;
use App\WhatsApp\WhatsAppGateway;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(WhatsAppGateway::class, fn () => config('envios.gateway') === 'fake'
            ? new FakeGateway
            : new EvolutionGateway);
    }

    public function boot(): void
    {
        Model::preventLazyLoading(! $this->app->isProduction());
    }
}
