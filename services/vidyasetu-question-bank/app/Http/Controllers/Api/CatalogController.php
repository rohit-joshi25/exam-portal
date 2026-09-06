<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\QbClass;
use App\Models\QbSubject;
use App\Models\Question;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CatalogController extends Controller
{
    public function storeClass(Request $request): JsonResponse
    {
        $admin = $this->admin($request);
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:50',
                Rule::unique('qb_classes', 'name')->where(fn ($q) => $q->where('school_id', $admin->school_id)),
            ],
        ]);

        $name = trim($validated['name']);
        // Normalize common "10" → keep as entered; trim only.
        $class = QbClass::query()->create([
            'school_id' => (int) $admin->school_id,
            'name' => $name,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Class created.',
            'class' => [
                'id' => $class->id,
                'name' => $class->name,
            ],
        ], 201);
    }

    public function storeSubject(Request $request): JsonResponse
    {
        $admin = $this->admin($request);
        $validated = $request->validate([
            'class_name' => ['required', 'string', 'max:50'],
            'name' => ['required', 'string', 'max:100'],
        ]);

        $className = trim($validated['class_name']);
        $subjectName = trim($validated['name']);

        $classExists = QbClass::query()
            ->where('school_id', $admin->school_id)
            ->where('name', $className)
            ->exists();

        if (! $classExists) {
            // Also accept a class that already appears on questions.
            $classExists = Question::query()
                ->where('school_id', $admin->school_id)
                ->where('class', $className)
                ->exists();
        }

        if (! $classExists) {
            return response()->json([
                'success' => false,
                'message' => 'Create the class first, then add a subject under it.',
            ], 422);
        }

        $exists = QbSubject::query()
            ->where('school_id', $admin->school_id)
            ->where('class_name', $className)
            ->where('name', $subjectName)
            ->exists();

        if ($exists) {
            return response()->json([
                'success' => false,
                'message' => 'This subject already exists for that class.',
            ], 422);
        }

        $subject = QbSubject::query()->create([
            'school_id' => (int) $admin->school_id,
            'class_name' => $className,
            'name' => $subjectName,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Subject created.',
            'subject' => [
                'id' => $subject->id,
                'class_name' => $subject->class_name,
                'name' => $subject->name,
            ],
        ], 201);
    }

    private function admin(Request $request): Admin
    {
        $user = $request->attributes->get('auth_user');
        abort_unless($user instanceof Admin, 403);

        return $user;
    }
}
