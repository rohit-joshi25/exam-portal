<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Exceptions\ExamServiceException;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Exam;
use App\Models\School;
use App\Models\Question;
use App\Models\ExamViolation;
use App\Models\SuperAdmin;
use App\Services\Exam\ExamServiceClient;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Log;

class ExamController extends Controller
{
    public function __construct(
        private readonly ExamServiceClient $exams,
    ) {}

    public function index(Request $request)
    {
        $schools = School::orderBy('name')->get();
        $now = now();

        $base = Exam::query();
        $superAdmin = auth('superadmin')->user();
        if ($superAdmin && $superAdmin->isSubSuperAdmin()) {
            $base->whereHas('monitorBlocks', function ($blockQuery) use ($superAdmin) {
                $blockQuery->where('assignee_type', SuperAdmin::class)
                    ->where('assignee_id', $superAdmin->id);
            });
        }

        $summary = [
            'total' => (clone $base)->count(),
            'live' => (clone $base)->where('status', 'published')
                ->whereHas('schedule', fn ($q) => $q->where('start_at', '<=', $now)->where('end_at', '>=', $now))
                ->count(),
            'upcoming' => (clone $base)->where('status', 'published')
                ->whereHas('schedule', fn ($q) => $q->where('start_at', '>', $now))
                ->count(),
            'closed' => (clone $base)->where('status', 'closed')->count(),
            'draft' => (clone $base)->where('status', 'draft')->count(),
            'published' => (clone $base)->where('status', 'published')->count(),
        ];

        $needsLocalFilters = $request->filled('q')
            || $request->filled('status')
            || $request->filled('exam_type');

        if (! $needsLocalFilters) {
            $exams = $this->fetchExamListFromMicro($request, array_filter([
                'filter' => $request->query('filter'),
                'school_id' => $request->query('school_id'),
                'page' => $request->query('page'),
                'per_page' => 20,
            ], fn ($value) => $value !== null && $value !== ''));

            if ($exams !== null) {
                $ids = $exams->getCollection()->pluck('id')->filter()->all();
                if ($ids !== []) {
                    $inProgress = \App\Models\ExamAttempt::query()
                        ->selectRaw('exam_id, COUNT(*) as aggregate')
                        ->whereIn('exam_id', $ids)
                        ->where('status', 'in_progress')
                        ->groupBy('exam_id')
                        ->pluck('aggregate', 'exam_id');
                    $submitted = \App\Models\ExamAttempt::query()
                        ->selectRaw('exam_id, COUNT(*) as aggregate')
                        ->whereIn('exam_id', $ids)
                        ->whereNotNull('submitted_at')
                        ->groupBy('exam_id')
                        ->pluck('aggregate', 'exam_id');
                    $exams->setCollection(
                        $exams->getCollection()->map(function (Exam $exam) use ($inProgress, $submitted) {
                            $exam->setAttribute('in_progress_count', (int) ($inProgress[$exam->id] ?? 0));
                            $exam->setAttribute('submitted_count', (int) ($submitted[$exam->id] ?? 0));

                            return $exam;
                        })
                    );
                }

                return view('superadmin.exams.index', compact('exams', 'schools', 'summary'));
            }
        }

        $query = clone $base;

        if ($request->filled('school_id')) {
            $query->where('school_id', $request->school_id);
        }

        if ($request->filled('status') && in_array($request->status, ['draft', 'published', 'closed'], true)) {
            $query->where('status', $request->status);
        }

        if ($request->filled('exam_type')) {
            $query->where('exam_type', $request->exam_type);
        }

        if ($request->filled('q')) {
            $term = trim((string) $request->query('q'));
            $query->where(function ($builder) use ($term) {
                $builder->where('title', 'like', "%{$term}%")
                    ->orWhere('subject', 'like', "%{$term}%")
                    ->orWhere('class', 'like', "%{$term}%")
                    ->orWhereHas('school', fn ($s) => $s->where('name', 'like', "%{$term}%"));
            });
        }

        if ($request->filled('filter')) {
            switch ($request->filter) {
                case 'live':
                    $query->where('status', 'published')
                        ->whereHas('schedule', function ($q) use ($now) {
                            $q->where('start_at', '<=', $now)
                                ->where('end_at', '>=', $now);
                        });
                    break;
                case 'upcoming':
                    $query->where('status', 'published')
                        ->whereHas('schedule', function ($q) use ($now) {
                            $q->where('start_at', '>', $now);
                        });
                    break;
                case 'closed':
                    $query->where('status', 'closed');
                    break;
                case 'draft':
                    $query->where('status', 'draft');
                    break;
            }
        }

        $exams = $query->with(['school', 'schedule'])
            ->withCount([
                'attempts as in_progress_count' => fn ($q) => $q->where('status', 'in_progress'),
                'attempts as submitted_count' => fn ($q) => $q->whereNotNull('submitted_at'),
            ])
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('superadmin.exams.index', compact('exams', 'schools', 'summary'));
    }

    public function show($id)
    {
        $exam = Exam::with(['school', 'schedule', 'monitorBlocks.assignee', 'monitorBlocks.attempts.user'])->findOrFail($id);

        $questionIds = $exam->selected_questions ?? [];
        $questions = collect();

        if (!empty($questionIds)) {
            $idsString = implode(',', $questionIds);
            $questions = Question::whereIn('id', $questionIds)
                ->orderByRaw("FIELD(id, $idsString)")
                ->get();
        }

        $attempts = $exam->attempts()->with(['user', 'monitorBlock'])->latest()->paginate(20);
        $attemptOptions = $exam->attempts()->with(['user', 'monitorBlock'])->latest()->get();
        $assignableSubSuperAdmins = SuperAdmin::where('role', SuperAdmin::ROLE_SUB_SUPERADMIN)
            ->where('is_active', true)
            ->orderBy('name')
            ->get()
            ->filter(fn (SuperAdmin $user) => $user->canAccessSection('live_monitoring'))
            ->values();

        return view('superadmin.exams.show', compact('exam', 'questions', 'attempts', 'attemptOptions', 'assignableSubSuperAdmins'));
    }

    public function forceClose(Request $request, $id)
    {
        try {
            $result = $this->exams->superAdminForceCloseExam(
                $request->session()->get('superadmin_auth_token'),
                $request->session()->get('superadmin_refresh_token'),
                (int) $id,
            );

            $this->syncSuperAdminRefreshedTokens($request, $result);

            if (($result['status'] ?? 500) === 200 && ($result['body']['success'] ?? false)) {
                return back()->with('success', $result['body']['message'] ?? 'Exam force closed successfully.');
            }

            return back()->with('error', $result['body']['message'] ?? 'Unable to force close exam.');
        } catch (ExamServiceException $e) {
            $exam = Exam::findOrFail($id);
            $exam->update(['status' => 'closed']);

            return back()->with('success', 'Exam force closed successfully.');
        }
    }

    public function violationSummary(Request $request)
    {
        $query = ExamViolation::with(['user', 'attempt.exam.institution']);

        if ($request->filled('school_id')) {
            $query->whereHas('attempt.exam', function ($q) use ($request) {
                $q->where('school_id', $request->school_id);
            });
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->whereHas('user', function ($q2) use ($search) {
                    $q2->where('name', 'like', "%{$search}%")
                        ->orWhere('admission_number', 'like', "%{$search}%");
                })->orWhereHas('attempt.exam', function ($q3) use ($search) {
                    $q3->where('title', 'like', "%{$search}%");
                })->orWhereHas('attempt.exam.institution', function ($q4) use ($search) {
                    $q4->where('name', 'like', "%{$search}%");
                });
            });
        }

        $summary = [
            'total' => ExamViolation::count(),
            'today' => ExamViolation::whereDate('occurred_at', today())->count(),
            'week' => ExamViolation::where('occurred_at', '>=', now()->subDays(7))->count(),
        ];

        $violations = $query->latest()->paginate(20)->withQueryString();
        $schools = School::orderBy('name')->get();

        return view('superadmin.exams.violation_summary', compact('violations', 'schools', 'summary'));
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function fetchExamListFromMicro(Request $request, array $filters = []): ?LengthAwarePaginator
    {
        try {
            $result = $this->exams->superAdminListExams(
                $request->session()->get('superadmin_auth_token'),
                $request->session()->get('superadmin_refresh_token'),
                $filters,
            );

            $this->syncSuperAdminRefreshedTokens($request, $result);

            if (($result['status'] ?? 500) === 200 && ($result['body']['success'] ?? false)) {
                return $this->hydrateExamPaginator($request, $result['body']);
            }

            Log::warning('SuperAdmin exam list micro call failed, falling back to DB', [
                'status' => $result['status'] ?? null,
            ]);
        } catch (ExamServiceException $e) {
            Log::warning('Exam service unavailable for superadmin list, falling back to DB', [
                'message' => $e->getMessage(),
            ]);
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $body
     */
    private function hydrateExamPaginator(Request $request, array $body): LengthAwarePaginator
    {
        $rows = $body['data'] ?? [];
        $meta = $body['meta'] ?? [];

        $items = collect($rows)->map(fn (array $row): Exam => exam_from_micro_row($row));

        return new LengthAwarePaginator(
            $items,
            (int) ($meta['total'] ?? $items->count()),
            (int) ($meta['per_page'] ?? 20),
            (int) ($meta['current_page'] ?? 1),
            [
                'path' => $request->url(),
                'query' => $request->query(),
            ],
        );
    }

    /**
     * @param  array{refreshed_token?:string,refreshed_refresh_token?:string}  $result
     */
    private function syncSuperAdminRefreshedTokens(Request $request, array $result): void
    {
        if (! empty($result['refreshed_token'])) {
            $request->session()->put('superadmin_auth_token', $result['refreshed_token']);
        }
        if (! empty($result['refreshed_refresh_token'])) {
            $request->session()->put('superadmin_refresh_token', $result['refreshed_refresh_token']);
        }
    }
}
