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

        $exams = $this->fetchExamListFromMicro($request, array_filter([
            'filter' => $request->query('filter'),
            'school_id' => $request->query('school_id'),
            'page' => $request->query('page'),
            'per_page' => 20,
        ], fn ($value) => $value !== null && $value !== ''));

        return view('superadmin.exams.index', compact('exams', 'schools'));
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
            return back()->with('error', $e->getMessage());
        }
    }

    public function violationSummary(Request $request)
    {
        $query = ExamViolation::with(['user', 'attempt.exam.school']);

        if ($request->filled('school_id')) {
            $query->whereHas('attempt.exam', function($q) use ($request) {
                $q->where('school_id', $request->school_id);
            });
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->whereHas('user', function($q2) use ($search) {
                    $q2->where('name', 'like', "%{$search}%")
                       ->orWhere('admission_number', 'like', "%{$search}%");
                })->orWhereHas('attempt.exam', function($q3) use ($search) {
                    $q3->where('title', 'like', "%{$search}%");
                })->orWhereHas('attempt.exam.school', function($q4) use ($search) {
                    $q4->where('name', 'like', "%{$search}%");
                });
            });
        }

        $violations = $query->latest()->paginate(20);
        $schools = School::orderBy('name')->get();

        return view('superadmin.exams.violation_summary', compact('violations', 'schools'));
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function fetchExamListFromMicro(Request $request, array $filters = []): LengthAwarePaginator
    {
        try {
            $result = $this->exams->superAdminListExams(
                $request->session()->get('superadmin_auth_token'),
                $request->session()->get('superadmin_refresh_token'),
                $filters,
            );
        } catch (ExamServiceException $e) {
            abort(503, $e->getMessage());
        }

        $this->syncSuperAdminRefreshedTokens($request, $result);

        if (($result['status'] ?? 500) === 200 && ($result['body']['success'] ?? false)) {
            return $this->hydrateExamPaginator($request, $result['body']);
        }

        abort(503, 'Unable to load exams from exam-service.');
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
