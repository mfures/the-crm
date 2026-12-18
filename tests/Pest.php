<?php

use Illuminate\Support\Facades\Http;
use Tests\TestCase;

pest()->extend(TestCase::class)
    // A test that forgets to fake an HTTP call fails instead of sending it.
    ->beforeEach(function () {
        Http::preventStrayRequests();
    })
    ->in('Feature', '../modules/*/tests');
