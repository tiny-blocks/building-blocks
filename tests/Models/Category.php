<?php

declare(strict_types=1);

namespace Test\TinyBlocks\BuildingBlocks\Models;

final class Category
{
    public ?Category $parent = null;

    public function __construct(public readonly string $name)
    {
    }

    public function moveUnder(Category $parent): void
    {
        $this->parent = $parent;
    }
}
