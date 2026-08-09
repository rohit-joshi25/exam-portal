<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\CallsAdminBff;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class StudentController extends Controller
{
    use CallsAdminBff;

    public function index(Request $request): View
    {
        $defaultGrades = ['1', '2', '3', '4', '5', '6', '7', '8', '9', '10', '11', '12'];

        try {
            $body = $this->bffGet($request, '/api/v1/students', array_filter([
                'search' => $request->query('search'),
                'grade' => $request->query('grade'),
                'class' => $request->query('grade') ?? $request->query('class'),
                'status' => $request->query('status'),
                'page' => $request->query('page'),
                'per_page' => 20,
            ], fn ($v) => $v !== null && $v !== ''));

            $key = isset($body['students']) ? 'students' : 'data';
            $grades = $body['grades'] ?? $body['classes'] ?? $defaultGrades;
            if (! is_array($grades) || $grades === []) {
                $grades = $defaultGrades;
            }
            $grades = collect($grades)->map(fn ($g) => is_array($g) ? ($g['grade'] ?? $g['class'] ?? '') : (string) $g)
                ->filter()
                ->values();

            return view('admin.students.index', [
                'students' => $this->paginateFromBody($request, $body, $key),
                'grades' => $grades,
            ]);
        } catch (RuntimeException $e) {
            $this->flashBffError($request, $e);

            return view('admin.students.index', [
                'students' => $this->emptyPaginator($request, 20),
                'grades' => collect($defaultGrades),
            ]);
        }
    }

    public function create(Request $request): View
    {
        $nextAdmission = null;
        try {
            $body = $this->bffGet($request, '/api/v1/students/next-admission-number');
            $nextAdmission = $body['admission_number'] ?? $body['data'] ?? null;
        } catch (RuntimeException) {
            // optional
        }

        return view('admin.students.create', [
            'nextAdmissionNumber' => $nextAdmission,
            'grades' => ['1', '2', '3', '4', '5', '6', '7', '8', '9', '10', '11', '12'],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        try {
            $this->bffPost($request, '/api/v1/students', $request->except(['_token']));
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.students.index')->with('success', 'Student created.');
    }

    public function show(Request $request, int $student): View|RedirectResponse
    {
        try {
            $body = $this->bffGet($request, '/api/v1/students/'.$student);
            $row = $body['data'] ?? $body['student'] ?? $body;

            return view('admin.students.edit', [
                'student' => web_object(is_array($row) ? $row : ['id' => $student]),
            ]);
        } catch (RuntimeException $e) {
            return redirect()->route('admin.students.index')->with('error', $e->getMessage());
        }
    }

    public function edit(Request $request, int $student): View|RedirectResponse
    {
        return $this->show($request, $student);
    }

    public function update(Request $request, int $student): RedirectResponse
    {
        try {
            $this->bffPut($request, '/api/v1/students/'.$student, $request->except(['_token', '_method']));
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.students.index')->with('success', 'Student updated.');
    }

    public function destroy(Request $request, int $student): RedirectResponse
    {
        try {
            $this->bffDelete($request, '/api/v1/students/'.$student);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.students.index')->with('success', 'Student deleted.');
    }

    public function bulkCreate(Request $request): View
    {
        return view('admin.students.bulk_create');
    }

    public function bulkStore(Request $request): RedirectResponse
    {
        try {
            $body = $this->bffPost($request, '/api/v1/students/bulk-import', $request->except(['_token']));
            $report = $body['report'] ?? $body['data'] ?? [
                'imported' => (int) ($body['imported'] ?? 0),
                'skipped' => (int) ($body['skipped'] ?? 0),
                'failed' => (int) ($body['failed'] ?? 0),
            ];
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.students.index')->with('bulk_report', $report)->with('success', 'Bulk import completed.');
    }

    public function downloadSample(Request $request): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="student_import_sample.csv"',
        ];

        $columns = ['Name', 'Email', 'Password', 'Phone Number', 'Address', 'Admission Number', 'Grade', 'Aadhar Number'];

        return response()->stream(function () use ($columns) {
            $file = fopen('php://output', 'w');
            fputcsv($file, $columns);
            fputcsv($file, ['John Doe', 'john.doe@example.com', 'Password@123', '9876543210', '123 Main St, City', 'ADM001', '10', '123456789012']);
            fclose($file);
        }, 200, $headers);
    }

    public function batchAssign(Request $request): View
    {
        try {
            $body = $this->bffGet($request, '/api/v1/students', [
                'per_page' => 200,
                'page' => $request->query('page'),
            ]);
            $key = isset($body['students']) ? 'students' : 'data';
            $students = $this->paginateFromBody($request, $body, $key);
        } catch (RuntimeException $e) {
            $this->flashBffError($request, $e);
            $students = $this->emptyPaginator($request, 200);
        }

        return view('admin.students.batch_assignment', compact('students'));
    }

    public function batchUpdate(Request $request): RedirectResponse
    {
        try {
            $this->bffPost($request, '/api/v1/students/batch-grade', $request->except(['_token']));
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Batch assignment updated.');
    }
}
