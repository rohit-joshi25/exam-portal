<?php

namespace Tests\Feature;

use Tests\TestCase;

class QuestionBankServiceApiTest extends TestCase
{
    private const INTERNAL_KEY = 'test-internal-key';

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('question_bank.internal_service_key', self::INTERNAL_KEY);
        config()->set('question_bank.jwt_algorithm', 'RS256');
        config()->set('question_bank.jwt_public_key', 'storage/keys/jwt-public.pem');
        config()->set('cache.default', 'array');
        config()->set('question_bank.consul_register', false);
    }

    public function test_health_endpoint(): void
    {
        $this->getJson('/health')
            ->assertOk()
            ->assertJsonPath('service', 'question-bank-service');
    }

    public function test_questions_require_internal_key(): void
    {
        $this->getJson('/api/v1/questions')->assertStatus(403);
    }

    public function test_questions_require_jwt(): void
    {
        $this->withHeader('X-OEMS-Internal-Key', self::INTERNAL_KEY)
            ->getJson('/api/v1/questions')
            ->assertStatus(401);
    }

    public function test_internal_batch_requires_school_id_and_ids(): void
    {
        $this->withHeader('X-OEMS-Internal-Key', self::INTERNAL_KEY)
            ->postJson('/api/v1/internal/questions/by-ids', ['ids' => [1]])
            ->assertStatus(422);

        $this->withHeader('X-OEMS-Internal-Key', self::INTERNAL_KEY)
            ->postJson('/api/v1/internal/questions/by-ids', [])
            ->assertStatus(422);
    }

    public function test_passages_require_jwt(): void
    {
        $this->withHeader('X-OEMS-Internal-Key', self::INTERNAL_KEY)
            ->getJson('/api/v1/passages')
            ->assertStatus(401);
    }
}
