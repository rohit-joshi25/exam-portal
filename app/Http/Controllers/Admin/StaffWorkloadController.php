<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\Exam;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StaffWorkloadController extends Controller
{
    public function index(Request $request)
    {
        $admin = auth('admin')->user();
        abort_unless($admin->role === Admin::ROLE_SCHOOL_ADMIN, 403);

        $schoolId = (int) $admin->school_id;

        $staff = Admin::query()
            ->where('school_id', $schoolId)
            ->whereIn('role', [Admin::ROLE_STAFF, Admin::ROLE_SUB_ADMIN, Admin::ROLE_INVIGILATOR])
            ->when($request->filled('search'), function ($q) use ($request) {
                $search = $request->string('search')->toString();
                $q->where(function ($inner) use ($search) {
                    $inner->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->orderBy('name')
            ->get();

        $ticketStats = $this->ticketStatsByAssignee($schoolId, $staff->pluck('id')->all());
        $examStats = $this->examStatsByAssignee($schoolId, $staff->pluck('id')->all());

        $rows = $staff->map(function (Admin $member) use ($ticketStats, $examStats) {
            $tickets = $ticketStats[(int) $member->id] ?? $this->emptyTicketStats();
            $exams = $examStats[(int) $member->id] ?? ['monitored_count' => 0, 'pool_count' => 0, 'exams' => []];

            return [
                'member' => $member,
                'tasks' => [
                    'tickets' => ($tickets['total'] ?? 0) > 0,
                    'monitoring' => ($exams['monitored_count'] ?? 0) > 0 || ($exams['pool_count'] ?? 0) > 0,
                ],
                'tickets' => $tickets,
                'exams' => $exams,
            ];
        });

        return view('admin.staff.workload', compact('rows'));
    }

    public function show(Request $request, int $staffId)
    {
        $admin = auth('admin')->user();
        abort_unless($admin->role === Admin::ROLE_SCHOOL_ADMIN, 403);

        $schoolId = (int) $admin->school_id;
        $member = Admin::query()
            ->where('school_id', $schoolId)
            ->whereIn('role', [Admin::ROLE_STAFF, Admin::ROLE_SUB_ADMIN, Admin::ROLE_INVIGILATOR])
            ->findOrFail($staffId);

        $tickets = $this->ticketStatsByAssignee($schoolId, [$member->id])[(int) $member->id]
            ?? $this->emptyTicketStats();
        $exams = $this->examStatsByAssignee($schoolId, [$member->id])[(int) $member->id]
            ?? ['monitored_count' => 0, 'pool_count' => 0, 'exams' => []];

        $recentTickets = DB::table('support_tickets')
            ->where('school_id', $schoolId)
            ->where('queue', 'school')
            ->where('assignee_actor', 'admin')
            ->where('assignee_id', $member->id)
            ->orderByDesc('updated_at')
            ->limit(20)
            ->get(['id', 'public_id', 'subject', 'status', 'priority', 'updated_at', 'created_at']);

        return view('admin.staff.workload-show', compact('member', 'tickets', 'exams', 'recentTickets'));
    }

    /**
     * @param  list<int>  $adminIds
     * @return array<int, array{open:int,in_progress:int,resolved:int,closed:int,total:int}>
     */
    private function ticketStatsByAssignee(int $schoolId, array $adminIds): array
    {
        if ($adminIds === []) {
            return [];
        }

        $rows = DB::table('support_tickets')
            ->select('assignee_id', 'status', DB::raw('COUNT(*) as c'))
            ->where('school_id', $schoolId)
            ->where('queue', 'school')
            ->where('assignee_actor', 'admin')
            ->whereIn('assignee_id', $adminIds)
            ->groupBy('assignee_id', 'status')
            ->get();

        $out = [];
        foreach ($adminIds as $id) {
            $out[(int) $id] = $this->emptyTicketStats();
        }

        foreach ($rows as $row) {
            $id = (int) $row->assignee_id;
            $count = (int) $row->c;
            $bucket = match ((string) $row->status) {
                'open' => 'open',
                'assigned', 'waiting_on_requester' => 'in_progress',
                'resolved' => 'resolved',
                'closed' => 'closed',
                default => null,
            };
            if ($bucket === null) {
                continue;
            }
            $out[$id][$bucket] += $count;
            $out[$id]['total'] += $count;
        }

        return $out;
    }

    /**
     * @param  list<int>  $adminIds
     * @return array<int, array{monitored_count:int,pool_count:int,exams:list<array{id:int,title:string,class:?string,subject:?string,blocks:int,in_pool:bool}>}>
     */
    private function examStatsByAssignee(int $schoolId, array $adminIds): array
    {
        if ($adminIds === []) {
            return [];
        }

        $out = [];
        foreach ($adminIds as $id) {
            $out[(int) $id] = ['monitored_count' => 0, 'pool_count' => 0, 'exams' => []];
        }

        $blockRows = DB::table('exam_monitor_blocks as b')
            ->join('exams as e', 'e.id', '=', 'b.exam_id')
            ->where('e.school_id', $schoolId)
            ->where('b.assignee_type', Admin::class)
            ->whereIn('b.assignee_id', $adminIds)
            ->groupBy('b.assignee_id', 'e.id', 'e.title', 'e.class', 'e.subject')
            ->select(
                'b.assignee_id',
                'e.id as exam_id',
                'e.title',
                'e.class',
                'e.subject',
                DB::raw('COUNT(b.id) as block_count'),
            )
            ->get();

        /** @var array<int, array<int, array{id:int,title:string,class:?string,subject:?string,blocks:int,in_pool:bool}>> $byStaff */
        $byStaff = [];
        foreach ($blockRows as $row) {
            $staffId = (int) $row->assignee_id;
            $examId = (int) $row->exam_id;
            $byStaff[$staffId][$examId] = [
                'id' => $examId,
                'title' => (string) $row->title,
                'class' => $row->class,
                'subject' => $row->subject,
                'blocks' => (int) $row->block_count,
                'in_pool' => false,
            ];
        }

        $examsWithPool = Exam::query()
            ->where('school_id', $schoolId)
            ->whereNotNull('monitor_pool_admin_ids')
            ->get(['id', 'title', 'class', 'subject', 'monitor_pool_admin_ids']);

        foreach ($examsWithPool as $exam) {
            $pool = collect($exam->monitor_pool_admin_ids ?? [])->map(fn ($id) => (int) $id)->all();
            foreach ($adminIds as $staffId) {
                if (! in_array((int) $staffId, $pool, true)) {
                    continue;
                }
                $sid = (int) $staffId;
                $eid = (int) $exam->id;
                if (! isset($byStaff[$sid][$eid])) {
                    $byStaff[$sid][$eid] = [
                        'id' => $eid,
                        'title' => (string) $exam->title,
                        'class' => $exam->class,
                        'subject' => $exam->subject,
                        'blocks' => 0,
                        'in_pool' => true,
                    ];
                } else {
                    $byStaff[$sid][$eid]['in_pool'] = true;
                }
            }
        }

        foreach ($byStaff as $staffId => $exams) {
            $list = array_values($exams);
            usort($list, fn ($a, $b) => strcasecmp($a['title'], $b['title']));
            $out[$staffId] = [
                'monitored_count' => count(array_filter($list, fn ($e) => ($e['blocks'] ?? 0) > 0)),
                'pool_count' => count(array_filter($list, fn ($e) => ! empty($e['in_pool']))),
                'exams' => $list,
            ];
        }

        return $out;
    }

    /**
     * @return array{open:int,in_progress:int,resolved:int,closed:int,total:int}
     */
    private function emptyTicketStats(): array
    {
        return [
            'open' => 0,
            'in_progress' => 0,
            'resolved' => 0,
            'closed' => 0,
            'total' => 0,
        ];
    }
}
