<?php

namespace Tests\Feature;

use Tests\TestCase;

class JwksEndpointTest extends TestCase
{
    public function test_jwks_endpoint_is_public(): void
    {
        config()->set('identity.jwt_algorithm', 'HS256');

        $this->getJson('/.well-known/jwks.json')
            ->assertOk()
            ->assertJsonStructure(['keys']);
    }
}
