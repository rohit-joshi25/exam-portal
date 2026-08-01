<?php

namespace App\Http\Controllers\Student;

use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class InstructionsController extends StudentController
{
    public function __invoke(Request $request): View
    {
        try {
            $body = $this->bffGet($request, '/api/v1/instructions');
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        $generalInstructions = $body['general_instructions'] ?? null;
        $schoolInstructions = $body['school_instructions'] ?? null;
        $school = web_object($body['school'] ?? null);

        if ($generalInstructions && $generalInstructions === strip_tags($generalInstructions)) {
            $generalInstructions = nl2br(e($generalInstructions));
        }
        if ($schoolInstructions && $schoolInstructions === strip_tags($schoolInstructions)) {
            $schoolInstructions = nl2br(e($schoolInstructions));
        }

        return view('student.instructions', compact('generalInstructions', 'schoolInstructions', 'school'));
    }
}
