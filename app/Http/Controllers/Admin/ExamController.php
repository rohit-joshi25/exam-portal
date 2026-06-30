<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Admin;
use App\Models\Exam;
use App\Models\Question;
use App\Models\School;
use App\Support\ExamPayloadCache;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ExamController extends Controller
{
    public function index(Request $request)
    {
        $admin = auth('admin')->user();

        // Auto-close expired exams (single query)
        Exam::where('school_id', $admin->school_id)
            ->where('status', 'published')
            ->whereHas('schedule', function ($q) {
                $q->where('end_at', '<=', now());
            })
            ->update(['status' => 'closed']);

        // Now fetch paginated exams
        $query = Exam::with('schedule')
            ->where('school_id', $admin->school_id);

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

        $exams = $query->latest()->paginate(20);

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
            'schoolRules',
            'questionBankStats',
            'defaultInstructions',
            'defaults'
        ));
    }

    public function store(Request $request)
    {
        // If new class entered, override dropdown
        if ($request->filled('new_class')) {
            $request->merge(['class' => $request->new_class]);
        }

        // If new subject entered, override dropdown
        if ($request->filled('new_subject')) {
            $request->merge(['subject' => $request->new_subject]);
        }
        $request->validate([
            'title' => 'required',
            'class' => 'required',
            'subject' => 'required',
            'academic_session' => 'required',
            'exam_type' => 'required|in:term,mock,final',
            'exam_mode' => 'required|in:school,olympiad',
            'registration_fee' => 'nullable|numeric|min:0',
            'registration_opens_at' => 'nullable|date',
            'registration_closes_at' => 'nullable|date|after_or_equal:registration_opens_at',
            'duration_minutes' => 'required|integer|min:1',
            'pass_marks' => 'nullable|integer|min:0',
            'negative_marks' => 'nullable|numeric|min:0',
            'result_release_mode' => 'nullable|in:immediate,manual',
        ]);

        $admin = auth('admin')->user();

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
            'shuffle_questions' => $request->boolean('shuffle_questions'),
            'shuffle_options' => $request->boolean('shuffle_options'),
            'instructions' => json_encode(
                array_values(array_filter($request->instructions ?? []))
            ),
            'rules' => [
                'result_release_mode' => $request->input('result_release_mode', 'immediate'),
                'disable_copy_paste' => $request->boolean('disable_copy_paste'),
                'full_screen_mode' => $request->boolean('full_screen_mode'),
            ],
            'status' => 'draft'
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
        $attached = $exam->selected_questions ?? [];

        if (!$setupStep) {
            if (empty($attached)) {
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

        if (in_array($setupStep, ['schedule', 'launch'], true) && empty($attached)) {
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

        $exam = Exam::where('school_id', $admin->school_id)
            ->findOrFail($id);

        $request->validate([
            'questions' => 'required|array'
        ]);

        $questions = Question::whereIn('id', $request->questions)
            ->where('school_id', $admin->school_id)
            ->where('class', $exam->class)
            ->where('subject', $exam->subject)
            ->get();

        $exam->update([
            'selected_questions' => $questions->pluck('id')->values()->toArray(),
            'total_marks' => $questions->sum('marks'),
        ]);

        ExamPayloadCache::forget($exam->id);

        $nextStep = $exam->exam_type === 'mock' ? 'launch' : 'schedule';

        return redirect()
            ->route('admin.exams.setup', ['id' => $exam->id, 'step' => $nextStep])
            ->with('success', 'Questions saved. Continue to ' . ($exam->exam_type === 'mock' ? 'launch' : 'schedule') . '.');
    }
    public function publish(Request $request, $id)
    {
        $admin = auth('admin')->user();

        $exam = Exam::where('school_id', $admin->school_id)
            ->findOrFail($id);

        if (empty($exam->selected_questions) || count($exam->selected_questions) === 0) {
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

    public function close($id)
    {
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

        // already array because of cast
        $ids = $exam->selected_questions ?? [];

        $questions = collect();

        if (!empty($ids)) {

            // keep same order as selected in exam
            $idsString = implode(',', $ids);

            $questions = Question::whereIn('id', $ids)
                ->orderByRaw("FIELD(id, $idsString)")
                ->get();
        }

        // since you removed sets & pivot
        $set = 'A';
        $sets = collect(['A']);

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

        return view('admin.exams.show', compact(
            'exam',
            'questions',
            'set',
            'sets',
            'attemptOptions',
            'assignableMonitors'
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

        return view('admin.exams.edit', compact('exam', 'attachedIds', 'questionBankCount', 'rules'));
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

        $existingRules = $exam->rules ?? [];
        if (is_string($existingRules)) {
            $existingRules = json_decode($existingRules, true) ?? [];
        }

        $exam->update([
            'title' => $request->title,
            'academic_session' => $request->academic_session,
            'exam_type' => $request->exam_type,
            'duration_minutes' => $request->duration_minutes,
            'pass_marks' => $request->pass_marks,
            'negative_marking' => $request->boolean('negative_marking'),
            'negative_marks' => $request->input('negative_marks', 0),
            'shuffle_questions' => $request->boolean('shuffle_questions'),
            'shuffle_options' => $request->boolean('shuffle_options'),
            'instructions' => json_encode(
                array_values(array_filter($request->instructions ?? []))
            ),
            'rules' => array_merge($existingRules, [
                'result_release_mode' => $request->input('result_release_mode', 'immediate'),
                'disable_copy_paste' => $request->boolean('disable_copy_paste'),
                'full_screen_mode' => $request->boolean('full_screen_mode'),
            ]),
        ]);

        if ($exam->status === 'published') {
            ExamPayloadCache::warm($exam->fresh());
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

    public function practice()
    {
        $admin = auth('admin')->user();

        $exams = Exam::where('school_id', $admin->school_id)
            ->where('exam_type', 'mock')
            // ->where('status', 'published')
            ->latest()
            ->paginate(20);

        return view('admin.exams.practice', compact('exams'));
    }

    public function solution(Exam $exam)
    {
        $admin = auth('admin')->user();

        abort_if($exam->school_id !== $admin->school_id, 403);

        // Ensure it's practice exam
        if ($exam->exam_type !== 'mock') {
            abort(404);
        }

        $questions = Question::whereIn('id', $exam->selected_questions ?? [])
            ->get();

        return view('admin.exams.solution', compact('exam', 'questions'));
    }

    public function practiceSolutions()
    {
        $admin = auth('admin')->user();

        $exams = Exam::where('school_id', $admin->school_id)
            ->where('exam_type', 'mock')
            ->latest()
            ->paginate(20);

        return view('admin.exams.practice-solutions', compact('exams'));
    }
}
