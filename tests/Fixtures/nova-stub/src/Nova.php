<?php

namespace Laravel\Nova;

use Illuminate\Routing\RouteRegistrar;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Laravel\Nova\Events\ServingNova;

/**
 * Test-only stand-in for Laravel\Nova\Nova (only the methods packages call).
 */
class Nova
{
    /** @var array<int, Tool> */
    public static array $tools = [];

    /** @var array<string, string> */
    public static array $scripts = [];

    /** @var array<string, string> */
    public static array $styles = [];

    public static function tools(array $tools): static
    {
        static::$tools = array_merge(static::$tools, $tools);

        return new static();
    }

    public static function registeredTools(): array
    {
        return static::$tools;
    }

    public static function serving(callable $callback): void
    {
        Event::listen(ServingNova::class, $callback);
    }

    public static function script(string $name, string $path): static
    {
        static::$scripts[$name] = $path;

        return new static();
    }

    public static function style(string $name, string $path): static
    {
        static::$styles[$name] = $path;

        return new static();
    }

    public static function path(): string
    {
        return config('nova.path', '/nova');
    }

    public static function url(string $url = ''): string
    {
        return rtrim(static::path(), '/') . '/' . ltrim($url, '/');
    }

    public static function router(?array $middleware = null, ?string $prefix = null): RouteRegistrar
    {
        return Route::middleware($middleware ?? ['nova'])
            ->prefix(trim(static::path(), '/') . '/' . trim((string) $prefix, '/'));
    }

    public static function flush(): void
    {
        static::$tools = static::$scripts = static::$styles = [];
    }
}
