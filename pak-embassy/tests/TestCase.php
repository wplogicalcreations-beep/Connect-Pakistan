<?php

namespace Tests;

use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Most tests are about people already using the portal; the disclaimer has its own tests
        User::creating(fn (User $user) => $user->disclaimer_accepted_at ??= now());
    }
}
