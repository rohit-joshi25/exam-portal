<?php

namespace Tests\Unit;

use App\Http\Controllers\Api\Concerns\RevokesJwtTokens;
use App\Services\JwtBlacklistService;
use App\Services\JwtService;
use Illuminate\Http\Request;
use Tests\TestCase;

class RevokesJwtTokensTest extends TestCase
{
    use RevokesJwtTokens;

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('identity.jwt_algorithm', 'HS256');
        config()->set('identity.jwt_secret', 'unit-test-secret');
        config()->set('identity.jwt_issuer', 'oems-identity');
        config()->set('identity.otp_cache_store', 'array');
    }

    public function test_revokes_access_and_refresh_jtis(): void
    {
        $jwt = app(JwtService::class);
        $blacklist = app(JwtBlacklistService::class);

        $claims = [
            'sub' => 1,
            'actor' => 'student',
            'role' => 'student',
            'school_id' => 1,
        ];
        $access = $jwt->issue($claims);
        $refresh = $jwt->issueRefresh($claims);

        $request = Request::create('/api/v1/student/logout', 'POST', [
            'refresh_token' => $refresh['token'],
        ]);
        $request->headers->set('Authorization', 'Bearer '.$access['token']);

        $this->revokeAccessAndRefreshTokens($request, $jwt, $blacklist, 'student');

        $this->assertTrue($blacklist->isRevoked($access['jti']));
        $this->assertTrue($blacklist->isRevoked($refresh['jti']));
        $this->assertNull($jwt->decode($access['token'], 'student'));
        $this->assertNull($jwt->decode($refresh['token'], 'student', 'refresh'));
    }
}
