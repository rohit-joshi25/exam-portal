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
            <button type="button" onclick="window.print()" class="inline-flex items-center rounded-xl border border-gray-200 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                <i class="bi bi-printer mr-2"></i> Print report
            </button>
            @if($first)
            <a href="{{ route('student.marksheet.download', $first->id) }}" class="inline-flex items-center rounded-xl bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700">
                <i class="bi bi-download mr-2"></i> Download PDF
            </a>
            @endif
        </div>
    </div>

<div class="bg-white p-10 border border-gray-300 shadow-xl relative print:shadow-none print:border-0">

    <!-- ================= SCHOOL HEADER ================= -->
    <div class="flex justify-between items-center border-b-4 border-gray-800 pb-6 mb-8">

        <!-- School Logo -->
        <div class="w-1/5">
            <img src="{{ public_storage_url($school->logo) }}" class="h-24 object-contain">
        </div>

        <!-- School Info -->
        <div class="w-3/5 text-center">
            <h1 class="text-3xl font-extrabold uppercase tracking-wide text-gray-800">
                {{ $school->name }}
            </h1>

            <p class="text-sm text-gray-600 mt-1">
                Affiliation No : {{ $school->code }}
            </p>

            <p class="text-sm text-gray-600">
                Ph: {{ $school->contact_number ?: 'N/A' }} |
                Email: {{ $school->email ?: 'N/A' }}
            </p>

            <h2 class="mt-4 text-lg font-bold text-gray-900">
                Academic Report
            </h2>

            
        </div>

        <!-- Student Photo -->
        <div class="w-1/5 text-right">
            <img src="{{ public_storage_url($student->photo) }}"
                class="h-28 w-24 object-cover border-2 border-gray-400 shadow">
        </div>
    </div>


    <!-- ================= STUDENT INFO ================= -->
    <div class="grid grid-cols-2 gap-6 text-sm mb-8 bg-gray-50 p-6 rounded border border-gray-200">

        <div><span class="font-semibold">Name :</span> {{ $student->name }}</div>
        <div><span class="font-semibold">Roll No :</span> {{ $student->roll_no ?: 'N/A' }}</div>

        <div><span class="font-semibold">Class :</span> {{ $student->grade ?: 'N/A' }}</div>
        <div><span class="font-semibold">Admission No :</span> {{ $student->admission_number ?: 'N/A' }}</div>

        <div><span class="font-semibold">Email :</span> {{ $student->email ?: 'N/A' }}</div>
        <div><span class="font-semibold">Phone :</span> {{ $student->phone_number ?: 'N/A' }}</div>

        <div><span class="font-semibold">Address :</span> {{ $student->address ?: 'N/A' }}</div>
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
    <table class="w-full text-sm border border-gray-300 mb-6">

        <thead class="bg-gray-800 text-white">
            <tr>
                <th class="border px-4 py-3 text-left">Subject</th>
                <th class="border px-4 py-3 text-center">Max Marks</th>
                <th class="border px-4 py-3 text-center">Marks Obtained</th>
                <th class="border px-4 py-3 text-center">Grade</th>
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
                <td class="border px-4 py-2">{{ $attempt->exam->subject }}</td>
                <td class="border px-4 py-2 text-center">{{ $max }}</td>
                <td class="border px-4 py-2 text-center">{{ $score }}</td>
                <td class="border px-4 py-2 text-center font-semibold">{{ $grade }}</td>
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
                <td class="border px-4 py-3">Total</td>
                <td class="border px-4 py-3 text-center">{{ $totalMax }}</td>
                <td class="border px-4 py-3 text-center">{{ $totalObtained }}</td>
                <td class="border px-4 py-3 text-center">{{ $overallGrade }}</td>
            </tr>

            <tr class="bg-yellow-50">
                <td class="border px-4 py-3 font-bold">Result</td>
                <td class="border px-4 py-3 text-center">
                    {{ $overallPercentage }} %
                </td>
                <td class="border px-4 py-3 text-center font-bold">
                    Grade : {{ $overallGrade }}
                </td>
                <td class="border px-4 py-3 text-center font-bold 
                    {{ $finalStatus == 'PASS' ? 'text-green-600' : 'text-red-600' }}">
                    {{ $finalStatus }}
                </td>
            </tr>

        </tfoot>

    </table>


    <!-- ================= FINAL SUMMARY ================= -->
    <div class="mt-10">

        <h3 class="font-bold mb-4 text-center text-gray-800 text-base">
            Grading Scale for Scholastic Areas
        </h3>

        <table class="w-full border border-gray-300 text-sm text-center">

            <tr class="bg-gray-200 font-semibold">
                <td class="border px-3 py-2">Marks Range (%)</td>
                <td class="border px-3 py-2">91-100</td>
                <td class="border px-3 py-2">81-90</td>
                <td class="border px-3 py-2">71-80</td>
                <td class="border px-3 py-2">61-70</td>
                <td class="border px-3 py-2">51-60</td>
                <td class="border px-3 py-2">41-50</td>
                <td class="border px-3 py-2">33-40</td>
                <td class="border px-3 py-2">Below 33</td>
            </tr>

            <tr>
                <td class="border px-3 py-2 font-semibold">Grade</td>
                <td class="border px-3 py-2">A+</td>
                <td class="border px-3 py-2">A</td>
                <td class="border px-3 py-2">B+</td>
                <td class="border px-3 py-2">B</td>
                <td class="border px-3 py-2">C+</td>
                <td class="border px-3 py-2">C</td>
                <td class="border px-3 py-2">D</td>
                <td class="border px-3 py-2">E (Fail)</td>
            </tr>

        </table>

    </div>

</div>
</div>

@endsection