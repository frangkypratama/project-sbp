<?php

namespace Tests;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Tests\Concerns\MenyiapkanDataUji;

abstract class TestCase extends BaseTestCase
{
    use MenyiapkanDataUji;
    use RefreshDatabase;
}
