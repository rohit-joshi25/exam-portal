<?php

namespace App\Http\Controllers\Admin;

use App\Exports\OlympiadRegistrantsExport;
use App\Http\Controllers\Controller;
use App\Models\Exam;
use App\Models\ExamRegistration;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Facades\Excel;

class OlympiadRegistrantsController extends Controller
{
    public function index(Request $request)
    {
        $admin = auth('admin')->user();
        $schoolId = (int) $admin->school_id;

        $olympiads = $this->olympiadsForSchool($schoolId);
        $examIds = $olympiads->pluck('id')->all();

        $view = $request->query('view', 'registrations');
        if ($view === 'people') {
            return $this->peopleView($request, $olympiads, $examIds, $schoolId);
        }

        $query = $this->baseQuery($schoolId, $examIds);
        $this->applyFilters($query, $request, $examIds);

        $registrations = $query
            ->with(['exam:id,title,class,subject', 'slot:id,name,exam_id'])
            ->latest('exam_registrations.id')
            ->paginate(25)
            ->withQueryString();

        $stats = $this->stats($schoolId, $examIds, $request);
        $schoolNames = $this->distinctSchoolNames($examIds);

        return view('admin.olympiad-registrants.index', [
            'view' => 'registrations',
            'olympiads' => $olympiads,
            'registrations' => $registrations,
            'people' => null,
            'stats' => $stats,
            'schoolNames' => $schoolNames,
            'schoolName' => $admin->school?->name,
        ]);
    }

    public function export(Request $request)
    {
        $admin = auth('admin')->user();
        $schoolId = (int) $admin->school_id;
        $olympiads = $this->olympiadsForSchool($schoolId);
        $examIds = $olympiads->pluck('id')->all();

        $query = $this->baseQuery($schoolId, $examIds);
        $this->applyFilters($query, $request, $examIds);

        $rows = $query
            ->with(['exam:id,title', 'slot:id,name'])
            ->latest('exam_registrations.id')
            ->limit(10000)
            ->get();

        $filename = 'olympiad-registrants-'.now()->format('Ymd-His').'.xlsx';

        return Excel::download(new OlympiadRegistrantsExport($rows), $filename);
    }

    private function peopleView(Request $request, Collection $olympiads, array $examIds, int $schoolId)
    {
        $admin = auth('admin')->user();
        $query = $this->baseQuery($schoolId, $examIds);
        $this->applyFilters($query, $request, $examIds);

        // Pull a bounded set then group in PHP (email/phone/user_id).
        $rows = $query
            ->with(['exam:id,title', 'user:id,school_id,role'])
            ->orderBy('exam_registrations.id')
            ->limit(5000)
            ->get();

        $groups = [];
        foreach ($rows as $reg) {
            $key = $this->personKey($reg);
            if (! isset($groups[$key])) {
                $groups[$key] = [
                    'key' => $key,
                    'name' => $reg->name,
                    'email' => $reg->email,
                    'phone' => $reg->phone,
                    'grade' => $reg->grade,
                    'school_name' => $reg->school_name,
                    'institution_name' => $reg->school_name,
                    'user_id' => $reg->user_id,
                    'is_our_school' => $this->isOurSchoolStudent($reg, $schoolId),
                    'is_our_institution' => $this->isOurSchoolStudent($reg, $schoolId),
                    'olympiads' => [],
                    'registration_count' => 0,
                    'paid_count' => 0,
                ];
            }
            $title = $reg->exam?->title ?? ('Exam #'.$reg->exam_id);
            if (! in_array($title, $groups[$key]['olympiads'], true)) {
                $groups[$key]['olympiads'][] = $title;
            }
            $groups[$key]['registration_count']++;
            if ($reg->isPaid()) {
                $groups[$key]['paid_count']++;
            }
            if (! $groups[$key]['name'] && $reg->name) {
                $groups[$key]['name'] = $reg->name;
            }
            if (! $groups[$key]['school_name'] && $reg->school_name) {
                $groups[$key]['school_name'] = $reg->school_name;
                $groups[$key]['institution_name'] = $reg->school_name;
            }
        }

        $people = collect($groups)
            ->sortByDesc(fn ($g) => $g['registration_count'])
            ->values();

        $page = max(1, (int) $request->query('page', 1));
        $perPage = 25;
        $slice = $people->slice(($page - 1) * $perPage, $perPage)->values();
        $paginator = new \Illuminate\Pagination\LengthAwarePaginator(
            $slice,
            $people->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()],
        );

        $stats = $this->stats($schoolId, $examIds, $request);
        $stats['unique_people'] = $people->count();

        return view('admin.olympiad-registrants.index', [
            'view' => 'people',
            'olympiads' => $olympiads,
            'registrations' => null,
            'people' => $paginator,
            'stats' => $stats,
            'schoolNames' => $this->distinctSchoolNames($examIds),
            'schoolName' => $admin->school?->name,
        ]);
    }

    /**
     * @return Collection<int, Exam>
     */
    private function olympiadsForSchool(int $schoolId): Collection
    {
        return Exam::query()
            ->where('school_id', $schoolId)
            ->where(function (Builder $q) {
                $q->where('exam_mode', 'olympiad')
                    ->orWhere('registration_enabled', true);
            })
            ->orderByDesc('id')
            ->get(['id', 'title', 'class', 'subject', 'status', 'exam_mode']);
    }

    /**
     * @param  list<int>  $examIds
     */
    private function baseQuery(int $schoolId, array $examIds): Builder
    {
        return ExamRegistration::query()
            ->whereIn('exam_id', $examIds === [] ? [0] : $examIds)
            ->whereHas('exam', fn (Builder $q) => $q->where('school_id', $schoolId));
    }

    /**
     * @param  list<int>  $examIds
     */
    private function applyFilters(Builder $query, Request $request, array $examIds): void
    {
        $selectedExamIds = collect($request->input('exam_ids', []))
            ->map(fn ($id) => (int) $id)
            ->filter(fn ($id) => in_array($id, $examIds, true))
            ->values()
            ->all();

        if ($selectedExamIds !== []) {
            $query->whereIn('exam_id', $selectedExamIds);
        } elseif ($request->filled('exam_id')) {
            $examId = (int) $request->input('exam_id');
            if (in_array($examId, $examIds, true)) {
                $query->where('exam_id', $examId);
            }
        }

        if ($request->filled('payment_status')) {
            if ($request->payment_status === 'filled') {
                $query->whereIn('payment_status', [
                    ExamRegistration::PAYMENT_PAID,
                    ExamRegistration::PAYMENT_ADMIN_PAID,
                ]);
            } else {
                $query->where('payment_status', $request->payment_status);
            }
        }

        if ($request->filled('institution_name') || $request->filled('school_name')) {
            $query->where('school_name', $request->input('institution_name', $request->input('school_name')));
        }

        if ($request->filled('grade')) {
            $query->where('grade', $request->grade);
        }

        if ($request->filled('origin')) {
            $schoolId = (int) auth('admin')->user()->school_id;
            $ourName = auth('admin')->user()->school?->name;

            if ($request->origin === 'our_institution') {
                $query->where(function (Builder $q) use ($schoolId, $ourName) {
                    $q->whereHas('user', fn (Builder $u) => $u
                        ->where('school_id', $schoolId)
                        ->where('role', 'student'));
                    if ($ourName) {
                        $q->orWhere('school_name', $ourName);
                    }
                });
            } elseif ($request->origin === 'external') {
                $query->where(function (Builder $q) use ($schoolId, $ourName) {
                    $q->where(function (Builder $inner) use ($schoolId) {
                        $inner->whereNull('user_id')
                            ->orWhereDoesntHave('user', fn (Builder $u) => $u
                                ->where('school_id', $schoolId)
                                ->where('role', 'student'));
                    });
                    if ($ourName) {
                        $q->where(function (Builder $inner) use ($ourName) {
                            $inner->whereNull('school_name')
                                ->orWhere('school_name', '!=', $ourName);
                        });
                    }
                });
            }
        }

        if ($request->filled('q')) {
            $q = trim((string) $request->q);
            $query->where(function (Builder $builder) use ($q) {
                $builder->where('name', 'like', "%{$q}%")
                    ->orWhere('email', 'like', "%{$q}%")
                    ->orWhere('phone', 'like', "%{$q}%")
                    ->orWhere('registration_no', 'like', "%{$q}%")
                    ->orWhere('school_name', 'like', "%{$q}%");
            });
        }
    }

    /**
     * @param  list<int>  $examIds
     * @return array{total:int,paid:int,pending:int,olympiads:int,unique_people?:int}
     */
    private function stats(int $schoolId, array $examIds, Request $request): array
    {
        $base = $this->baseQuery($schoolId, $examIds);
        $this->applyFilters($base, $request, $examIds);

        $total = (clone $base)->count();
        $paid = (clone $base)->whereIn('payment_status', [
            ExamRegistration::PAYMENT_PAID,
            ExamRegistration::PAYMENT_ADMIN_PAID,
        ])->count();
        $pending = (clone $base)->where('payment_status', ExamRegistration::PAYMENT_PENDING)->count();

        return [
            'total' => $total,
            'paid' => $paid,
            'pending' => $pending,
            'olympiads' => count($examIds),
        ];
    }

    /**
     * @param  list<int>  $examIds
     * @return Collection<int, string>
     */
    private function distinctSchoolNames(array $examIds): Collection
    {
        if ($examIds === []) {
            return collect();
        }

        return ExamRegistration::query()
            ->whereIn('exam_id', $examIds)
            ->whereNotNull('school_name')
            ->where('school_name', '!=', '')
            ->distinct()
            ->orderBy('school_name')
            ->pluck('school_name');
    }

    private function personKey(ExamRegistration $reg): string
    {
        if ($reg->user_id) {
            return 'u:'.$reg->user_id;
        }
        $email = strtolower(trim((string) $reg->email));
        if ($email !== '') {
            return 'e:'.$email;
        }
        $phone = preg_replace('/\D+/', '', (string) $reg->phone) ?: '';
        if ($phone !== '') {
            return 'p:'.$phone;
        }

        return 'r:'.$reg->id;
    }

    private function isOurSchoolStudent(ExamRegistration $reg, int $schoolId): bool
    {
        if ($reg->user && (int) $reg->user->school_id === $schoolId && $reg->user->role === 'student') {
            return true;
        }
        $ourName = auth('admin')->user()->school?->name;

        return $ourName && $reg->school_name && strcasecmp((string) $reg->school_name, $ourName) === 0;
    }
}
