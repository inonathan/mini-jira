<?php

namespace App\Providers;

use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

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
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        // Signale les requêtes N+1 dès le développement.
        Model::preventLazyLoading(! app()->isProduction());

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        // Mêmes exigences partout : 12 caractères, majuscules, minuscules, chiffres et symboles.
        // La vérification des fuites connues (HaveIBeenPwned) appelle un service externe : production seulement.
        Password::defaults(fn (): Password => app()->isProduction()
            ? Password::min(12)->mixedCase()->letters()->numbers()->symbols()->uncompromised()
            : Password::min(12)->mixedCase()->letters()->numbers()->symbols(),
        );

        // Les formulaires publics (inscription, mot de passe oublié…) sont limités par adresse IP.
        RateLimiter::for('auth-forms', fn (Request $request): Limit => $request->isMethod('POST')
            ? Limit::perMinute(10)->by($request->ip())
            : Limit::none(),
        );

        // Chaque clic sur « Essayer la démo » crée un compte, une équipe et des tickets : on limite par adresse IP.
        RateLimiter::for('demo', fn (Request $request): Limit => Limit::perHour((int) config('demo.per_hour'))->by($request->ip()));
    }
}
