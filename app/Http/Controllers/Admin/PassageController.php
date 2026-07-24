<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\QuestionBankServiceException;
use App\Http\Controllers\Concerns\InteractsWithQuestionBankService;
use App\Http\Controllers\Controller;
use App\Models\Passage;
use App\Services\QuestionBank\QuestionBankServiceClient;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Log;

class PassageController extends Controller
{
    use InteractsWithQuestionBankService;

    public function __construct(
        private readonly QuestionBankServiceClient $questionBank,
    ) {}

    public function index(Request $request)
    {
        $admin = auth('admin')->user();
        $passages = null;

        if ($this->questionBank->isEnabled()) {
            $token = (string) $request->session()->get('admin_auth_token', '');
            $refresh = (string) $request->session()->get('admin_refresh_token', '');
            if ($token !== '') {
                try {
                    $result = $this->questionBank->listPassages($token, $refresh, [
                        'page' => $request->query('page'),
                        'per_page' => 20,
                    ]);
                    $this->syncQuestionBankTokens($request, $result);

                    if (($result['status'] ?? 0) === 200 && ($result['body']['success'] ?? false)) {
                        $meta = $result['body']['meta'] ?? [];
                        $items = collect($result['body']['data'] ?? [])->map(
                            fn (array $row) => (new Passage)->newFromBuilder($row)
                        );
                        $passages = new LengthAwarePaginator(
                            $items,
                            (int) ($meta['total'] ?? $items->count()),
                            (int) ($meta['per_page'] ?? 20),
                            (int) ($meta['current_page'] ?? 1),
                            ['path' => $request->url(), 'query' => $request->query()],
                        );
                    }
                } catch (QuestionBankServiceException $e) {
                    Log::warning('Question bank unavailable for passages index', ['message' => $e->getMessage()]);
                }
            }
        }

        if ($passages === null) {
            $passages = Passage::where('school_id', $admin->school_id)
                ->latest()
                ->paginate(20);
        }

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

        $admin = auth('admin')->user();
        $payload = [
            'school_id' => $admin->school_id,
            'class' => $validated['class'],
            'subject' => $validated['subject'],
            'title' => $validated['title'] ?? null,
            'content' => $validated['content'],
        ];

        $redirect = $this->tryQuestionBankMutation(
            $request,
            fn (string $token, string $refresh) => $this->questionBank->createPassage($token, $refresh, $payload),
            [201, 200],
            'admin.passages.index',
            'Passage created successfully',
        );
        if ($redirect !== null) {
            return $redirect;
        }

        Passage::create($payload);

        return redirect()
            ->route('admin.passages.index')
            ->with('success', 'Passage created successfully');
    }
}
