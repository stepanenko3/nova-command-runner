<?php

namespace Laravel\Nova\Menu;

/**
 * Test-only stand-in for Laravel\Nova\Menu\MenuSection.
 */
class MenuSection
{
    public ?string $path = null;

    public ?string $icon = null;

    public function __construct(public string $name, public array $items = []) {}

    public static function make(string $name, array $items = []): static
    {
        return new static($name, $items);
    }

    public function path(string $path): static
    {
        $this->path = $path;

        return $this;
    }

    public function icon(string $icon): static
    {
        $this->icon = $icon;

        return $this;
    }

    public function collapsable(): static
    {
        return $this;
    }
}
