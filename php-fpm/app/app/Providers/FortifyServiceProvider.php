<?php

namespace App\Providers;

use App\Actions\Fortify\CreateNewUser;
use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Laravel\Fortify\Fortify;

class FortifyServiceProvider extends ServiceProvider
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
        $this->configureActions();
        $this->configureViews();
        $this->configureRateLimiting();
    }

    /**
     * Configure Fortify actions.
     */
    private function configureActions(): void
    {
        Fortify::createUsersUsing(CreateNewUser::class);

        Fortify::authenticateUsing(function (Request $request): ?User {
            $login = $request->string('login')->lower()->toString();
            $credentials = str_contains($login, '@')
                ? ['email' => $login, 'login' => null]
                : ['login' => $login];
            $credentials['password'] = $request->string('password')->toString();

            $provider = Auth::createUserProvider(config('auth.guards.web.provider'));
            $user = $provider?->retrieveByCredentials($credentials);

            Log::channel('mylog')->debug(
                'FortifyServiceProvifer',
                [
                    "\nrequest : " => $request,
                    "\nlogin : " => $login,
                    "\ncredentials : " => $credentials,
                    "\nuser : " => $user,
                    "\nemail : " => null,
                ]
            );

            if (! $user instanceof User || ! $provider->validateCredentials($user, $credentials)) {
                return null;
            }

            $provider->rehashPasswordIfRequired($user, $credentials);

            return $user;
        });
    }

    /**
     * Configure Fortify views.
     */
    private function configureViews(): void
    {
        Fortify::loginView(fn (Request $request) => Inertia::render('auth/login', [
            'status' => $request->session()->get('status'),
        ]));

        Fortify::registerView(fn () => Inertia::render('auth/register', [
            'passwordRules' => Password::defaults()->toPasswordRulesString(),
        ]));

        Fortify::confirmPasswordView(fn () => Inertia::render('auth/confirm-password'));
    }

    /**
     * Configure rate limiting.
     */
    private function configureRateLimiting(): void
    {

        RateLimiter::for('login', function (Request $request) {
            $login = $request->input(Fortify::username());
            $login = is_string($login) ? Str::lower($login) : '';
            $throttleKey = Str::transliterate($login.'|'.$request->ip());

            return Limit::perMinute(5)->by($throttleKey);
        });
    }
}
