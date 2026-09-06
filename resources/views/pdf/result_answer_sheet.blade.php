<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Result Answer Sheet</title>
    <style>
        @page { margin: 16px 14px; }
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 11px;
            color: #1f2937;
            margin: 0;
            padding: 0;
            background: #f3f4f6;
        }
        .page {
            background: #f3f4f6;
            padding: 4px 2px 10px;
        }
        .cover {
            background: #ffffff;
            border: 1px solid #e5e7eb;
            border-radius: 10px;
            padding: 14px 16px;
            margin-bottom: 12px;
        }
        .cover h1 {
            font-size: 15px;
            margin: 0 0 2px;
            color: #111827;
        }
        .cover h2 {
            font-size: 11px;
            margin: 0 0 10px;
            color: #6b7280;
            font-weight: normal;
        }
        .meta { width: 100%; border-collapse: collapse; }
        .meta td { padding: 2px 0; vertical-align: top; font-size: 10px; }
        .meta .k { color: #9ca3af; width: 88px; }
        .meta .v { color: #111827; }
        .score {
            margin-top: 8px;
            padding-top: 8px;
            border-top: 1px solid #f3f4f6;
            font-size: 12px;
        }
        .score strong { font-size: 14px; color: #111827; }

        .card {
            background: #ffffff;
            border: 1px solid #e5e7eb;
            border-radius: 10px;
            padding: 12px 14px 14px;
            margin-bottom: 10px;
            page-break-inside: avoid;
        }
        .head { width: 100%; border-collapse: collapse; margin-bottom: 8px; }
        .head td { vertical-align: middle; padding: 0; }
        .qbadge {
            display: inline-block;
            background: #1e3a5f;
            color: #ffffff;
            font-size: 10px;
            font-weight: bold;
            padding: 3px 8px;
            border-radius: 5px;
            letter-spacing: 0.3px;
        }
        .marks {
            color: #9ca3af;
            font-size: 10px;
            padding-left: 8px;
        }
        .answered {
            color: #2563eb;
            font-size: 10px;
            font-weight: bold;
            padding-left: 12px;
        }
        .pill {
            display: inline-block;
            font-size: 9px;
            font-weight: bold;
            padding: 3px 9px;
            border-radius: 999px;
            color: #ffffff;
            margin-left: 4px;
        }
        .pill-ok { background: #16a34a; }
        .pill-bad { background: #dc2626; }
        .pill-skip { background: #9ca3af; }
        .pill-dim {
            background: #e5e7eb;
            color: #9ca3af;
        }

        .qtext {
            font-size: 12px;
            color: #111827;
            line-height: 1.45;
            margin: 0 0 10px;
        }
        .qimg {
            max-width: 100%;
            max-height: 190px;
            margin: 0 0 10px;
            border: 1px solid #e5e7eb;
        }
        .optimg {
            max-width: 100%;
            max-height: 140px;
            margin-top: 6px;
            display: block;
        }

        .opt {
            border: 1px solid #e5e7eb;
            background: #fafafa;
            border-radius: 8px;
            padding: 8px 10px;
            margin: 0 0 6px;
            font-size: 11px;
            color: #374151;
            page-break-inside: avoid;
        }
        .opt-correct {
            border-color: #86efac;
            background: #ecfdf5;
            color: #14532d;
        }
        .opt-student {
            border-color: #fca5a5;
            background: #fef2f2;
            color: #7f1d1d;
        }
        .opt-both {
            border-color: #86efac;
            background: #ecfdf5;
            color: #14532d;
        }
        .tag {
            font-weight: bold;
            font-size: 10px;
        }
        .tag-ok { color: #16a34a; }
        .tag-bad { color: #dc2626; }

        .footer {
            margin-top: 8px;
            font-size: 9px;
            color: #9ca3af;
            text-align: center;
        }
    </style>
</head>
<body>
@php
    $splitLetters = static function (string $value): array {
        if ($value === '' || $value === '—') {
            return [];
        }
        $parts = preg_split('#[,\s|/;]+#', strtoupper(trim($value))) ?: [];

        return array_values(array_unique(array_filter(array_map('trim', $parts))));
    };
@endphp
<div class="page">
    <div class="cover">
        <h1>{{ $school->name ?? config('app.name') }}</h1>
        <h2>Exam result — question paper with answers</h2>
        <table class="meta">
            <tr>
                <td class="k">Student</td>
                <td class="v"><strong>{{ $student->name ?? '—' }}</strong>
                    @if(!empty($student->email)) · {{ $student->email }}@endif
                </td>
                <td class="k">Roll / Adm</td>
                <td class="v">{{ $student->roll_no ?? $student->admission_no ?? '—' }}</td>
            </tr>
            <tr>
                <td class="k">Exam</td>
                <td class="v"><strong>{{ $exam->title ?? '—' }}</strong></td>
                <td class="k">Class / Subject</td>
                <td class="v">{{ $exam->class ?? '—' }} / {{ $exam->subject ?? '—' }}</td>
            </tr>
            <tr>
                <td class="k">Submitted</td>
                <td class="v" colspan="3">{{ optional($attempt->submitted_at)->format('d M Y H:i') ?? '—' }}</td>
            </tr>
        </table>
        <div class="score">
            Score:
            <strong>{{ $attempt->score ?? 0 }}</strong>
            @if($exam->total_marks) / {{ $exam->total_marks }}@endif
            @if($exam->pass_marks)
                <span style="color:#9ca3af;font-size:10px;"> · pass {{ $exam->pass_marks }}</span>
            @endif
        </div>
    </div>

    @foreach($rows as $row)
        @php
            $selectedLetters = $splitLetters((string) ($row['selected'] ?? ''));
            $correctLetters = $splitLetters((string) ($row['correct'] ?? ''));
            $answeredLabel = $row['answered']
                ? implode(',', $selectedLetters)
                : '';
            $status = ! $row['answered'] ? 'skip' : ($row['is_correct'] ? 'ok' : 'bad');
            $optionImages = $row['option_images'] ?? [];
            $visibleOptions = collect(['A', 'B', 'C', 'D'])->filter(function ($letter) use ($row, $optionImages) {
                return filled($row['options'][$letter] ?? null) || ! empty($optionImages[$letter]);
            });
        @endphp
        <div class="card">
            <table class="head">
                <tr>
                    <td style="width:70%;">
                        <span class="qbadge">Q{{ $row['number'] }}</span>
                        <span class="marks">{{ $row['marks'] }} mark{{ (float) $row['marks'] == 1 ? '' : 's' }}</span>
                        @if($answeredLabel !== '')
                            <span class="answered">Answered: {{ $answeredLabel }}</span>
                        @endif
                    </td>
                    <td style="width:30%; text-align:right;">
                        @if($status === 'ok')
                            <span class="pill pill-ok">Correct</span>
                            <span class="pill pill-dim">Wrong</span>
                        @elseif($status === 'bad')
                            <span class="pill pill-dim">Correct</span>
                            <span class="pill pill-bad">Wrong</span>
                        @else
                            <span class="pill pill-skip">Not answered</span>
                        @endif
                    </td>
                </tr>
            </table>

            <div class="qtext">{{ filled($row['text']) ? $row['text'] : '' }}</div>
            @if(!empty($row['image']))
                <img src="{{ $row['image'] }}" class="qimg" alt="Question">
            @endif

            @if($visibleOptions->isNotEmpty())
                @foreach($visibleOptions as $letter)
                    @php
                        $text = $row['options'][$letter] ?? '';
                        $letter = strtoupper((string) $letter);
                        $isCorrect = in_array($letter, $correctLetters, true);
                        $isStudent = in_array($letter, $selectedLetters, true);
                        $cls = 'opt';
                        if ($isCorrect && $isStudent) {
                            $cls .= ' opt-both';
                        } elseif ($isCorrect) {
                            $cls .= ' opt-correct';
                        } elseif ($isStudent) {
                            $cls .= ' opt-student';
                        }
                    @endphp
                    <div class="{{ $cls }}">
                        <strong>{{ $letter }}.</strong> {{ $text }}
                        @if($isCorrect)
                            <span class="tag tag-ok">(Correct)</span>
                        @elseif($isStudent)
                            <span class="tag tag-bad">(Student)</span>
                        @endif
                        @if(!empty($optionImages[$letter]))
                            <img src="{{ $optionImages[$letter] }}" class="optimg" alt="Option {{ $letter }}">
                        @endif
                    </div>
                @endforeach
            @else
                <div class="opt">
                    Selected: <strong>{{ $row['selected'] }}</strong>
                    &nbsp;·&nbsp;
                    Correct: <strong>{{ $row['correct'] }}</strong>
                </div>
            @endif

            @if(!empty($row['explanation']))
                <div class="opt" style="margin-top:8px;background:#eff6ff;border-color:#bfdbfe;color:#1e3a8a;">
                    <strong>Explanation:</strong> {{ $row['explanation'] }}
                </div>
            @endif
        </div>
    @endforeach

    <div class="footer">
        Generated {{ now()->timezone(config('app.timezone', 'Asia/Kolkata'))->format('d M Y H:i') }}
        · Attempt #{{ $attempt->id }}
        · Powered by {{ config('app.name', 'VidyaSetu') }}
    </div>
</div>
</body>
</html>
