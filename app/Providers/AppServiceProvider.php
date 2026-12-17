<?php

namespace App\Providers;

use App\Domain\Performance\Models\PerformanceEvidence;
use App\Domain\Performance\Models\PerformanceOutputEntryEvidence;
use App\Domain\Performance\Models\PerformancePeriodOutput;
use App\Domain\Shared\Models\File;
use App\Domain\Shared\Models\ModuleDocument;
use App\Domain\Shared\Models\ModuleFolder;
use App\Policies\FilePolicy;
use App\Policies\ModuleDocumentPolicy;
use App\Policies\ModuleFolderPolicy;
use App\Policies\PerformanceEvidencePolicy;
use App\Policies\PerformanceOutputEntryEvidencePolicy;
use App\Policies\PerformancePeriodOutputPolicy;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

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
        $this->registerPolicies();
        $this->registerRateLimiters();
    }

    private function registerPolicies(): void
    {
        Gate::policy(File::class, FilePolicy::class);
        Gate::policy(ModuleFolder::class, ModuleFolderPolicy::class);
        Gate::policy(ModuleDocument::class, ModuleDocumentPolicy::class);
        Gate::policy(PerformanceEvidence::class, PerformanceEvidencePolicy::class);
        Gate::policy(PerformanceOutputEntryEvidence::class, PerformanceOutputEntryEvidencePolicy::class);
        Gate::policy(PerformancePeriodOutput::class, PerformancePeriodOutputPolicy::class);
    }

    private function registerRateLimiters(): void
    {
        RateLimiter::for('login', function (Request $request) {
            $key = $request->input('username', 'unknown').'|'.$request->ip();

            return Limit::perMinute(5)->by($key);
        });
    }
}
