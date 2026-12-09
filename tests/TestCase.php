<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Http;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Aucune requête HTTP réelle ne doit partir depuis les tests.
        // Les tests concernés définissent leurs propres réponses avec Http::fake().
        Http::preventStrayRequests();
    }
}
