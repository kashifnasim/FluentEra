<?php

namespace Tests;

final class HealthTest extends TestCase
{
    public function test_health_identifies_fixture_mode(): void
    {
        $this->getJson('/api/v1/health')->assertOk()->assertJsonPath('provider', 'fixture');
    }
}
