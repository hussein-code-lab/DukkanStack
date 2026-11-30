<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->in('Feature');

pest()->use(RefreshDatabase::class)
    ->in('Feature/Modules', 'Feature/E2E', 'Feature/Filament');

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});
