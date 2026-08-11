<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\QuestionBankServiceException;
use App\Http\Controllers\Controller;
use App\Models\Passage;
use App\Services\QuestionBank\QuestionBankServiceClient;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class PassageController extends Controller
{
    public function __construct(
        private readonly QuestionBankServiceClient $questionBank,
    ) {}

    public function index(Request $request)
    {
        if ($this->questionBank->isEnabled()) {
            try {
                [$token, $refresh] = $this->adminTokens($request);
                $result = $this->questionBank->listPassages($token, $refresh, [
                    'page' => $request->query('page'),
                    'per_page' => 20,
                ]);
                $this->syncAdminRefreshedTokens($request, $result);

                if (($result['status'] ?? 500) === 200 && ($result['body']['success'] ?? false)) {
                    $passages = $this->hydratePassagePaginator($request, $result['body']);

                    return view('admin.passages.index', compact('passages'));
                }

                Log::warning('Admin passage list micro call failed, falling back to DB', [
                    'status' => $result['status'] ?? null,
                ]);
            } catch (QuestionBankServiceException $e) {
                Log::warning('Question bank service unavailable for passage list, falling back to DB', [
                    'message' => $e->getMessage(),
                ]);
            }
        }

        $admin = auth('admin')->user();

        $passages = Passage::where('school_id', $admin->school_id)
            ->latest()
            ->paginate(20);

        return view('admin.passages.index', compact('passages'));
    }

    public function create()
    {
        return view('admin.passages.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'class' => 'required',
            'subject' => 'required',
            'title' => 'nullable|string|max:255',
            'content' => 'required',
        ]);

        if ($this->questionBank->isEnabled()) {
            try {
                [$token, $refresh] = $this->adminTokens($request);
                $result = $this->questionBank->createPassage($token, $refresh, $validated);
                $this->syncAdminRefreshedTokens($request, $result);

                if (($result['status'] ?? 500) === 422) {
                    $this->throwValidationFromMicroResult($result);
                }

                if (($result['status'] ?? 500) === 201 && ($result['body']['success'] ?? false)) {
                    return redirect()
                        ->route('admin.passages.index')
                        ->with('success', 'Passage created successfully');
                }

                Log::warning('Admin create passage micro call failed, falling back to DB', [
                    'status' => $result['status'] ?? null,
                ]);
            } catch (QuestionBankServiceException $e) {
                Log::warning('Question bank service unavailable for passage create, falling back to DB', [
                    'message' => $e->getMessage(),
                ]);
            }
        }

        $admin = auth('admin')->user();

        Passage::create([
            'school_id' => $admin->school_id,
            'class' => $validated['class'],
            'subject' => $validated['subject'],
            'title' => $validated['title'] ?? null,
            'content' => $validated['content'],
        ]);

        return redirect()
            ->route('admin.passages.index')
            ->with('success', 'Passage created successfully');
    }

    /**
     * @param  array<string, mixed>  $body
     */
    private function hydratePassagePaginator(Request $request, array $body): LengthAwarePaginator
    {
        $rows = $body['data'] ?? [];
        $meta = $body['meta'] ?? [];

        $items = collect($rows)->map(function (array $row): Passage {
            $passage = new Passage;
            $passage->forceFill($row);
            $passage->exists = isset($row['id']);

            return $passage;
        });

        return new LengthAwarePaginator(
            $items,
            (int) ($meta['total'] ?? $items->count()),
            (int) ($meta['per_page'] ?? 20),
            (int) ($meta['current_page'] ?? 1),
            [
                'path' => $request->url(),
                'query' => $request->query(),
            ]
        );
    }

    /**
     * @return array{0:?string,1:?string}
     */
    private function adminTokens(Request $request): array
    {
        return [
            $request->session()->get('admin_auth_token'),
            $request->session()->get('admin_refresh_token'),
        ];
    }

    /**
     * @param  array{refreshed_token?:string,refreshed_refresh_token?:string}  $result
     */
    private function syncAdminRefreshedTokens(Request $request, array $result): void
    {
        if (! empty($result['refreshed_token'])) {
            $request->session()->put('admin_auth_token', $result['refreshed_token']);
        }
        if (! empty($result['refreshed_refresh_token'])) {
            $request->session()->put('admin_refresh_token', $result['refreshed_refresh_token']);
        }
    }

    /**
     * @param  array{status:int,body:array<string,mixed>}  $result
     */
    private function throwValidationFromMicroResult(array $result): void
    {
        $errors = $result['body']['errors'] ?? [];
        if (is_array($errors) && $errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        throw ValidationException::withMessages([
            'content' => $result['body']['message'] ?? 'Validation failed.',
        ]);
    }
}
