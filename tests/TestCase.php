<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Seluruh tes berjalan tanpa build Vite agar hijau juga pada
        // instalasi baru (sebelum `npm run build`).
        $this->withoutVite();
    }
}
