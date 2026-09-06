<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\Passage;
use App\Models\Question;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class PassageController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $admin = $this->admin($request);
        $perPage = min(100, max(1, (int) $request->input('per_page', 20)));
        $passages = Passage::query()
            ->where('school_id', $admin->school_id)
            ->latest()
            ->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $passages->items(),
            'meta' => [
                'current_page' => $passages->currentPage(),
                'last_page' => $passages->lastPage(),
                'per_page' => $passages->perPage(),
                'total' => $passages->total(),
            ],
        ]);
    }

    public function show(Request $request, Passage $passage): JsonResponse
    {
        $admin = $this->admin($request);
        abort_unless((int) $passage->school_id === (int) $admin->school_id, 403);

        return response()->json([
            'success' => true,
            'passage' => $passage,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $admin = $this->admin($request);
        $validated = $this->validatePassage($request);

        $passage = Passage::query()->create([
            'school_id' => $admin->school_id,
            ...$validated,
        ]);

        Log::info('passage.updated', [
            'event' => 'passage.updated',
            'action' => 'created',
            'passage_id' => $passage->id,
            'school_id' => $admin->school_id,
            'admin_id' => $admin->id,
        ]);

        return response()->json([
            'success' => true,
            'passage' => $passage,
        ], 201);
    }

    public function update(Request $request, Passage $passage): JsonResponse
    {
        $admin = $this->admin($request);
        abort_unless((int) $passage->school_id === (int) $admin->school_id, 403);

        $validated = $this->validatePassage($request);
        $passage->forceFill($validated)->save();

        Log::info('passage.updated', [
            'event' => 'passage.updated',
            'action' => 'updated',
            'passage_id' => $passage->id,
            'school_id' => $admin->school_id,
            'admin_id' => $admin->id,
        ]);

        return response()->json([
            'success' => true,
            'passage' => $passage->fresh(),
        ]);
    }

    public function destroy(Request $request, Passage $passage): JsonResponse
    {
        $admin = $this->admin($request);
        abort_unless((int) $passage->school_id === (int) $admin->school_id, 403);

        $passageId = (int) $passage->id;

        Question::query()
            ->where('school_id', $admin->school_id)
            ->where('passage_id', $passageId)
            ->update(['passage_id' => null]);

        $passage->delete();

        Log::info('passage.deleted', [
            'event' => 'passage.deleted',
            'passage_id' => $passageId,
            'school_id' => $admin->school_id,
            'admin_id' => $admin->id,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Passage deleted',
        ]);
    }

    /**
     * @return array{class:string,subject:string,title:?string,content:string}
     */
    private function validatePassage(Request $request): array
    {
        return $request->validate([
            'class' => 'required|string|max:50',
            'subject' => 'required|string|max:100',
            'title' => 'nullable|string|max:255',
            'content' => 'required|string|max:50000',
        ]);
    }

    private function admin(Request $request): Admin
    {
        $user = $request->attributes->get('auth_user');
        abort_unless($user instanceof Admin, 403);

        return $user;
    }
}
