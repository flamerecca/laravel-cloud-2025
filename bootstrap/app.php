<?php

use App\Http\Middleware\EnsureTokenIsValid;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: [
            __DIR__.'/../routes/web/announcement.php',
            __DIR__.'/../routes/web/web.php',
            __DIR__.'/../routes/web/web_user.php',
            __DIR__.'/../routes/web/web_customer.php',
            __DIR__.'/../routes/web/card.php',
            __DIR__.'/../routes/web/assignment.php',
            __DIR__.'/../routes/web/crypt.php',
            __DIR__.'/../routes/web/newsletter.php',
            __DIR__.'/../routes/web/course.php',
            __DIR__.'/../routes/web/simon.php',
            __DIR__.'/../routes/web/boids.php',
            __DIR__.'/../routes/web/donut.php',
            __DIR__.'/../routes/web/fallback.php',
        ],
        api: [
            __DIR__.'/../routes/api/announcement.php',
            __DIR__.'/../routes/api/ping.php',
            __DIR__.'/../routes/api/fizzbuzz.php',
            __DIR__.'/../routes/api/is_power_of.php',
            __DIR__.'/../routes/api/convert_to_roman.php',
            __DIR__.'/../routes/api/is_prime.php',
            __DIR__.'/../routes/api/day_of_the_week.php',
            __DIR__.'/../routes/api/customers.php',
            __DIR__.'/../routes/api/leap_year.php',
            __DIR__.'/../routes/api/shuffle_the_array.php',
            __DIR__.'/../routes/api/short_url.php',
            __DIR__.'/../routes/api/slow_order.php',
            __DIR__.'/../routes/api/transform_array_by_parity.php',
            __DIR__.'/../routes/api/three_divisors.php',
            __DIR__.'/../routes/api/roman_convert_to_integer.php',
            __DIR__.'/../routes/api/valid_parentheses.php',
            __DIR__.'/../routes/api/submission.php',
            __DIR__.'/../routes/api/gcd.php',
            __DIR__.'/../routes/api/first-bad-version.php',
            __DIR__.'/../routes/api/n8n_order.php',
        ],
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // One-click unsubscribe from mail clients posts without a CSRF token; the signed URL is the proof.
        $middleware->validateCsrfTokens(except: ['newsletter/unsubscribe']);

        $middleware->alias([
            'token.check' => EnsureTokenIsValid::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
