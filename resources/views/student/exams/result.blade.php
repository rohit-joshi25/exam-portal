@extends('layouts.student')
@section('title','Marksheet')

@section('content')

@php
$first = $allAttempts->first();
$totalMax = 0;
$totalObtained = 0;
@endphp

@if(!$first)
<div class="mx-auto max-w-4xl space-y-6">
    <div class="rounded-3xl border border-rose-200 bg-rose-50 px-6 py-10 text-center">
        <div class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-2xl bg-rose-100 text-2xl text-rose-600">
            <i class="bi bi-x-circle"></i>
        </div>
        <h2 class="text-lg font-semibold text-rose-800">Result Not Available</h2>
        <p class="mt-2 text-sm text-rose-700/80">This result is not approved or does not exist.</p>
        <a href="{{ route('student.results.index') }}" class="mt-5 inline-flex items-center rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">
            Back to results
        </a>
    </div>
</div>
@return
@endif

<div class="mx-auto max-w-5xl space-y-4">
    <div class="flex flex-col gap-3 rounded-2xl border border-gray-100 bg-white px-4 py-3 shadow-sm sm:flex-row sm:items-center sm:justify-between sm:px-5 print:hidden">
        <a href="{{ route('student.results.index') }}" class="inline-flex items-center text-sm font-semibold text-indigo-600 hover:text-indigo-700">
            <i class="bi bi-arrow-left mr-2"></i> Back to results
        </a>
        <div class="flex flex-wrap gap-2">
            <button type="button" onclick="window.print()" class="inline-flex flex-1 items-center justify-center rounded-xl border border-gray-200 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 sm:flex-none">
                <i class="bi bi-printer mr-2"></i> Print report
            </button>
            @if($first)
            <a href="{{ route('student.marksheet.download', $first->id) }}" class="inline-flex flex-1 items-center justify-center rounded-xl bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700 sm:flex-none">
                <i class="bi bi-download mr-2"></i> Download PDF
            </a>
            @endif
        </div>
    </div>

<div class="overflow-hidden rounded-2xl border border-gray-300 bg-white p-4 shadow-xl sm:rounded-none sm:p-6 md:p-10 print:rounded-none print:border-0 print:p-0 print:shadow-none">

    <!-- ================= SCHOOL HEADER ================= -->
    <div class="mb-6 flex flex-col items-center gap-4 border-b-4 border-gray-800 pb-6 sm:mb-8 sm:flex-row sm:items-center sm:justify-between sm:gap-3">

        <!-- Institution Logo -->
        <div class="flex w-full justify-center sm:w-1/5 sm:justify-start">
            <img src="{{ public_storage_url($school->logo) }}" alt="Institution logo" class="h-16 object-contain sm:h-24">
        </div>

        <!-- Institution Info -->
        <div class="w-full text-center sm:w-3/5">
            <h1 class="text-xl font-extrabold uppercase tracking-wide text-gray-800 sm:text-2xl md:text-3xl">
                {{ $school->name }}
            </h1>

            <p class="mt-1 text-xs text-gray-600 sm:text-sm">
                Affiliation No : {{ $school->code }}
            </p>

            <p class="break-words text-xs text-gray-600 sm:text-sm">
                Ph: {{ $school->contact_number ?: 'N/A' }} |
                Email: {{ $school->email ?: 'N/A' }}
            </p>

            <h2 class="mt-3 text-base font-bold text-gray-900 sm:mt-4 sm:text-lg">
                Academic Report
            </h2>
        </div>

        <!-- Student Photo -->
        <div class="flex w-full justify-center sm:w-1/5 sm:justify-end">
            <img src="{{ public_storage_url($student->photo) }}"
                alt="Student photo"
                class="h-24 w-20 object-cover border-2 border-gray-400 shadow sm:h-28 sm:w-24">
        </div>
    </div>


    <!-- ================= STUDENT INFO ================= -->
    <div class="mb-6 grid grid-cols-1 gap-3 rounded border border-gray-200 bg-gray-50 p-4 text-sm sm:mb-8 sm:grid-cols-2 sm:gap-6 sm:p-6">

        <div class="break-words"><span class="font-semibold">Name :</span> {{ $student->name }}</div>
        <div><span class="font-semibold">Roll No :</span> {{ $student->roll_no ?: 'N/A' }}</div>

        <div><span class="font-semibold">Class :</span> {{ $student->grade ?: 'N/A' }}</div>
        <div class="break-words"><span class="font-semibold">Admission No :</span> {{ $student->admission_number ?: 'N/A' }}</div>

        <div class="break-words"><span class="font-semibold">Email :</span> {{ $student->email ?: 'N/A' }}</div>
        <div><span class="font-semibold">Phone :</span> {{ $student->phone_number ?: 'N/A' }}</div>

        <div class="break-words sm:col-span-2 md:col-span-1"><span class="font-semibold">Address :</span> {{ $student->address ?: 'N/A' }}</div>
        <div><span class="font-semibold">Date of Birth :</span>
            @php
                $dobRaw = $student->dob ?? null;
                $dobLabel = 'N/A';
                if (! empty($dobRaw)) {
                    try {
                        $dobLabel = \Carbon\Carbon::parse($dobRaw)->format('d-m-Y');
                    } catch (\Throwable $e) {
                        $dobLabel = (string) $dobRaw;
                    }
                }
            @endphp
            {{ $dobLabel }}
        </div>

    </div>


    <!-- ================= SUBJECT TABLE ================= -->
    <div class="-mx-1 overflow-x-auto sm:mx-0">
    <table class="mb-6 w-full min-w-[28rem] text-sm border border-gray-300">

        <thead class="bg-gray-800 text-white">
            <tr>
                <th class="border px-3 py-2 text-left sm:px-4 sm:py-3">Subject</th>
                <th class="border px-3 py-2 text-center sm:px-4 sm:py-3">Max Marks</th>
                <th class="border px-3 py-2 text-center sm:px-4 sm:py-3">Marks Obtained</th>
                <th class="border px-3 py-2 text-center sm:px-4 sm:py-3">Grade</th>
            </tr>
        </thead>

        <tbody class="bg-white">

            @foreach($allAttempts as $attempt)

            @php
            $max = $attempt->exam->total_marks;
            $score = $attempt->score;
            $passMarks = $attempt->exam->pass_marks ?? 33;

            $totalMax += $max;
            $totalObtained += $score;

            $percentage = $max > 0 ? ($score/$max)*100 : 0;

            if ($percentage >= 91) $grade = 'A+';
            elseif ($percentage >= 81) $grade = 'A';
            elseif ($percentage >= 71) $grade = 'B+';
            elseif ($percentage >= 61) $grade = 'B';
            elseif ($percentage >= 51) $grade = 'C+';
            elseif ($percentage >= 41) $grade = 'C';
            elseif ($percentage >= 33) $grade = 'D';
            else $grade = 'E';
            @endphp

            <tr class="hover:bg-gray-50">
                <td class="border px-3 py-2 sm:px-4">{{ $attempt->exam->subject }}</td>
                <td class="border px-3 py-2 text-center sm:px-4">{{ $max }}</td>
                <td class="border px-3 py-2 text-center sm:px-4">{{ $score }}</td>
                <td class="border px-3 py-2 text-center font-semibold sm:px-4">{{ $grade }}</td>
            </tr>

            @endforeach

        </tbody>

        @php
        $overallPercentage = $totalMax > 0
        ? round(($totalObtained / $totalMax) * 100, 2)
        : 0;

        if ($overallPercentage >= 91) $overallGrade = 'A+';
        elseif ($overallPercentage >= 81) $overallGrade = 'A';
        elseif ($overallPercentage >= 71) $overallGrade = 'B+';
        elseif ($overallPercentage >= 61) $overallGrade = 'B';
        elseif ($overallPercentage >= 51) $overallGrade = 'C+';
        elseif ($overallPercentage >= 41) $overallGrade = 'C';
        elseif ($overallPercentage >= 33) $overallGrade = 'D';
        else $overallGrade = 'E';

        $finalStatus = $overallPercentage >= 33 ? 'PASS' : 'FAIL';
        @endphp

        <tfoot class="font-semibold">

            <tr class="bg-gray-100">
                <td class="border px-3 py-3 sm:px-4">Total</td>
                <td class="border px-3 py-3 text-center sm:px-4">{{ $totalMax }}</td>
                <td class="border px-3 py-3 text-center sm:px-4">{{ $totalObtained }}</td>
                <td class="border px-3 py-3 text-center sm:px-4">{{ $overallGrade }}</td>
            </tr>

            <tr class="bg-yellow-50">
                <td class="border px-3 py-3 font-bold sm:px-4">Result</td>
                <td class="border px-3 py-3 text-center sm:px-4">
                    {{ $overallPercentage }} %
                </td>
                <td class="border px-3 py-3 text-center font-bold sm:px-4">
                    Grade : {{ $overallGrade }}
                </td>
                <td class="border px-3 py-3 text-center font-bold sm:px-4
                    {{ $finalStatus == 'PASS' ? 'text-green-600' : 'text-red-600' }}">
                    {{ $finalStatus }}
                </td>
            </tr>

        </tfoot>

    </table>
    </div>


    <!-- ================= FINAL SUMMARY ================= -->
    <div class="mt-8 sm:mt-10">

        <h3 class="mb-4 text-center text-sm font-bold text-gray-800 sm:text-base">
            Grading Scale for Scholastic Areas
        </h3>

        {{-- Desktop / tablet table --}}
        <div class="hidden overflow-x-auto sm:block">
        <table class="w-full min-w-[40rem] border border-gray-300 text-center text-sm">

            <tr class="bg-gray-200 font-semibold">
                <td class="border px-2 py-2 md:px-3">Marks Range (%)</td>
                <td class="border px-2 py-2 md:px-3">91-100</td>
                <td class="border px-2 py-2 md:px-3">81-90</td>
                <td class="border px-2 py-2 md:px-3">71-80</td>
                <td class="border px-2 py-2 md:px-3">61-70</td>
                <td class="border px-2 py-2 md:px-3">51-60</td>
                <td class="border px-2 py-2 md:px-3">41-50</td>
                <td class="border px-2 py-2 md:px-3">33-40</td>
                <td class="border px-2 py-2 md:px-3">Below 33</td>
            </tr>

            <tr>
                <td class="border px-2 py-2 font-semibold md:px-3">Grade</td>
                <td class="border px-2 py-2 md:px-3">A+</td>
                <td class="border px-2 py-2 md:px-3">A</td>
                <td class="border px-2 py-2 md:px-3">B+</td>
                <td class="border px-2 py-2 md:px-3">B</td>
                <td class="border px-2 py-2 md:px-3">C+</td>
                <td class="border px-2 py-2 md:px-3">C</td>
                <td class="border px-2 py-2 md:px-3">D</td>
                <td class="border px-2 py-2 md:px-3">E (Fail)</td>
            </tr>

        </table>
        </div>

        {{-- Mobile grade cards --}}
        <div class="grid grid-cols-2 gap-2 sm:hidden">
            @foreach([
                ['91-100', 'A+'],
                ['81-90', 'A'],
                ['71-80', 'B+'],
                ['61-70', 'B'],
                ['51-60', 'C+'],
                ['41-50', 'C'],
                ['33-40', 'D'],
                ['Below 33', 'E (Fail)'],
            ] as [$range, $g])
            <div class="rounded-xl border border-gray-200 bg-gray-50 px-3 py-2 text-center">
                <p class="text-[10px] font-semibold uppercase tracking-wide text-gray-500">{{ str_contains($range, 'Below') ? $range : $range . '%' }}</p>
                <p class="mt-0.5 text-sm font-bold text-gray-800">{{ $g }}</p>
            </div>
            @endforeach
        </div>

    </div>

</div>
</div>

@endsection
