<?php

namespace Tests;

use App\Services\FirebaseService;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Http;
use Tests\Support\FakeFirestore;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
    }

    /** Switches the repositories to their cloud-synced versions, backed by memory. */
    protected function useFakeFirestore(): FakeFirestore
    {
        $firestore = new FakeFirestore;
        $this->app->instance(FirebaseService::class, $firestore);

        return $firestore;
    }
}
