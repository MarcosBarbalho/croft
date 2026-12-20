<?php

namespace App\Providers;

use App\Policies\ActivityPolicy;
use App\Support\Pages\PagePreview;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Spatie\Activitylog\Models\Activity;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Um por requisição: o middleware ResolvePagePreview liga na pré-visualização assinada.
        $this->app->scoped(PagePreview::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configurePasswordRules();

        // Model do pacote (fora de App\Models), então a policy não é descoberta automaticamente.
        Gate::policy(Activity::class, ActivityPolicy::class);
    }

    /**
     * Regra única de senha forte, usada no comando de criação de usuário e no painel.
     * Em produção também recusa senhas que já apareceram em vazamentos (Have I Been Pwned).
     */
    private function configurePasswordRules(): void
    {
        Password::defaults(function (): Password {
            $rule = Password::min(8)->mixedCase()->numbers();

            return $this->app->isProduction() ? $rule->uncompromised() : $rule;
        });
    }
}
