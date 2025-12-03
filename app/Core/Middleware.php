<?php

declare(strict_types=1);

namespace App\Core;

abstract class Middleware
{
    public function handle(): bool
    {
        return true;
    }
}
