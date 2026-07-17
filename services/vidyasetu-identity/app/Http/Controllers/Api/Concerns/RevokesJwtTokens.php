<?php

namespace App\Http\Controllers\Api\Concerns;

use App\Services\JwtBlacklistService;
use App\Services\JwtService;
use Illuminate\Http\Request;

trait RevokesJwtTokens
{
    /**
     * Revoke the access token from Authorization and optional refresh_token body/query.
     */
    protected function revokeAccessAndRefreshTokens(
        Request $request,
        JwtService $jwt,
        JwtBlacklistService $blacklist,
        ?string $expectedActor = null,
    ): void {
        $header = (string) $request->header('Authorization', '');
        if (str_starts_with($header, 'Bearer ')) {
            $access = $jwt->decode(trim(substr($header, 7)), $expectedActor, expectedTokenUse: 'access');
            if (is_array($access)) {
                $blacklist->revoke((string) ($access['jti'] ?? ''), (int) ($access['exp'] ?? 0));
            }
        }

        $refreshToken = (string) ($request->input('refresh_token') ?? '');
        if ($refreshToken === '') {
            return;
        }

        $refresh = $jwt->decode($refreshToken, $expectedActor, expectedTokenUse: 'refresh');
        if (is_array($refresh)) {
            $blacklist->revoke((string) ($refresh['jti'] ?? ''), (int) ($refresh['exp'] ?? 0));
        }
    }
}
