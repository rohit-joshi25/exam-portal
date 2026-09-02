<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\ExamServiceException;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Admin;
use App\Models\Exam;
use App\Models\ExamRegistration;
use App\Models\Question;
use App\Models\School;
use App\Services\Exam\ExamServiceClient;
use App\Services\ExamQuestionSetService;
use App\Support\ExamPayloadCache;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class ExamController extends Controller
{
    public function __construct(
        private readonly ExamServiceClient $exams,
    ) {}

    public function index(Request $request)
    {
        $filters = array_filter([
            'filter' => $request->query('filter'),
            'page' => $request->query('page'),
            'per_page' => 20,
            'exclude_mocks' => 1,
        ], fn ($value) => $value !== null && $value !== '');

        $exams = $this->fetchExamListFromMicro($request, $filters);

        if ($exams !== null) {
            return view('admin.exams.index', compact('exams'));
        }

        $admin = auth('admin')->user();

        Exam::where('school_id', $admin->school_id)
            ->where('status', 'published')
            ->whereHas('schedule', function ($q) {
                $q->where('end_at', '<=', now());
            })
            ->update(['status' => 'closed']);

        $query = Exam::with('schedule')
            ->where('school_id', $admin->school_id)
            ->where('exam_type', '!=', 'mock');

        if (in_array($admin->role, [Admin::ROLE_INVIGILATOR, Admin::ROLE_STAFF], true)) {
            $query->whereHas('monitorBlocks', function ($blockQuery) use ($admin) {
                $blockQuery->where('assignee_type', Admin::class)
                    ->where('assignee_id', $admin->id);
            });
        }

        if ($request->filled('filter')) {
            $now = now();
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
            }
        }

        $exams = $query->latest()->paginate(20)->withQueryString();

        return view('admin.exams.index', compact('exams'));
    }



    public function create(Request $request)
    {
        $admin = auth('admin')->user();

        $questionPairs = Question::where('school_id', $admin->school_id)
            ->select('class', 'subject')
            ->whereNotNull('class')
            ->whereNotNull('subject')
            ->orderBy('class')
            ->orderBy('subject')
            ->get();

        $classes = $questionPairs
            ->pluck('class')
            ->filter()
            ->unique()
            ->values();

        $classSubjects = $questionPairs
            ->groupBy('class')
            ->map(function ($rows) {
                return $rows->pluck('subject')
                    ->filter()
                    ->unique()
                    ->values();
            });

        $questionBankStats = Question::where('school_id', $admin->school_id)
            ->whereNotNull('class')
            ->whereNotNull('subject')
            ->select('class', 'subject', DB::raw('COUNT(*) as total'))
            ->groupBy('class', 'subject')
            ->get()
            ->groupBy('class')
            ->map(fn ($rows) => $rows->pluck('total', 'subject'));

        $lastExam = Exam::where('school_id', $admin->school_id)
            ->latest()
            ->first();

        $school = $admin->school ?? School::find($admin->school_id);
        $schoolRules = $school?->exam_rules ?? [];
        if (is_string($schoolRules)) {
            $schoolRules = json_decode($schoolRules, true) ?? [];
        }

        $sessionStart = (int) now()->format('n') >= 4
            ? (int) now()->format('Y')
            : (int) now()->format('Y') - 1;
        $defaultSession = $sessionStart . '–' . substr((string) ($sessionStart + 1), -2);

        $defaultInstructions = [];
        if ($lastExam?->instructions) {
            $decoded = json_decode($lastExam->instructions, true);
            $defaultInstructions = is_array($decoded) ? array_values(array_filter($decoded)) : [];
        } elseif (!empty($schoolRules['default_instructions'])) {
            $defaultInstructions = array_values(array_filter(
                preg_split("/\r\n|\n|\r/", (string) $schoolRules['default_instructions']) ?: []
            ));
        }

        $defaults = [
            'duration_minutes' => (int) ($schoolRules['default_duration'] ?? 60),
            'shuffle_questions' => (bool) ($schoolRules['shuffle_questions'] ?? true),
            'shuffle_options' => true,
            'negative_marking' => false,
            'negative_marks' => 0.25,
            'result_release_mode' => $schoolRules['result_release_mode'] ?? 'immediate',
            'disable_copy_paste' => (bool) ($schoolRules['disable_copy_paste'] ?? false),
            'full_screen_mode' => (bool) ($schoolRules['full_screen_mode'] ?? false),
            'academic_session' => $defaultSession,
        ];

        $selectedClass = old('class', $lastExam->class ?? null);
        $subjects = $selectedClass
            ? ($classSubjects->get($selectedClass) ?? collect())
            : collect();

        return view('admin.exams.create', compact(
            'classes',
            'classSubjects',
            'subjects',
            'lastExam',
            'school',
            'schoolRules',
            'questionBankStats',
            'defaultInstructions',
            'defaults'
        ));
    }

    public function store(Request $request)
    {
        if ($request->filled('new_class')) {
            $request->merge(['class' => $request->new_class]);
        }

        if ($request->filled('new_subject')) {
            $request->merge(['subject' => $request->new_subject]);
        }

        $validated = $request->validate([
            'title' => 'required',
            'class' => 'required',
            'subject' => 'required',
            'academic_session' => 'required',
            'exam_type' => 'required|in:term,mock,final',
            'exam_mode' => 'required|in:school,institution,olympiad',
            'registration_fee' => 'nullable|numeric|min:0',
            'registration_opens_at' => 'exclude_unless:exam_mode,olympiad|nullable|date',
            'registration_closes_at' => 'exclude_unless:exam_mode,olympiad|nullable|date|after_or_equal:registration_opens_at',
            'duration_minutes' => 'required|integer|min:1',
            'pass_marks' => 'nullable|integer|min:0',
            'negative_marks' => 'nullable|numeric|min:0',
            'result_release_mode' => 'nullable|in:immediate,manual',
        ]);

        if (($validated['exam_mode'] ?? '') === 'institution') {
            $validated['exam_mode'] = 'school';
        }

        $payload = array_merge($validated, [
            'negative_marking' => $request->boolean('negative_marking'),
            'disable_copy_paste' => $request->boolean('disable_copy_paste'),
            'full_screen_mode' => $request->boolean('full_screen_mode'),
            'allow_mobile_exam' => $request->boolean('allow_mobile_exam'),
            'defer_answer_key' => $request->boolean('defer_answer_key'),
            'instructions' => array_values(array_filter($request->instructions ?? [])),
        ]);

        $admin = auth('admin')->user();
        $school = $admin->school ?? School::find($admin->school_id);
        if (! ($school?->allow_mobile_exam)) {
            $payload['allow_mobile_exam'] = false;
        }

        try {
            $result = $this->exams->adminCreateExam(
                $request->session()->get('admin_auth_token'),
                $request->session()->get('admin_refresh_token'),
                $payload,
            );
        } catch (ExamServiceException $e) {
            return back()->with('error', 'Exam service is temporarily unavailable. Please try again later.')->withInput();
        }

        $this->syncAdminRefreshedTokens($request, $result);

        if (($result['status'] ?? 500) === 422) {
            $this->throwValidationFromMicroResult($result);
        }

        if (($result['status'] ?? 500) === 201 && ($result['body']['success'] ?? false)) {
            return redirect()->route('admin.exams.setup', (int) ($result['body']['id'] ?? 0));
        }

        Log::warning('Exam create micro call failed, falling back to DB', [
            'status' => $result['status'] ?? null,
        ]);

        $allowMobileExam = ($school?->allow_mobile_exam) && $request->boolean('allow_mobile_exam');

        $exam = Exam::create([
            'school_id' => $admin->school_id,
            'created_by' => $admin->id,
            'title' => $request->title,
            'class' => $request->class,
            'subject' => $request->subject,
            'academic_session' => $request->academic_session,
            'exam_type' => $request->exam_type,
            'exam_mode' => $request->exam_mode,
            'registration_fee' => $request->input('registration_fee', 0),
            'registration_enabled' => $request->exam_mode === 'olympiad',
            'registration_token' => $request->exam_mode === 'olympiad' ? (string) \Illuminate\Support\Str::uuid() : null,
            'registration_opens_at' => $request->exam_mode === 'olympiad' ? $request->registration_opens_at : null,
            'registration_closes_at' => $request->exam_mode === 'olympiad' ? $request->registration_closes_at : null,
            'duration_minutes' => $request->duration_minutes,
            'pass_marks' => $request->pass_marks,
            'negative_marking' => $request->boolean('negative_marking'),
            'negative_marks' => $request->input('negative_marks', 0),
            'shuffle_questions' => false,
            'shuffle_options' => true,
            'instructions' => json_encode(
                array_values(array_filter($request->instructions ?? []))
            ),
            'rules' => [
                'result_release_mode' => $request->input('result_release_mode', 'immediate'),
                'disable_copy_paste' => $request->boolean('disable_copy_paste'),
                'full_screen_mode' => $request->boolean('full_screen_mode'),
                'allow_mobile_exam' => $allowMobileExam,
            ],
            'status' => 'draft',
        ]);

        return redirect()->route('admin.exams.setup', $exam->id);
    }

    public function setup(Request $request, $id)
    {
        $admin = auth('admin')->user();

        $exam = Exam::with('schedule')
            ->where('school_id', $admin->school_id)
            ->findOrFail($id);

        $questions = Question::where('school_id', $admin->school_id)
            ->where('class', $exam->class)
            ->where('subject', $exam->subject)
            ->orderBy('difficulty')
            ->orderBy('topic')
            ->get();

        $setupStep = $request->query('step');
        $attached = $exam->use_question_sets
            ? collect($exam->question_sets ?? [])->flatten()->unique()->values()->all()
            : ($exam->selected_questions ?? []);
        $hasQuestions = $exam->hasQuestionsConfigured();

        if (!$setupStep) {
            if (!$hasQuestions) {
                $setupStep = 'questions';
            } elseif ($exam->exam_type === 'mock') {
                $setupStep = 'launch';
            } else {
                $setupStep = 'schedule';
            }
        }

        $allowedSteps = $exam->exam_type === 'mock'
            ? ['questions', 'launch']
            : ['questions', 'schedule'];

        if (!in_array($setupStep, $allowedSteps, true)) {
            $setupStep = 'questions';
        }

        if (in_array($setupStep, ['schedule', 'launch'], true) && !$hasQuestions) {
            return redirect()
                ->route('admin.exams.setup', ['id' => $exam->id, 'step' => 'questions'])
                ->with('error', 'Select questions before continuing.');
        }

        return view('admin.exams.setup', compact('exam', 'questions', 'setupStep'));
    }

    public function questions($id)
    {
        return redirect()->route('admin.exams.setup', ['id' => $id, 'step' => 'questions']);
    }
    public function attachQuestions(Request $request, $id)
    {
        $admin = auth('admin')->user();
        $exam = Exam::where('school_id', $admin->school_id)->findOrFail($id);
        $useSets = $request->boolean('use_question_sets');

        $payload = $useSets
            ? [
                'use_question_sets' => true,
                'question_set_count' => (int) $request->input('question_set_count'),
                'question_sets' => $request->input('question_sets', []),
                'shuffle_options' => $request->boolean('shuffle_options'),
                'shuffle_set_assignment' => $request->boolean('shuffle_set_assignment'),
                'shuffle_within_sets' => $request->boolean('shuffle_within_sets'),
            ]
            : [
                'use_question_sets' => false,
                'questions' => $request->input('questions', []),
                'shuffle_questions' => $request->boolean('shuffle_questions'),
                'shuffle_options' => $request->boolean('shuffle_options'),
                'use_paper_sections' => $request->boolean('use_paper_sections'),
                'paper_sections' => $request->input('paper_sections', []),
            ];

        try {
            $result = $this->exams->adminAttachQuestions(
                $request->session()->get('admin_auth_token'),
                $request->session()->get('admin_refresh_token'),
                (int) $exam->id,
                $payload,
            );
        } catch (ExamServiceException $e) {
            Log::warning('Exam attach-questions micro call unavailable, falling back to DB', [
                'exam_id' => $exam->id,
                'message' => $e->getMessage(),
            ]);

            return $this->attachQuestionsLocallyAndRedirect($request, $exam, $useSets);
        }

        $this->syncAdminRefreshedTokens($request, $result);

        if (($result['status'] ?? 500) === 422) {
            $message = $result['body']['message']
                ?? collect($result['body']['errors'] ?? [])->flatten()->first()
                ?? 'Unable to save questions.';

            return back()->with('error', $message);
        }

        if (($result['status'] ?? 500) !== 200 || ! ($result['body']['success'] ?? false)) {
            Log::warning('Exam attach-questions micro call failed, falling back to DB', [
                'exam_id' => $exam->id,
                'status' => $result['status'] ?? null,
                'message' => $result['body']['message'] ?? null,
            ]);

            return $this->attachQuestionsLocallyAndRedirect($request, $exam, $useSets);
        }

        ExamPayloadCache::forget($exam->id);
        $exam->refresh();

        $nextStep = $exam->exam_type === 'mock' ? 'launch' : 'schedule';

        return redirect()
            ->route('admin.exams.setup', ['id' => $exam->id, 'step' => $nextStep])
            ->with('success', 'Questions saved. Continue to ' . ($exam->exam_type === 'mock' ? 'launch' : 'schedule') . '.');
    }
    public function publish(Request $request, $id)
    {
        try {
            $result = $this->exams->adminPublishExam(
                $request->session()->get('admin_auth_token'),
                $request->session()->get('admin_refresh_token'),
                (int) $id,
            );
        } catch (ExamServiceException $e) {
            return back()->with('error', 'Exam service is temporarily unavailable. Please try again later.');
        }

        $this->syncAdminRefreshedTokens($request, $result);

        if (($result['status'] ?? 500) === 422) {
            $message = $result['body']['message'] ?? collect($result['body']['errors'] ?? [])->flatten()->first() ?? 'Unable to publish exam.';

            return back()->with('error', $message);
        }

        if (($result['status'] ?? 500) === 200 && ($result['body']['success'] ?? false)) {
            $exam = Exam::findOrFail((int) $id);
            ExamPayloadCache::warm($exam->fresh());
            app(\App\Services\ExamNotificationService::class)->notifyExamPublished($exam->fresh());

            return match ($request->input('redirect_to', 'list')) {
                'list' => redirect()->route('admin.exams.index')->with('success', $result['body']['message'] ?? 'Exam published successfully.'),
                'blocks' => redirect()->route('admin.exams.monitor-blocks.index', $exam->id)->with('success', $result['body']['message'] ?? 'Exam published successfully.'),
                default => redirect()->route('admin.exams.show', $exam->id)->with('success', $result['body']['message'] ?? 'Exam published successfully.'),
            };
        }

        $admin = auth('admin')->user();

        $exam = Exam::where('school_id', $admin->school_id)
            ->findOrFail($id);

        if (!$exam->hasQuestionsConfigured()) {
            return back()->with('error', 'Attach questions first');
        }
        if ($exam->exam_type !== 'mock' && !$exam->schedule) {
            return back()->with('error', 'Schedule exam first');
        }

        $exam->update([
            'status' => 'published',
            ...($exam->isOlympiad() ? [
                'registration_enabled' => true,
                'registration_token' => $exam->registration_token ?: (string) \Illuminate\Support\Str::uuid(),
            ] : []),
        ]);

        ExamPayloadCache::warm($exam->fresh());

        return match ($request->input('redirect_to', 'list')) {
            'list' => redirect()->route('admin.exams.index')->with('success', 'Exam published successfully.'),
            'blocks' => redirect()->route('admin.exams.monitor-blocks.index', $exam->id)->with('success', 'Exam published successfully.'),
            default => redirect()->route('admin.exams.show', $exam->id)->with('success', 'Exam published successfully.'),
        };
    }

    public function close(Request $request, $id)
    {
        try {
            $result = $this->exams->adminCloseExam(
                $request->session()->get('admin_auth_token'),
                $request->session()->get('admin_refresh_token'),
                (int) $id,
            );
        } catch (ExamServiceException $e) {
            return back()->with('error', 'Exam service is temporarily unavailable. Please try again later.');
        }

        $this->syncAdminRefreshedTokens($request, $result);

        if (($result['status'] ?? 500) === 200 && ($result['body']['success'] ?? false)) {
            ExamPayloadCache::forget((int) $id);

            return back();
        }

        $admin = auth('admin')->user();

        $exam = Exam::where('school_id', $admin->school_id)->findOrFail($id);

        $exam->update(['status' => 'closed']);
        ExamPayloadCache::forget($exam->id);

        return back();
    }

    public function show(Request $request, $id)
    {
        $admin = auth('admin')->user();

        $exam = Exam::with(['schedule', 'monitorBlocks.assignee', 'monitorBlocks.attempts.user'])
            ->where('school_id', $admin->school_id)
            ->findOrFail($id);

        // Load attached questions (single paper or all sets)
        $setService = app(ExamQuestionSetService::class);
        $ids = $setService->allQuestionIds($exam);

        $questions = collect();

        if (!empty($ids)) {
            $idsString = implode(',', $ids);

            $questions = Question::whereIn('id', $ids)
                ->orderByRaw("FIELD(id, $idsString)")
                ->get();
        }

        $sets = $exam->use_question_sets
            ? collect($exam->activeSetCodes())
            : collect(['A']);
        $questionSets = $exam->question_sets ?? [];
        $set = 'A';

        $attemptOptions = $exam->attempts()
            ->with(['user', 'monitorBlock'])
            ->latest()
            ->get();

        $assignableMonitors = Admin::where('school_id', $admin->school_id)
            ->whereIn('role', [
                Admin::ROLE_SCHOOL_ADMIN,
                Admin::ROLE_SUB_ADMIN,
                Admin::ROLE_INVIGILATOR,
                Admin::ROLE_STAFF,
            ])
            ->orderBy('name')
            ->get();

        $olympiadStats = null;
        if ($exam->isOlympiad()) {
            $byStatus = ExamRegistration::query()
                ->where('exam_id', $exam->id)
                ->selectRaw('payment_status, COUNT(*) as aggregate')
                ->groupBy('payment_status')
                ->pluck('aggregate', 'payment_status');
            $filled = (int) ($byStatus[ExamRegistration::PAYMENT_PAID] ?? 0)
                + (int) ($byStatus[ExamRegistration::PAYMENT_ADMIN_PAID] ?? 0);
            $olympiadStats = [
                'total' => (int) $byStatus->sum(),
                'filled' => $filled,
                'pending' => (int) ($byStatus[ExamRegistration::PAYMENT_PENDING] ?? 0),
                'failed' => (int) ($byStatus[ExamRegistration::PAYMENT_FAILED] ?? 0),
            ];
        }

        return view('admin.exams.show', compact(
            'exam',
            'questions',
            'set',
            'sets',
            'questionSets',
            'attemptOptions',
            'assignableMonitors',
            'olympiadStats'
        ));
    }

    public function edit($id)
    {
        $admin = auth('admin')->user();

        $exam = Exam::with('schedule')
            ->where('school_id', $admin->school_id)
            ->findOrFail($id);

        if ($exam->status === 'closed') {
            return redirect()
                ->route('admin.exams.index')
                ->with('error', 'Closed exam cannot be edited.');
        }

        $attachedIds = $exam->selected_questions ?? [];
        $questionBankCount = Question::where('school_id', $admin->school_id)
            ->where('class', $exam->class)
            ->where('subject', $exam->subject)
            ->count();

        $rules = $exam->rules ?? [];
        if (is_string($rules)) {
            $rules = json_decode($rules, true) ?? [];
        }

        $school = $admin->school ?? School::find($admin->school_id);

        return view('admin.exams.edit', compact('exam', 'attachedIds', 'questionBankCount', 'rules', 'school'));
    }

    public function update(Request $request, $id)
    {
        $admin = auth('admin')->user();

        $exam = Exam::where('school_id', $admin->school_id)
            ->findOrFail($id);

        if ($exam->status === 'closed') {
            return redirect()
                ->route('admin.exams.index')
                ->with('error', 'Closed exam cannot be edited.');
        }

        $request->validate([
            'title' => 'required|string|max:255',
            'academic_session' => 'required|string',
            'exam_type' => 'required|in:term,mock,final',
            'duration_minutes' => 'required|integer|min:1',
            'pass_marks' => 'nullable|integer|min:0',
            'negative_marks' => 'nullable|numeric|min:0',
            'result_release_mode' => 'nullable|in:immediate,manual',
        ]);

        try {
            $result = $this->exams->adminUpdateExam(
                $request->session()->get('admin_auth_token'),
                $request->session()->get('admin_refresh_token'),
                (int) $exam->id,
                [
                    'title' => $request->title,
                    'academic_session' => $request->academic_session,
                    'exam_type' => $request->exam_type,
                    'duration_minutes' => $request->duration_minutes,
                    'pass_marks' => $request->pass_marks,
                    'negative_marking' => $request->boolean('negative_marking'),
                    'negative_marks' => $request->input('negative_marks', 0),
                    'result_release_mode' => $request->input('result_release_mode', 'immediate'),
                    'disable_copy_paste' => $request->boolean('disable_copy_paste'),
                    'full_screen_mode' => $request->boolean('full_screen_mode'),
                    'allow_mobile_exam' => $request->boolean('allow_mobile_exam'),
                    'defer_answer_key' => $request->boolean('defer_answer_key'),
                    'instructions' => array_values(array_filter($request->instructions ?? [])),
                ],
            );
        } catch (ExamServiceException $e) {
            return back()->with('error', 'Exam service is temporarily unavailable. Please try again later.');
        }

        $this->syncAdminRefreshedTokens($request, $result);

        if (($result['status'] ?? 500) !== 200 || ! ($result['body']['success'] ?? false)) {
            return back()->with('error', $result['body']['message'] ?? 'Unable to update exam.');
        }

        $exam->refresh();

        if ($exam->status === 'published') {
            ExamPayloadCache::warm($exam);
        } else {
            ExamPayloadCache::forget($exam->id);
        }

        if ($request->input('redirect') === 'setup') {
            return redirect()
                ->route('admin.exams.setup', $exam->id)
                ->with('success', 'Exam updated. Continue with questions and schedule.');
        }

        return redirect()
            ->route('admin.exams.show', $exam->id)
            ->with('success', 'Exam updated successfully.');
    }

    public function practice(Request $request)
    {
        $admin = auth('admin')->user();

        $query = Exam::query()
            ->where('school_id', $admin->school_id)
            ->where('exam_type', 'mock');

        if ($request->filled('q')) {
            $q = trim((string) $request->query('q'));
            $query->where(function ($builder) use ($q) {
                $builder->where('title', 'like', "%{$q}%")
                    ->orWhere('subject', 'like', "%{$q}%")
                    ->orWhere('class', 'like', "%{$q}%");
            });
        }

        if ($request->filled('class')) {
            $query->where('class', $request->query('class'));
        }

        if ($request->filled('subject')) {
            $query->where('subject', $request->query('subject'));
        }

        $summary = [
            'total' => Exam::query()->where('school_id', $admin->school_id)->where('exam_type', 'mock')->count(),
            'with_questions' => Exam::query()
                ->where('school_id', $admin->school_id)
                ->where('exam_type', 'mock')
                ->get()
                ->filter(fn (Exam $exam) => $exam->hasQuestionsConfigured())
                ->count(),
        ];

        $classes = Exam::query()
            ->where('school_id', $admin->school_id)
            ->where('exam_type', 'mock')
            ->whereNotNull('class')
            ->distinct()
            ->orderBy('class')
            ->pluck('class');

        $subjects = Exam::query()
            ->where('school_id', $admin->school_id)
            ->where('exam_type', 'mock')
            ->whereNotNull('subject')
            ->distinct()
            ->orderBy('subject')
            ->pluck('subject');

        $exams = $query->latest()->paginate(20)->withQueryString();

        return view('admin.exams.practice', compact('exams', 'summary', 'classes', 'subjects'));
    }

    public function solution(Request $request, Exam $exam)
    {
        $admin = auth('admin')->user();

        abort_if($exam->school_id !== $admin->school_id, 403);

        if ($exam->exam_type !== 'mock') {
            abort(404);
        }

        $setService = app(ExamQuestionSetService::class);
        $setCodes = $exam->use_question_sets ? $exam->activeSetCodes() : [];
        $activeSet = $request->query('set');
        if ($activeSet && ! in_array($activeSet, $setCodes, true)) {
            $activeSet = null;
        }

        if ($exam->use_question_sets && $activeSet) {
            $questionIds = $setService->questionIdsForSet($exam, $activeSet);
        } else {
            $questionIds = $setService->allQuestionIds($exam);
        }

        $byId = Question::query()
            ->whereIn('id', $questionIds)
            ->get()
            ->keyBy('id');

        $questions = collect($questionIds)
            ->map(fn ($id) => $byId->get((int) $id))
            ->filter()
            ->values();

        $missingCount = max(0, count($questionIds) - $questions->count());

        return view('admin.exams.solution', compact(
            'exam',
            'questions',
            'setCodes',
            'activeSet',
            'missingCount',
        ));
    }

    public function practiceSolutions(Request $request)
    {
        $admin = auth('admin')->user();

        $query = Exam::query()
            ->where('school_id', $admin->school_id)
            ->where('exam_type', 'mock');

        if ($request->filled('q')) {
            $q = trim((string) $request->query('q'));
            $query->where(function ($builder) use ($q) {
                $builder->where('title', 'like', "%{$q}%")
                    ->orWhere('subject', 'like', "%{$q}%")
                    ->orWhere('class', 'like', "%{$q}%");
            });
        }

        if ($request->filled('class')) {
            $query->where('class', $request->query('class'));
        }

        if ($request->filled('subject')) {
            $query->where('subject', $request->query('subject'));
        }

        $allMock = Exam::query()
            ->where('school_id', $admin->school_id)
            ->where('exam_type', 'mock')
            ->get();

        $summary = [
            'total' => $allMock->count(),
            'with_questions' => $allMock->filter(fn (Exam $exam) => $exam->hasQuestionsConfigured())->count(),
            'without_questions' => $allMock->reject(fn (Exam $exam) => $exam->hasQuestionsConfigured())->count(),
        ];

        $classes = $allMock->pluck('class')->filter()->unique()->sort()->values();
        $subjects = $allMock->pluck('subject')->filter()->unique()->sort()->values();

        $exams = $query->latest()->paginate(20)->withQueryString();

        return view('admin.exams.practice-solutions', compact('exams', 'summary', 'classes', 'subjects'));
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function fetchExamListFromMicro(Request $request, array $filters = []): ?LengthAwarePaginator
    {
        try {
            $result = $this->exams->adminListExams(
                $request->session()->get('admin_auth_token'),
                $request->session()->get('admin_refresh_token'),
                $filters,
            );

            $this->syncAdminRefreshedTokens($request, $result);

            if (($result['status'] ?? 500) === 200 && ($result['body']['success'] ?? false)) {
                return $this->hydrateExamPaginator($request, $result['body']);
            }

            Log::warning('Exam list micro call failed, falling back to DB', [
                'status' => $result['status'] ?? null,
            ]);
        } catch (ExamServiceException $e) {
            Log::warning('Exam service unavailable for admin list, falling back to DB', [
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

        $items = collect($rows)
            ->map(fn (array $row): Exam => exam_from_micro_row($row))
            ->filter(fn (Exam $exam): bool => $exam->exam_type !== 'mock')
            ->values();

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

    private function attachQuestionsLocallyAndRedirect(Request $request, Exam $exam, bool $useSets)
    {
        $admin = auth('admin')->user();

        if ($useSets) {
            $validated = $request->validate([
                'question_set_count' => ['required', 'integer', 'min:2', 'max:6'],
                'question_sets' => ['required', 'array'],
                'shuffle_options' => ['nullable', 'boolean'],
                'shuffle_set_assignment' => ['nullable', 'boolean'],
                'shuffle_within_sets' => ['nullable', 'boolean'],
            ]);

            $setCount = (int) $validated['question_set_count'];
            $codes = ExamQuestionSetService::setCodesFromCount($setCount);
            $questionSets = [];
            $setTotals = [];

            foreach ($codes as $code) {
                $ids = collect($request->input("question_sets.{$code}", []))
                    ->map(fn ($id) => (int) $id)
                    ->filter()
                    ->unique()
                    ->values();

                if ($ids->isEmpty()) {
                    throw ValidationException::withMessages([
                        "question_sets.{$code}" => "Question Set {$code} must have at least one question.",
                    ]);
                }

                $validIds = Question::query()
                    ->whereIn('id', $ids)
                    ->where('school_id', $admin->school_id)
                    ->where('class', $exam->class)
                    ->where('subject', $exam->subject)
                    ->pluck('id');

                if ($validIds->count() !== $ids->count()) {
                    throw ValidationException::withMessages([
                        "question_sets.{$code}" => "Some questions in Set {$code} are invalid for this exam.",
                    ]);
                }

                $questionSets[$code] = $validIds->values()->all();
                $setTotals[$code] = (int) Question::query()->whereIn('id', $validIds)->sum('marks');
            }

            $exam->update([
                'use_question_sets' => true,
                'question_set_count' => $setCount,
                'question_sets' => $questionSets,
                'selected_questions' => null,
                'shuffle_questions' => false,
                'shuffle_options' => $request->boolean('shuffle_options'),
                'shuffle_set_assignment' => $request->boolean('shuffle_set_assignment'),
                'shuffle_within_sets' => $request->boolean('shuffle_within_sets'),
                'total_marks' => (int) max($setTotals),
            ]);
        } else {
            $request->validate([
                'questions' => ['required', 'array', 'min:1'],
                'shuffle_questions' => ['nullable', 'boolean'],
                'shuffle_options' => ['nullable', 'boolean'],
            ]);

            $questions = Question::query()
                ->whereIn('id', $request->input('questions', []))
                ->where('school_id', $admin->school_id)
                ->where('class', $exam->class)
                ->where('subject', $exam->subject)
                ->get();

            if ($questions->isEmpty()) {
                throw ValidationException::withMessages([
                    'questions' => 'Select at least one valid question.',
                ]);
            }

            $exam->update([
                'use_question_sets' => false,
                'question_set_count' => 1,
                'question_sets' => null,
                'selected_questions' => $questions->pluck('id')->values()->toArray(),
                'shuffle_questions' => $request->boolean('shuffle_questions'),
                'shuffle_options' => $request->boolean('shuffle_options'),
                'shuffle_set_assignment' => false,
                'shuffle_within_sets' => false,
                'paper_sections' => $request->boolean('use_paper_sections')
                    ? $request->input('paper_sections', [])
                    : null,
                'total_marks' => (int) $questions->sum('marks'),
            ]);
        }

        ExamPayloadCache::forget($exam->id);
        $exam->refresh();

        $nextStep = $exam->exam_type === 'mock' ? 'launch' : 'schedule';

        return redirect()
            ->route('admin.exams.setup', ['id' => $exam->id, 'step' => $nextStep])
            ->with('success', 'Questions saved. Continue to ' . ($exam->exam_type === 'mock' ? 'launch' : 'schedule') . '.');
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
            'title' => $result['body']['message'] ?? 'Unable to save exam.',
        ]);
    }
}
