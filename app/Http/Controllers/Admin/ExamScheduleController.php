<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\ExamServiceException;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Exam;
use App\Services\Exam\ExamServiceClient;
use App\Support\ExamPayloadCache;
use Carbon\Carbon;

class ExamScheduleController extends Controller
{
    public function __construct(
        private readonly ExamServiceClient $exams,
    ) {}

    public function create($id)
    {
        return redirect()->route('admin.exams.setup', ['id' => $id, 'step' => 'schedule']);
    }

    public function reschedule($id)
    {
        $admin = auth('admin')->user();
        $exam = Exam::with('schedule')
            ->where('school_id', $admin->school_id)
            ->findOrFail($id);

        if ($exam->status === 'closed') {
            return redirect()
                ->route('admin.exams.show', $exam->id)
                ->with('error', 'Closed exams cannot be rescheduled.');
        }

        if ($exam->exam_type === 'mock') {
            return redirect()
                ->route('admin.exams.show', $exam->id)
                ->with('error', 'Practice exams do not use a schedule.');
        }

        return view('admin.exams.schedule', [
            'exam' => $exam,
            'reschedule' => true,
        ]);
    }

    public function store(Request $request, $id)
    {
        $admin = auth('admin')->user();
        $exam = Exam::where('school_id', $admin->school_id)->findOrFail($id);
        $wasPublished = $exam->status === 'published';

        if ($exam->status === 'closed') {
            return back()->with('error', 'Closed exams cannot be rescheduled.');
        }

        $request->validate([
            'start_at' => 'required',
            'end_at' => 'required',
        ]);

        $tz = (string) config('app.timezone', 'Asia/Kolkata');
        $startAt = Carbon::parse($request->start_at, $tz);
        $endAt = Carbon::parse($request->end_at, $tz);

        if ($endAt->lte($startAt)) {
            return back()
                ->withErrors(['end_at' => 'End time must be after start time'])
                ->withInput();
        }

        $payload = [
            'start_at' => $startAt->toDateTimeString(),
            'end_at' => $endAt->toDateTimeString(),
            'late_entry_allowed' => $request->boolean('late_entry_allowed'),
            'late_entry_minutes' => $request->input('late_entry_minutes', 0),
            'max_attempts' => $request->input('max_attempts', 1),
            'publish_now' => $request->boolean('publish_now'),
        ];

        try {
            $result = $this->exams->adminUpdateExamSchedule(
                $request->session()->get('admin_auth_token'),
                $request->session()->get('admin_refresh_token'),
                (int) $id,
                $payload,
            );
        } catch (ExamServiceException $e) {
            \Illuminate\Support\Facades\Log::warning('Exam schedule micro unavailable, falling back to DB', [
                'exam_id' => (int) $id,
                'message' => $e->getMessage(),
            ]);
            $result = ['status' => 503, 'body' => ['success' => false]];
        }

        if (($result['status'] ?? 500) !== 503) {
            $this->syncAdminRefreshedTokens($request, $result);
        }

        if (($result['status'] ?? 500) === 422) {
            $message = $result['body']['message'] ?? collect($result['body']['errors'] ?? [])->flatten()->first() ?? 'Unable to save schedule.';

            return back()->with('error', $message)->withInput();
        }

        if (($result['status'] ?? 500) === 200 && ($result['body']['success'] ?? false)) {
            $exam = Exam::findOrFail((int) $id);
            $fresh = $exam->fresh();

            ExamPayloadCache::warm($fresh);
            $this->notifyExamScheduleSaved($fresh, $wasPublished, $request->boolean('publish_now'));

            return $this->redirectAfterExamSave(
                $request,
                $exam,
                $result['body']['message'] ?? 'Exam schedule saved.'
            );
        }

        $admin = auth('admin')->user();

        $exam = Exam::where('school_id', $admin->school_id)
            ->findOrFail($id);

        $data = [
            'start_at' => $startAt,
            'end_at' => $endAt,
            'late_entry_allowed' => $request->boolean('late_entry_allowed'),
            'late_entry_minutes' => $request->input('late_entry_minutes', 0),
            'max_attempts' => $request->input('max_attempts', 1),
        ];

        if ($exam->schedule) {
            $exam->schedule->update($data);
        } else {
            $exam->schedule()->create($data);
        }

        $exam->refresh();

        if ($request->boolean('publish_now')) {
            if (!$exam->hasQuestionsConfigured()) {
                return back()->with('error', 'Attach questions before publishing.');
            }

            $exam->update(['status' => 'published']);
            ExamPayloadCache::warm($exam->fresh());
            $this->notifyExamScheduleSaved($exam->fresh(), $wasPublished, true);

            return $this->redirectAfterExamSave(
                $request,
                $exam,
                'Exam scheduled and published successfully.'
            );
        }

        return $this->redirectAfterExamSave(
            $request,
            $exam,
            'Exam schedule saved. Publish when ready.'
        );
    }

    private function redirectAfterExamSave(Request $request, Exam $exam, string $message)
    {
        return match ($request->input('redirect_to', 'list')) {
            'list' => redirect()->route('admin.exams.index')->with('success', $message),
            'blocks' => redirect()->route('admin.exams.monitor-blocks.index', $exam->id)->with('success', $message),
            default => redirect()->route('admin.exams.show', $exam->id)->with('success', $message),
        };
    }

    private function notifyExamScheduleSaved(Exam $exam, bool $wasPublished, bool $publishNow): void
    {
        if ($exam->status !== 'published') {
            return;
        }

        $notifier = app(\App\Services\ExamNotificationService::class);

        if ($wasPublished) {
            $notifier->notifyExamRescheduled($exam);

            return;
        }

        if ($publishNow) {
            $notifier->notifyExamPublished($exam);
        }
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
}
