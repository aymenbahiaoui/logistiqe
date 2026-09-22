<?php

namespace App\Providers;

use App\Models\StockMovement;
use App\Observers\StockMovementObserver;
use App\Services\Narrative\Clients\AnthropicClient;
use App\Services\Narrative\Contracts\LlmClient;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Couche IA narrative (Prompt 15) — Anthropic is the only provider
        // wired for now; App\Services\Narrative\NarrativeService only ever
        // depends on the LlmClient contract, so swapping providers later
        // means rebinding this one line.
        $this->app->bind(LlmClient::class, AnthropicClient::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Vite::prefetch(concurrency: 3);

        // Agent Stock: recompute a product's stock classification whenever
        // a stock movement is recorded for it (see StockMovementObserver's
        // docblock for the debounce strategy).
        StockMovement::observe(StockMovementObserver::class);
    }
}
