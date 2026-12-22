<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Tests must pass on a fresh clone before `npm run build` has
        // produced public/build/manifest.json.
        $this->withoutVite();
    }
}
