<?php

namespace Tests\Feature;

use Tests\TestCase;

class ReportingServiceApiTest extends TestCase
{
    public function test_health_endpoint_returns_ok(): void
    {
        $response = $this->getJson('/health');

        $response->assertOk()
            ->assertJsonPath('status', 'ok')
            ->assertJsonPath('service', 'reporting-service');
    }
}
