<?php

namespace App\Providers;

use App\Contracts\SmsSender;
use App\Services\Sms\AfricasTalkingSmsSender;
use App\Services\Sms\CreditedSmsSender;
use App\Services\Sms\LogSmsSender;
use App\Support\CurrentAccount;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // scoped = one instance per request (and reset between queued jobs).
        $this->app->scoped(CurrentAccount::class);

        // Real SMS when Africa's Talking is configured, otherwise written to the log.
        // Landlord messages use the account's SMS credits either way.
        $this->app->bind(SmsSender::class, function () {
            $inner = config('services.africastalking.api_key') && config('services.africastalking.username')
                ? new AfricasTalkingSmsSender
                : new LogSmsSender;

            return new CreditedSmsSender($inner);
        });
    }

    public function boot(): void
    {
        // OTP: 3 codes per phone per 10 minutes, 10 per IP per hour.
        RateLimiter::for('otp', function (Request $request) {
            return [
                Limit::perMinutes(10, 3)->by('otp-phone:'.$request->input('phone')),
                Limit::perHour(10)->by('otp-ip:'.$request->ip()),
            ];
        });

        RateLimiter::for('login', fn (Request $request) => Limit::perMinute(5)->by($request->ip()));
    }
}
