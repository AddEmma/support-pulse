<?php

namespace App\Providers;

use App\Contracts\TriageProviderInterface;
use App\Services\Triage\HttpAiTriageProvider;
use App\Services\Triage\RuleBasedTriageProvider;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(TriageProviderInterface::class, function ($app): TriageProviderInterface {
            $driver = config('supportpulse.ai_driver', 'rule');

            if ($driver === 'http') {
                return $app->make(HttpAiTriageProvider::class);
            }

            return $app->make(RuleBasedTriageProvider::class);
        });
    }

    public function boot(): void
    {
        //
    }
}
