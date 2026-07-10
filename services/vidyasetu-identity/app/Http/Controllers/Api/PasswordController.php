<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\PasswordProvisioner;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PasswordController extends Controller
{
    public function __construct(
        private readonly PasswordProvisioner $provisioner,
    ) {}

    public function hash(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'password' => ['required', 'string', 'min:8'],
        ]);

        return response()->json([
            'success' => true,
            'hash' => $this->provisioner->hash($validated['password']),
        ]);
    }
}
