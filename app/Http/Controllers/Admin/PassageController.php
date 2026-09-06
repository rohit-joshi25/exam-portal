<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\QuestionBankServiceException;
use App\Http\Controllers\Controller;
use App\Models\Passage;
use App\Models\QbClass;
use App\Models\QbSubject;
use App\Models\Question;
use App\Services\QuestionBank\QuestionBankServiceClient;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class PassageController extends Controller
{
    public function __construct(
        private readonly QuestionBankServiceClient $questionBank,
    ) {}

    public function index(Request $request)
    {
        if ($this->questionBank->isEnabled()) {
            try {
                [$token, $refresh] = $this->adminTokens($request);
                $result = $this->questionBank->listPassages($token, $refresh, [
                    'page' => $request->query('page'),
                    'per_page' => 20,
                ]);
                $this->syncAdminRefreshedTokens($request, $result);

                if (($result['status'] ?? 500) === 200 && ($result['body']['success'] ?? false)) {
                    $passages = $this->hydratePassagePaginator($request, $result['body']);

                    return view('admin.passages.index', compact('passages'));
                }

                Log::warning('Admin passage list micro call failed, falling back to DB', [
                    'status' => $result['status'] ?? null,
                ]);
            } catch (QuestionBankServiceException $e) {
                Log::warning('Question bank service unavailable for passage list, falling back to DB', [
                    'message' => $e->getMessage(),
                ]);
            }
        }

        $admin = auth('admin')->user();

        $passages = Passage::where('school_id', $admin->school_id)
            ->latest()
            ->paginate(20);

        return view('admin.passages.index', compact('passages'));
    }

    public function create(Request $request)
    {
        return view('admin.passages.create', $this->formCatalog($request));
    }

    public function store(Request $request)
    {
        $validated = $this->validatePassage($request);

        if ($this->questionBank->isEnabled()) {
            try {
                [$token, $refresh] = $this->adminTokens($request);
                $result = $this->questionBank->createPassage($token, $refresh, $validated);
                $this->syncAdminRefreshedTokens($request, $result);

                if (($result['status'] ?? 500) === 422) {
                    $this->throwValidationFromMicroResult($result);
                }

                if (($result['status'] ?? 500) === 201 && ($result['body']['success'] ?? false)) {
                    return redirect()
                        ->route('admin.passages.index')
                        ->with('success', 'Passage created successfully');
                }

                Log::warning('Admin create passage micro call failed, falling back to DB', [
                    'status' => $result['status'] ?? null,
                ]);
            } catch (QuestionBankServiceException $e) {
                Log::warning('Question bank service unavailable for passage create, falling back to DB', [
                    'message' => $e->getMessage(),
                ]);
            }
        }

        $admin = auth('admin')->user();

        Passage::create([
            'school_id' => $admin->school_id,
            'class' => $validated['class'],
            'subject' => $validated['subject'],
            'title' => $validated['title'] ?? null,
            'content' => $validated['content'],
        ]);

        return redirect()
            ->route('admin.passages.index')
            ->with('success', 'Passage created successfully');
    }

    public function edit(Request $request, Passage $passage)
    {
        $admin = auth('admin')->user();
        abort_if((int) $passage->school_id !== (int) $admin->school_id, 403);

        if ($this->questionBank->isEnabled()) {
            try {
                [$token, $refresh] = $this->adminTokens($request);
                $result = $this->questionBank->showPassage($token, $refresh, (int) $passage->id);
                $this->syncAdminRefreshedTokens($request, $result);

                if (($result['status'] ?? 500) === 200 && ($result['body']['success'] ?? false)) {
                    $passage = $this->hydratePassage($result['body']['passage'] ?? []);

                    return view('admin.passages.edit', array_merge(
                        compact('passage'),
                        $this->formCatalog($request)
                    ));
                }

                if (($result['status'] ?? 500) === 404) {
                    abort(404);
                }

                Log::warning('Admin edit passage micro call failed, falling back to DB', [
                    'status' => $result['status'] ?? null,
                ]);
            } catch (QuestionBankServiceException $e) {
                Log::warning('Question bank service unavailable for passage edit, falling back to DB', [
                    'message' => $e->getMessage(),
                ]);
            }
        }

        return view('admin.passages.edit', array_merge(
            compact('passage'),
            $this->formCatalog($request)
        ));
    }

    public function update(Request $request, Passage $passage)
    {
        $admin = auth('admin')->user();
        abort_if((int) $passage->school_id !== (int) $admin->school_id, 403);

        $validated = $this->validatePassage($request);

        if ($this->questionBank->isEnabled()) {
            try {
                [$token, $refresh] = $this->adminTokens($request);
                $result = $this->questionBank->updatePassage($token, $refresh, (int) $passage->id, $validated);
                $this->syncAdminRefreshedTokens($request, $result);

                if (($result['status'] ?? 500) === 422) {
                    $this->throwValidationFromMicroResult($result);
                }

                if (($result['status'] ?? 500) === 200 && ($result['body']['success'] ?? false)) {
                    return redirect()
                        ->route('admin.passages.index')
                        ->with('success', 'Passage updated successfully');
                }

                if (($result['status'] ?? 500) === 404) {
                    abort(404);
                }

                Log::warning('Admin update passage micro call failed, falling back to DB', [
                    'status' => $result['status'] ?? null,
                ]);
            } catch (QuestionBankServiceException $e) {
                Log::warning('Question bank service unavailable for passage update, falling back to DB', [
                    'message' => $e->getMessage(),
                ]);
            }
        }

        $passage->forceFill([
            'class' => $validated['class'],
            'subject' => $validated['subject'],
            'title' => $validated['title'] ?? null,
            'content' => $validated['content'],
        ])->save();

        return redirect()
            ->route('admin.passages.index')
            ->with('success', 'Passage updated successfully');
    }

    public function destroy(Request $request, Passage $passage)
    {
        $admin = auth('admin')->user();
        abort_if((int) $passage->school_id !== (int) $admin->school_id, 403);

        if ($this->questionBank->isEnabled()) {
            try {
                [$token, $refresh] = $this->adminTokens($request);
                $result = $this->questionBank->deletePassage($token, $refresh, (int) $passage->id);
                $this->syncAdminRefreshedTokens($request, $result);

                if (($result['status'] ?? 500) === 200 && ($result['body']['success'] ?? false)) {
                    return redirect()
                        ->route('admin.passages.index')
                        ->with('success', 'Passage deleted successfully');
                }

                if (($result['status'] ?? 500) === 404) {
                    abort(404);
                }

                Log::warning('Admin delete passage micro call failed, falling back to DB', [
                    'status' => $result['status'] ?? null,
                ]);
            } catch (QuestionBankServiceException $e) {
                Log::warning('Question bank service unavailable for passage delete, falling back to DB', [
                    'message' => $e->getMessage(),
                ]);
            }
        }

        Question::query()
            ->where('school_id', $admin->school_id)
            ->where('passage_id', $passage->id)
            ->update(['passage_id' => null]);

        $passage->delete();

        return redirect()
            ->route('admin.passages.index')
            ->with('success', 'Passage deleted successfully');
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

    /**
     * @param  array<string, mixed>  $body
     */
    private function hydratePassagePaginator(Request $request, array $body): LengthAwarePaginator
    {
        $rows = $body['data'] ?? [];
        $meta = $body['meta'] ?? [];

        $items = collect($rows)->map(fn (array $row): Passage => $this->hydratePassage($row));

        return new LengthAwarePaginator(
            $items,
            (int) ($meta['total'] ?? $items->count()),
            (int) ($meta['per_page'] ?? 20),
            (int) ($meta['current_page'] ?? 1),
            [
                'path' => $request->url(),
                'query' => $request->query(),
            ]
        );
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function hydratePassage(array $row): Passage
    {
        $passage = new Passage;
        $passage->forceFill($row);
        $passage->exists = isset($row['id']);

        return $passage;
    }

    /**
     * @return array{classes:\Illuminate\Support\Collection,subjectsByClass:\Illuminate\Support\Collection}
     */
    private function formCatalog(Request $request): array
    {
        if ($this->questionBank->isEnabled()) {
            try {
                [$token, $refresh] = $this->adminTokens($request);
                $meta = $this->questionBank->meta($token, $refresh);
                $this->syncAdminRefreshedTokens($request, $meta);

                if (($meta['status'] ?? 500) === 200 && ($meta['body']['success'] ?? false)) {
                    return [
                        'classes' => collect($meta['body']['classes'] ?? [])->filter()->unique()->sort()->values(),
                        'subjectsByClass' => collect($meta['body']['subjects_by_class'] ?? []),
                    ];
                }
            } catch (QuestionBankServiceException $e) {
                Log::warning('Question bank meta unavailable for passage form catalog', [
                    'message' => $e->getMessage(),
                ]);
            }
        }

        $admin = auth('admin')->user();
        $schoolId = (int) $admin->school_id;

        $catalogClasses = QbClass::query()
            ->where('school_id', $schoolId)
            ->orderBy('name')
            ->pluck('name');

        $passageClasses = Passage::query()
            ->where('school_id', $schoolId)
            ->whereNotNull('class')
            ->distinct()
            ->pluck('class');

        $classes = $catalogClasses->merge($passageClasses)->filter()->unique()->sort()->values();

        $subjectsByClass = QbSubject::query()
            ->where('school_id', $schoolId)
            ->orderBy('class_name')
            ->orderBy('name')
            ->get(['class_name', 'name'])
            ->groupBy('class_name')
            ->map(fn ($rows) => $rows->pluck('name')->filter()->unique()->sort()->values());

        Passage::query()
            ->where('school_id', $schoolId)
            ->whereNotNull('class')
            ->whereNotNull('subject')
            ->get(['class', 'subject'])
            ->each(function (Passage $row) use ($subjectsByClass): void {
                $class = (string) $row->class;
                $subject = (string) $row->subject;
                $list = collect($subjectsByClass->get($class, []));
                if (! $list->contains($subject)) {
                    $subjectsByClass->put($class, $list->push($subject)->sort()->values());
                }
            });

        return [
            'classes' => $classes,
            'subjectsByClass' => $subjectsByClass,
        ];
    }

    /**
     * @return array{0:?string,1:?string}
     */
    private function adminTokens(Request $request): array
    {
        return [
            $request->session()->get('admin_auth_token'),
            $request->session()->get('admin_refresh_token'),
        ];
    }

    /**
     * @param  array{refreshed_token?:string,refreshed_refresh_token?:string}  $result
     */
    private function syncAdminRefreshedTokens(Request $request, array $result): void
    {
        if (! empty($result['refreshed_token'])) {
            $request->session()->put('admin_auth_token', $result['refreshed_token']);
        }
        if (! empty($result['refreshed_refresh_token'])) {
            $request->session()->put('admin_refresh_token', $result['refreshed_refresh_token']);
        }
    }

    /**
     * @param  array{status:int,body:array<string,mixed>}  $result
     */
    private function throwValidationFromMicroResult(array $result): void
    {
        $errors = $result['body']['errors'] ?? [];
        if (is_array($errors) && $errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        throw ValidationException::withMessages([
            'content' => $result['body']['message'] ?? 'Validation failed.',
        ]);
    }
}
