<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Imports\QuestionsExcelImport;
use App\Imports\QuestionsImport;
use App\Models\Admin;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\StreamedResponse;

class QuestionImportController extends Controller
{
    public function sample(): StreamedResponse
    {
        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename=questions_sample.csv',
        ];

        $columns = [
            'class', 'subject', 'topic', 'language', 'difficulty',
            'question_text', 'question_text_hi', 'marks',
            'option_a', 'option_b', 'option_c', 'option_d',
            'option_a_hi', 'option_b_hi', 'option_c_hi', 'option_d_hi',
            'correct_option',
        ];

        return response()->stream(function () use ($columns) {
            $file = fopen('php://output', 'w');
            fprintf($file, chr(0xEF).chr(0xBB).chr(0xBF));
            fputcsv($file, $columns);
            fputcsv($file, [
                '8', 'Science', 'Photosynthesis', 'bilingual', 'medium',
                'What is photosynthesis?', 'प्रकाश संश्लेषण क्या है?', '2',
                'Process by which plants make food', 'Process of breathing', 'Water cycle', 'Soil erosion',
                'पौधों द्वारा भोजन बनाने की प्रक्रिया', 'श्वसन की प्रक्रिया', 'जल चक्र', 'मृदा अपरदन',
                'A',
            ]);
            fclose($file);
        }, 200, $headers);
    }

    public function import(Request $request): JsonResponse
    {
        $maxKb = max(1, (int) config('question_bank.import_max_kilobytes', 5120));
        $maxRows = max(1, (int) config('question_bank.import_max_rows', 2000));

        $request->validate([
            'file' => 'required|file|mimes:csv,txt,xlsx|max:'.$maxKb,
        ]);

        /** @var Admin $admin */
        $admin = $request->attributes->get('auth_user');
        abort_unless($admin instanceof Admin, 403);

        $file = $request->file('file');
        $ext = strtolower($file->getClientOriginalExtension());

        try {
            if (in_array($ext, ['xlsx', 'xls'], true) && class_exists(Excel::class)) {
                $import = new QuestionsExcelImport($admin, $maxRows);
                Excel::import($import, $file);
                $imported = $import->imported;
                $skipped = $import->skipped;
            } else {
                $import = new QuestionsImport($admin, $maxRows);
                $import->importPath($file->getRealPath());
                $imported = $import->imported;
                $skipped = $import->skipped;
            }
        } catch (ValidationException $e) {
            throw $e;
        }

        Log::info('question.bulk_import', [
            'event' => 'question.bulk_import',
            'school_id' => $admin->school_id,
            'admin_id' => $admin->id,
            'filename' => $file->getClientOriginalName(),
            'extension' => $ext,
            'size_bytes' => $file->getSize(),
            'imported' => $imported,
            'skipped' => $skipped,
        ]);

        return response()->json([
            'success' => true,
            'imported' => $imported,
            'skipped' => $skipped,
        ]);
    }
}
