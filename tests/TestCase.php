<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Http;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Tes tidak boleh memanggil internet, dan tidak bergantung pada nilai ongkir di .env lokal.
        Http::preventStrayRequests();
        config([
            'tunika.ongkir' => ['per_km' => 2000, 'minimal' => 10000, 'maks_km' => 40.0],
            'tunika.farm' => ['lat' => null, 'lng' => null],
        ]);
    }
}
