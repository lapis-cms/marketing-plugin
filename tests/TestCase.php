<?php

declare(strict_types=1);

namespace Lapis\Marketing\Tests;

use Lapis\Testing\LapisTestCase;

/** The tests run on a small site (tests/site) with lapis/marketing installed. */
abstract class TestCase extends LapisTestCase
{
    /** The small site the tests run on. */
    protected ?string $siteRoot = __DIR__ . '/site';
}
