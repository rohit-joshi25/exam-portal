<?php

namespace App\Services;

use App\Models\Exam;
use App\Models\ExamAttempt;
use Carbon\CarbonInterface;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PaperSectionService
{
    /**
     * @param  array<int, mixed>  $raw
     * @param  array<int, int>  $selectedQuestionIds
     * @return array<int, array{id:string,name:string,duration_minutes:int,question_ids:array<int,int>}>|null
     */
    public function normalize(?array $raw, array $selectedQuestionIds, bool $enabled): ?array
    {
        if (! $enabled) {
            return null;
        }

        $selected = collect($selectedQuestionIds)->map(fn ($id) => (int) $id)->filter()->unique()->values();
        if ($selected->isEmpty()) {
            throw ValidationException::withMessages([
                'paper_sections' => 'Select questions before defining paper sections.',
            ]);
        }

        $sections = [];
        $used = [];

        foreach (array_values($raw ?? []) as $index => $row) {
            if (! is_array($row)) {
                continue;
            }

            $name = trim((string) ($row['name'] ?? ''));
            $duration = (int) ($row['duration_minutes'] ?? 0);
            $ids = collect($row['question_ids'] ?? [])
                ->map(fn ($id) => (int) $id)
                ->filter()
                ->unique()
                ->values();

            if ($name === '' && $ids->isEmpty() && $duration <= 0) {
                continue;
            }

            if ($name === '') {
                $name = 'Section ' . chr(65 + count($sections));
            }

            if ($duration < 1) {
                throw ValidationException::withMessages([
                    "paper_sections.{$index}.duration_minutes" => "{$name} needs a duration of at least 1 minute.",
                ]);
            }

            if ($ids->isEmpty()) {
                throw ValidationException::withMessages([
                    "paper_sections.{$index}.question_ids" => "{$name} must include at least one question.",
                ]);
            }

            foreach ($ids as $id) {
                if (! $selected->contains($id)) {
                    throw ValidationException::withMessages([
                        "paper_sections.{$index}.question_ids" => "{$name} includes a question that is not on this paper.",
                    ]);
                }
                if (isset($used[$id])) {
                    throw ValidationException::withMessages([
                        "paper_sections.{$index}.question_ids" => "Question {$id} is in more than one section.",
                    ]);
                }
                $used[$id] = true;
            }

            $sections[] = [
                'id' => (string) ($row['id'] ?? Str::uuid()),
                'name' => $name,
                'duration_minutes' => $duration,
                'question_ids' => $ids->all(),
            ];
        }

        if (count($sections) < 2) {
            throw ValidationException::withMessages([
                'paper_sections' => 'Add at least two timed sections, or turn sections off.',
            ]);
        }

        $missing = $selected->reject(fn ($id) => isset($used[$id]));
        if ($missing->isNotEmpty()) {
            throw ValidationException::withMessages([
                'paper_sections' => 'Every selected question must belong to a section.',
            ]);
        }

        return $sections;
    }

    public function totalDurationMinutes(?array $sections): int
    {
        return collect($sections ?? [])->sum(fn ($section) => (int) ($section['duration_minutes'] ?? 0));
    }

    public function hasSections(Exam $exam): bool
    {
        $sections = $exam->paper_sections ?? [];

        return is_array($sections) && count($sections) >= 2;
    }

    /**
     * @param  array<int, int>  $questionIds
     * @return array<int, int>
     */
    public function orderQuestionIds(Exam $exam, array $questionIds, bool $shuffleWithin): array
    {
        if (! $this->hasSections($exam)) {
            $ids = collect($questionIds)->map(fn ($id) => (int) $id)->values();

            return $shuffleWithin ? $ids->shuffle()->values()->all() : $ids->all();
        }

        $ordered = [];
        foreach ($exam->paper_sections as $section) {
            $ids = collect($section['question_ids'] ?? [])->map(fn ($id) => (int) $id)->filter()->values();
            $ordered = array_merge($ordered, $shuffleWithin ? $ids->shuffle()->values()->all() : $ids->all());
        }

        return $ordered;
    }

    public function sectionIdForQuestion(Exam $exam, int $questionId): ?string
    {
        foreach ($exam->paper_sections ?? [] as $section) {
            $ids = array_map('intval', $section['question_ids'] ?? []);
            if (in_array($questionId, $ids, true)) {
                return (string) ($section['id'] ?? '');
            }
        }

        return null;
    }

    /**
     * @return array<string, mixed>
     */
    public function syncState(Exam $exam, ExamAttempt $attempt, CarbonInterface $now): array
    {
        if (! $this->hasSections($exam)) {
            return [];
        }

        $previous = $attempt->section_state;
        $state = is_array($previous) ? $previous : [];
        if (($state['sections'] ?? []) === []) {
            $state = $this->freshState($exam, $now);
        }

        $state = $this->advanceExpired($exam, $state, $now);
        if (json_encode($previous) !== json_encode($state)) {
            $attempt->section_state = $state;
            $attempt->save();
        }

        return $state;
    }

    /**
     * @param  array<string, mixed>  $state
     * @return array<string, mixed>
     */
    public function payload(Exam $exam, array $state, CarbonInterface $now): array
    {
        $sections = [];
        foreach ($exam->paper_sections ?? [] as $section) {
            $id = (string) ($section['id'] ?? '');
            $row = $state['sections'][$id] ?? [];
            $isCurrent = $id === ($state['current_section_id'] ?? null);
            $sections[] = [
                'id' => $id,
                'name' => $section['name'] ?? 'Section',
                'duration_minutes' => (int) ($section['duration_minutes'] ?? 0),
                'question_ids' => array_map('intval', $section['question_ids'] ?? []),
                'locked' => (bool) ($row['locked'] ?? false),
                'remaining_seconds' => $this->sectionRemaining($row, $now, $isCurrent),
            ];
        }

        return [
            'paper_sections' => $sections,
            'current_section_id' => $state['current_section_id'] ?? ($sections[0]['id'] ?? null),
            'remaining_seconds' => $this->currentRemaining($state, $now),
            'all_sections_locked' => collect($state['sections'] ?? [])->every(fn ($row) => (bool) ($row['locked'] ?? false)),
        ];
    }

    /**
     * @param  array<string, mixed>  $state
     */
    public function currentRemaining(array $state, CarbonInterface $now): int
    {
        $currentId = $state['current_section_id'] ?? null;
        $row = $state['sections'][$currentId] ?? null;
        if (! is_array($row)) {
            return 0;
        }

        return $this->sectionRemaining($row, $now, true);
    }

    /**
     * @param  array<string, mixed>  $state
     */
    public function isQuestionLocked(Exam $exam, array $state, int $questionId): bool
    {
        $sectionId = $this->sectionIdForQuestion($exam, $questionId);
        if ($sectionId === null) {
            return false;
        }

        return (bool) ($state['sections'][$sectionId]['locked'] ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    private function freshState(Exam $exam, CarbonInterface $now): array
    {
        $sections = [];
        $firstId = null;
        foreach ($exam->paper_sections as $index => $section) {
            $id = (string) ($section['id'] ?? '');
            if ($firstId === null) {
                $firstId = $id;
            }
            $sections[$id] = [
                'duration_seconds' => (int) ($section['duration_minutes'] ?? 0) * 60,
                'started_at' => $index === 0 ? $now->toIso8601String() : null,
                'locked' => false,
                'locked_at' => null,
            ];
        }

        return [
            'current_section_id' => $firstId,
            'sections' => $sections,
        ];
    }

    /**
     * @param  array<string, mixed>  $state
     * @return array<string, mixed>
     */
    private function advanceExpired(Exam $exam, array $state, CarbonInterface $now): array
    {
        $order = collect($exam->paper_sections ?? [])->pluck('id')->map(fn ($id) => (string) $id)->all();

        for ($guard = 0; $guard < count($order); $guard++) {
            $currentId = $state['current_section_id'] ?? null;
            $row = $state['sections'][$currentId] ?? null;
            if (! is_array($row) || ($row['locked'] ?? false)) {
                $next = $this->nextUnlocked($state, $order, $currentId);
                if ($next === null) {
                    break;
                }
                $state['current_section_id'] = $next;
                $state['sections'][$next]['started_at'] = $state['sections'][$next]['started_at'] ?? $now->toIso8601String();
                continue;
            }

            if ($this->sectionRemaining($row, $now, true) > 0) {
                break;
            }

            $state['sections'][$currentId]['locked'] = true;
            $state['sections'][$currentId]['locked_at'] = $now->toIso8601String();
            $state['sections'][$currentId]['remaining_snapshot'] = 0;
            $next = $this->nextUnlocked($state, $order, $currentId);
            if ($next === null) {
                $state['current_section_id'] = $currentId;
                break;
            }
            $state['current_section_id'] = $next;
            $state['sections'][$next]['started_at'] = $now->toIso8601String();
        }

        return $state;
    }

    /**
     * @param  array<string, mixed>  $state
     * @param  array<int, string>  $order
     */
    private function nextUnlocked(array $state, array $order, ?string $currentId): ?string
    {
        $start = array_search($currentId, $order, true);
        $start = $start === false ? -1 : (int) $start;
        for ($i = $start + 1; $i < count($order); $i++) {
            $id = $order[$i];
            if (! ($state['sections'][$id]['locked'] ?? false)) {
                return $id;
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function sectionRemaining(array $row, CarbonInterface $now, bool $isCurrent): int
    {
        if ($row['locked'] ?? false) {
            return 0;
        }

        $duration = (int) ($row['duration_seconds'] ?? 0);
        if (! $isCurrent || empty($row['started_at'])) {
            return $duration;
        }

        $started = \Carbon\Carbon::parse($row['started_at']);
        $elapsed = max(0, $started->diffInSeconds($now, false));

        return max(0, $duration - $elapsed);
    }
}
