<?php

namespace Dashed\DashedCore\Classes;

use Closure;
use ReflectionFunction;
use ReflectionNamedType;
use ReflectionProperty;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Exceptions\ReportableHandler;

/**
 * Sends exceptions to Flare for every Dashed site. spatie/laravel-flare (v1 to v3) only reports through a
 * reportable callback that the app itself must register (Flare::handles() in bootstrap/app.php); most sites never
 * did, so no error reached Flare (1-12-2026). This registers it once the exception handler is resolved, unless the
 * site already has one (no double reports).
 */
final class FlareReporting
{
    private const FLARE_CLIENT = 'Spatie\\FlareClient\\Flare';

    private const FACADE = 'Spatie\\LaravelFlare\\Facades\\Flare';

    public static function register(Application $app): void
    {
        $app->afterResolving(ExceptionHandler::class, static function ($handler): void {
            self::koppel($handler);
        });

        if ($app->resolved(ExceptionHandler::class)) {
            self::koppel($app->make(ExceptionHandler::class));
        }
    }

    public static function koppel(mixed $handler): void
    {
        $handler = self::uitpakken($handler);

        if (! class_exists(self::FACADE) || ! class_exists(Exceptions::class) || ! method_exists($handler, 'reportable')) {
            return;
        }

        if (self::heeftCallback($handler)) {
            return;
        }

        (self::FACADE)::handles(new Exceptions($handler));
    }

    /** Is a Flare reportable callback (closure returning the Flare client) already registered on this handler? */
    public static function heeftCallback(mixed $handler): bool
    {
        try {
            $handler = self::uitpakken($handler);

            if (! property_exists($handler, 'reportCallbacks')) {
                return false;
            }

            $callbacks = (new ReflectionProperty($handler, 'reportCallbacks'))->getValue($handler);

            foreach ($callbacks as $callback) {
                if (! $callback instanceof ReportableHandler) {
                    continue;
                }

                $closure = (new ReflectionProperty($callback, 'callback'))->getValue($callback);

                if (! $closure instanceof Closure) {
                    continue;
                }

                $type = (new ReflectionFunction($closure))->getReturnType();

                if ($type instanceof ReflectionNamedType && ltrim($type->getName(), '\\') === self::FLARE_CLIENT) {
                    return true;
                }
            }
        } catch (\Throwable) {
            return false;
        }

        return false;
    }

    /** In the console Collision wraps the app's handler (as Flare's own tester also unwraps). */
    private static function uitpakken(mixed $handler): mixed
    {
        if (is_object($handler) && property_exists($handler, 'appExceptionHandler')) {
            try {
                return (new ReflectionProperty($handler, 'appExceptionHandler'))->getValue($handler);
            } catch (\Throwable) {
                return $handler;
            }
        }

        return $handler;
    }
}
