<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\School;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SchoolProfileController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $admin = $request->attributes->get('auth_user');
        if (! $admin instanceof Admin) {
            return response()->json(['message' => 'Unauthorized.'], 401);
        }

        $school = School::query()->find((int) $admin->school_id);
        if ($school === null) {
            return response()->json([
                'success' => false,
                'message' => 'School not found.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'school' => $school,
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        $admin = $request->attributes->get('auth_user');
        if (! $admin instanceof Admin) {
            return response()->json(['message' => 'Unauthorized.'], 401);
        }

        $school = School::query()->find((int) $admin->school_id);
        if ($school === null) {
            return response()->json([
                'success' => false,
                'message' => 'School not found.',
            ], 404);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'address' => ['nullable', 'string'],
            'city' => ['nullable', 'string', 'max:100'],
            'state' => ['nullable', 'string', 'max:100'],
            'pincode' => ['nullable', 'string', 'max:20'],
            'contact_number' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:255'],
            'logo' => ['nullable', 'string', 'max:500'],
        ]);

        $school->fill($validated)->save();

        return response()->json([
            'success' => true,
            'message' => 'School profile updated successfully.',
            'school' => $school->fresh(),
        ]);
    }
}
