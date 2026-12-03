<?php

namespace App\Providers;

use App\Actions\Fortify\CreateNewUser;
use App\Actions\Fortify\ResetUserPassword;
use App\Actions\Fortify\UpdateUserPassword;
use App\Actions\Fortify\UpdateUserProfileInformation;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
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
        Fortify::createUsersUsing(CreateNewUser::class);
        Fortify::updateUserProfileInformationUsing(UpdateUserProfileInformation::class);
        Fortify::updateUserPasswordsUsing(UpdateUserPassword::class);
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);

        // RateLimiter::for('login', function (Request $request) {
        //     $throttleKey = Str::transliterate(Str::lower($request->input(Fortify::username())).'|'.$request->ip());

        //     return Limit::perMinute(5)->by($throttleKey);
        // });

        // Rate limiter per email e IP address, con un massimo di 5 tentativi al minuto per account e 20 tentativi al minuto per IP
        RateLimiter::for('login', function (Request $request) {

            $email = Str::transliterate(
                Str::lower((string) $request->input(Fortify::username()))
            );

            return [

                Limit::perMinute(5)->by('login-account-ip:' . $email . '|' . $request->ip()),

                Limit::perMinute(20)->by('login-ip:' . $request->ip()),
            ];
        });

        RateLimiter::for('two-factor', function (Request $request) {

            return Limit::perMinute(5)->by($request->session()->get('login.id'));
        });

        Fortify::loginView(function () {

            return view('auth.login');
        });

        Fortify::registerView(function () {

            return view('auth.register');
        });

// Log degli evento di login, con ID utente, email e IP address
        Event::listen(Login::class, function (Login $event): void {
            Log::info('user.login', [
                'user_id' => $event->user->id,
                'email' => $event->user->email,
                'ip' => request()->ip(),
            ]);
        });

// Log degli evento di logout, con ID utente, email e IP address
        Event::listen(Logout::class, function (Logout $event): void {
            Log::info('user.logout', [
                'user_id' => $event->user->id,
                'email' => $event->user->email,
                'ip' => request()->ip(),
            ]);
        });
        
    }
}
