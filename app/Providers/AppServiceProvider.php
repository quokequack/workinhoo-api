<?php

namespace App\Providers;

use App\Models\Avaliacao\Avaliacao;
use App\Models\Orcamento\Acordo;
use App\Models\Orcamento\PrestadorOrcamento;
use App\Models\Prestador\Portfolio;
use App\Observers\AcordoObserver;
use App\Observers\AvaliacaoObserver;
use App\Observers\SolicitacaoObserver;
use App\Policies\PortfolioPolicy;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        if (app()->environment('production')) {
            URL::forceScheme('https');
            $this->app['request']->server->set('HTTPS', 'on');
        }
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        JsonResource::withoutWrapping();

        Gate::policy(Portfolio::class, PortfolioPolicy::class);
        PrestadorOrcamento::observe(SolicitacaoObserver::class);
        Acordo::observe(AcordoObserver::class);
        Avaliacao::observe(AvaliacaoObserver::class);
    }
}
