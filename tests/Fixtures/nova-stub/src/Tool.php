<?php

namespace Laravel\Nova;

use Closure;
use Illuminate\Http\Request;

/**
 * Test-only stand-in for Laravel\Nova\Tool.
 */
abstract class Tool
{
    public ?Closure $seeCallback = null;

    public static function make(...$arguments): static
    {
        return new static(...$arguments);
    }

    public function boot(): void
    {
        //
    }

    public function menu(Request $request): void
    {
        //
    }

    public function canSee(Closure $callback): static
    {
        $this->seeCallback = $callback;

        return $this;
    }

    public function authorizedToSee(Request $request): bool
    {
        return $this->seeCallback ? (bool) call_user_func($this->seeCallback, $request) : true;
    }

    public function authorize(Request $request): bool
    {
        return $this->authorizedToSee($request);
    }
}
