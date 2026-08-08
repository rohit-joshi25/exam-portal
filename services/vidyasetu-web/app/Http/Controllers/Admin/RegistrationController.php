<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\CallsAdminBff;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class RegistrationController extends Controller
{
    use CallsAdminBff;

    public function index(Request $request, int $id): View|RedirectResponse
    {
        try {
            $examBody = $this->bffGet($request, '/api/v1/exams/'.$id);
            $examRow = $examBody['data'] ?? $examBody['exam'] ?? $examBody;
            $body = $this->bffGet($request, '/api/v1/exams/'.$id.'/registrations', array_filter([
                'payment_status' => $request->query('payment_status'),
                'slot_id' => $request->query('slot_id'),
                'q' => $request->query('q'),
                'page' => $request->query('page'),
                'per_page' => 20,
            ], fn ($v) => $v !== null && $v !== ''));
            $key = isset($body['registrations']) ? 'registrations' : 'data';

            return view('admin.exams.registrations.index', [
                'exam' => web_object(is_array($examRow) ? $examRow : ['id' => $id]),
                'registrations' => $this->paginateFromBody($request, $body, $key),
                'slots' => web_collect(is_array($body['slots'] ?? null) ? $body['slots'] : []),
            ]);
        } catch (RuntimeException $e) {
            $this->flashBffError($request, $e);

            return view('admin.exams.registrations.index', [
                'exam' => web_object(['id' => $id]),
                'registrations' => $this->emptyPaginator($request, 20),
                'slots' => collect(),
            ]);
        }
    }

    public function create(Request $request, int $id): View|RedirectResponse
    {
        try {
            $examBody = $this->bffGet($request, '/api/v1/exams/'.$id);
            $examRow = $examBody['data'] ?? $examBody['exam'] ?? $examBody;
        } catch (RuntimeException $e) {
            return redirect()->route('admin.exams.index')->with('error', $e->getMessage());
        }

        return view('admin.exams.registrations.create', [
            'exam' => web_object(is_array($examRow) ? $examRow : ['id' => $id]),
            'students' => collect(),
            'slots' => collect(),
        ]);
    }

    public function store(Request $request, int $id): RedirectResponse
    {
        try {
            $this->bffPost($request, '/api/v1/exams/'.$id.'/registrations', $request->except(['_token']));
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.exams.registrations.index', $id)->with('success', 'Registration created.');
    }

    public function fromStudents(Request $request, int $id): RedirectResponse
    {
        try {
            $this->bffPost($request, '/api/v1/exams/'.$id.'/registrations/from-students', $request->except(['_token']));
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.exams.registrations.index', $id)->with('success', 'Students registered.');
    }

    public function bulkCreate(Request $request, int $id): View|RedirectResponse
    {
        try {
            $examBody = $this->bffGet($request, '/api/v1/exams/'.$id);
            $examRow = $examBody['data'] ?? $examBody['exam'] ?? $examBody;
        } catch (RuntimeException $e) {
            return redirect()->route('admin.exams.index')->with('error', $e->getMessage());
        }

        return view('admin.exams.registrations.bulk', [
            'exam' => web_object(is_array($examRow) ? $examRow : ['id' => $id]),
        ]);
    }

    public function bulkStore(Request $request, int $id): RedirectResponse
    {
        try {
            $this->bffPost($request, '/api/v1/exams/'.$id.'/registrations/from-students', $request->except(['_token']));
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.exams.registrations.index', $id)->with('success', 'Bulk registration completed.');
    }

    public function assignSlot(Request $request, int $id, int $registration): RedirectResponse
    {
        try {
            $this->bffPost($request, '/api/v1/exams/'.$id.'/registrations/'.$registration.'/slot', $request->except(['_token']));
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Slot assigned.');
    }

    public function bulkAssignSlot(Request $request, int $id): RedirectResponse
    {
        try {
            $this->bffPost($request, '/api/v1/exams/'.$id.'/registrations/bulk-slot', $request->except(['_token']));
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Slots assigned.');
    }

    public function export(Request $request, int $id): \Symfony\Component\HttpFoundation\StreamedResponse|RedirectResponse
    {
        try {
            $body = $this->bffGet($request, '/api/v1/exams/'.$id.'/registrations', array_filter([
                'payment_status' => $request->query('payment_status'),
                'slot_id' => $request->query('slot_id'),
                'q' => $request->query('q'),
                'per_page' => 5000,
                'page' => 1,
            ], fn ($v) => $v !== null && $v !== ''));
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        $rows = $body['registrations'] ?? $body['data'] ?? [];
        if (! is_array($rows)) {
            $rows = [];
        }

        $filename = 'olympiad-registrations-'.$id.'-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($rows) {
            $file = fopen('php://output', 'w');
            fputcsv($file, [
                'Registration No',
                'Name',
                'Email',
                'Phone',
                'Payment Status',
                'Slot',
                'Created At',
            ]);
            foreach ($rows as $row) {
                if (! is_array($row)) {
                    continue;
                }
                $slot = $row['slot'] ?? null;
                $slotLabel = is_array($slot)
                    ? (string) ($slot['label'] ?? $slot['name'] ?? $slot['id'] ?? '')
                    : (string) ($row['exam_slot_id'] ?? '');
                fputcsv($file, [
                    $row['registration_no'] ?? '',
                    $row['name'] ?? '',
                    $row['email'] ?? '',
                    $row['phone'] ?? '',
                    $row['payment_status'] ?? '',
                    $slotLabel,
                    $row['created_at'] ?? '',
                ]);
            }
            fclose($file);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function updateSettings(Request $request, int $id): RedirectResponse
    {
        try {
            $this->bffPut($request, '/api/v1/exams/'.$id.'/registration-settings', $request->except(['_token', '_method']));
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Registration settings saved.');
    }

    public function refund(Request $request, int $id, int $registration): RedirectResponse
    {
        try {
            $this->bffPost($request, '/api/v1/exams/'.$id.'/registrations/'.$registration.'/refund', $request->except(['_token']));
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Registration marked refunded.');
    }

    public function slotsIndex(Request $request, int $id): View|RedirectResponse
    {
        try {
            $examBody = $this->bffGet($request, '/api/v1/exams/'.$id);
            $examRow = $examBody['data'] ?? $examBody['exam'] ?? $examBody;
            $body = $this->bffGet($request, '/api/v1/exams/'.$id.'/registration-slots');
            $slots = web_collect(is_array($body['data'] ?? null) ? $body['data'] : (is_array($body['slots'] ?? null) ? $body['slots'] : []));
        } catch (RuntimeException $e) {
            $this->flashBffError($request, $e);
            $examRow = ['id' => $id];
            $slots = collect();
        }

        return view('admin.exams.slots.index', [
            'exam' => web_object(is_array($examRow) ? $examRow : ['id' => $id]),
            'slots' => $slots,
        ]);
    }

    public function slotsStore(Request $request, int $id): RedirectResponse
    {
        try {
            $this->bffPost($request, '/api/v1/exams/'.$id.'/registration-slots', $request->except(['_token']));
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Slot created.');
    }

    public function slotsUpdate(Request $request, int $id, int $slot): RedirectResponse
    {
        try {
            $this->bffPut($request, '/api/v1/exams/'.$id.'/registration-slots/'.$slot, $request->except(['_token', '_method']));
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Slot updated.');
    }

    public function slotsDestroy(Request $request, int $id, int $slot): RedirectResponse
    {
        try {
            $this->bffDelete($request, '/api/v1/exams/'.$id.'/registration-slots/'.$slot);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Slot deleted.');
    }
}
