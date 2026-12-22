<?php

namespace App\Providers;

use App\Enums\BlockReason;
use App\Models\BlockedSubmission;
use App\Policies\ActivityPolicy;
use App\Support\Pages\PagePreview;
use App\Support\Value;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Spatie\Activitylog\Models\Activity;

class AppServiceProvider extends ServiceProvider
{
    /** Envios do formulário do Contato por hora, por IP. */
    public const int CONTACT_FORM_PER_HOUR = 5;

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
        $this->configureRateLimiting();

        // Model do pacote (fora de App\Models), então a policy não é descoberta automaticamente.
        Gate::policy(Activity::class, ActivityPolicy::class);
    }

    /**
     * Formulário do Contato: poucos envios por hora por IP. Ao passar do limite, volta
     * para o formulário (com o que foi digitado) e uma mensagem, em vez da página 429.
     */
    private function configureRateLimiting(): void
    {
        RateLimiter::for('contact-form', fn (Request $request): Limit => Limit::perHour(self::CONTACT_FORM_PER_HOUR)
            ->by(Value::string($request->ip()))
            ->response(function (Request $request): RedirectResponse {
                BlockedSubmission::record(BlockReason::RateLimit, $request);

                return back()->withInput()->withErrors(['form' => __('forms.public.too_many')]);
            }));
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
