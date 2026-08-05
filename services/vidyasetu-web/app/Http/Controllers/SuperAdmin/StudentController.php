<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\SuperAdmin\Concerns\CallsSuperAdminBff;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class StudentController extends Controller
{
    use CallsSuperAdminBff;

    public function index(Request $request): View
    {
        $schools = $this->schoolsOptions($request);

        try {
            $body = $this->bffGet($request, '/api/v1/students', array_filter([
                'search' => $request->query('search'),
                'school_id' => $request->query('school_id'),
                'status' => $request->query('status'),
                'page' => $request->query('page'),
                'per_page' => 20,
            ], fn ($v) => $v !== null && $v !== ''));

            $key = isset($body['students']) ? 'students' : 'data';

            return view('superadmin.students.index', [
                'students' => $this->paginateFromBody($request, $body, $key),
                'schools' => $schools,
            ]);
        } catch (RuntimeException $e) {
            $this->flashBffError($request, $e);

            return view('superadmin.students.index', [
                'students' => $this->emptyPaginator($request, 20),
                'schools' => $schools,
            ]);
        }
    }

    public function show(Request $request, int $id): View|RedirectResponse
    {
        try {
            $body = $this->bffGet($request, '/api/v1/students/'.$id);
            $row = $body['data'] ?? $body['student'] ?? $body;

            return view('superadmin.students.show', [
                'student' => web_object(is_array($row) ? $row : ['id' => $id]),
                'schools' => $this->schoolsOptions($request),
                'exams' => web_collect(is_array($body['exams'] ?? null) ? $body['exams'] : []),
            ]);
        } catch (RuntimeException $e) {
            return redirect()->route('superadmin.students.index')->with('error', $e->getMessage());
        }
    }

    public function toggleStatus(Request $request, int $id): RedirectResponse
    {
        try {
            $this->bffPost($request, '/api/v1/students/'.$id.'/toggle-status', $request->except(['_token']));
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Student status updated.');
    }

    public function transfer(Request $request, int $id): RedirectResponse
    {
        try {
            $this->bffPost($request, '/api/v1/students/'.$id.'/transfer', $request->except(['_token']));
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Student transferred.');
    }

    public function resetExam(Request $request, int $id): RedirectResponse
    {
        return back()->with('error', 'Reset exam is not available via SuperAdmin BFF yet.');
    }

    public function bulkAction(Request $request): RedirectResponse
    {
        try {
            $this->bffPost($request, '/api/v1/students/bulk-action', $request->except(['_token']));
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Bulk action completed.');
    }
}
