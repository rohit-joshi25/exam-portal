<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\StudentServiceException;
use App\Http\Controllers\Controller;
use App\Models\Elearning;
use App\Models\User;
use App\Services\Student\StudentServiceClient;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class ElearningController extends Controller
{
    public function __construct(
        private readonly StudentServiceClient $students,
    ) {}

    public function index(Request $request)
    {
        if ($this->students->isEnabled()) {
            try {
                $result = $this->students->adminListElearning(
                    $request->session()->get('admin_auth_token'),
                    $request->session()->get('admin_refresh_token'),
                    array_filter([
                        'class' => $request->query('class'),
                        'page' => $request->query('page'),
                        'per_page' => 10,
                    ], fn ($value) => $value !== null && $value !== ''),
                );

                $this->syncAdminRefreshedTokens($request, $result);

                if (($result['status'] ?? 500) === 200 && ($result['body']['success'] ?? false)) {
                    $classes = collect($result['body']['classes'] ?? []);
                    $contents = $this->hydrateElearningPaginator($request, $result['body']);

                    return view('admin.elearning.index', compact('classes', 'contents'));
                }

                Log::warning('Admin elearning list micro call failed, falling back to DB', [
                    'status' => $result['status'] ?? null,
                ]);
            } catch (StudentServiceException $e) {
                Log::warning('Student service unavailable for elearning list, falling back to DB', [
                    'message' => $e->getMessage(),
                ]);
            }
        }

        // Get all classes that have elearning content for this school
        $schoolId = (int) auth('admin')->user()->school_id;

        $classes = Elearning::query()
            ->where('school_id', $schoolId)
            ->whereNotNull('class_id')
            ->where('class_id', '!=', '')
            ->distinct()
            ->orderBy('class_id')
            ->pluck('class_id');

        // If class selected
        $contents = Elearning::query()
            ->where('school_id', $schoolId)
            ->when($request->class, function ($query) use ($request) {
                $query->where('class_id', $request->class);
            })
            ->latest()
            ->paginate(10);

        return view('admin.elearning.index', compact('classes', 'contents'));
    }

    public function create(Request $request)
    {
        $classes = User::select('grade')
            ->whereNotNull('grade')
            ->where('grade', '!=', '')
            ->distinct()
            ->get();

        $selectedClass = $request->query('class');
        $cancelUrl = $selectedClass
            ? route('admin.elearning.index', ['class' => $selectedClass])
            : route('admin.elearning.index');

        return view('admin.elearning.create', compact('classes', 'selectedClass', 'cancelUrl'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'class_id' => 'required',
            'topic' => 'required',
            'sub_topic' => 'nullable',
            'content' => 'nullable',
            'video_link' => 'nullable',
            'video_file' => 'nullable|mimes:mp4,mov,avi|max:20480',
            'pdf_file' => 'nullable|mimes:pdf|max:10240'
        ]);

        if ($this->students->isEnabled()) {
            try {
                $result = $this->students->adminCreateElearning(
                    $request->session()->get('admin_auth_token'),
                    $request->session()->get('admin_refresh_token'),
                    array_filter([
                        'class_id' => $request->class_id,
                        'topic' => $request->topic,
                        'sub_topic' => $request->sub_topic,
                        'content' => $request->content,
                        'video_link' => $request->video_link,
                    ], fn ($value) => $value !== null && $value !== ''),
                    $request->file('pdf_file'),
                    $request->file('video_file'),
                );

                $this->syncAdminRefreshedTokens($request, $result);

                if (($result['status'] ?? 500) === 422) {
                    $this->throwValidationFromMicroResult($result);
                }

                if (($result['status'] ?? 500) === 201 && ($result['body']['success'] ?? false)) {
                    return redirect()->route('admin.elearning.index', ['class' => $request->class_id])
                        ->with('success', 'Content uploaded successfully');
                }

                Log::warning('Admin elearning create micro call failed, falling back to DB', [
                    'status' => $result['status'] ?? null,
                ]);
            } catch (StudentServiceException $e) {
                Log::warning('Student service unavailable for elearning create, falling back to DB', [
                    'message' => $e->getMessage(),
                ]);
            }
        }

        $schoolId = (int) auth('admin')->user()->school_id;

        $videoPath = null;
        if ($request->hasFile('video_file')) {
            $videoPath = store_admin_upload($request->file('video_file'), $schoolId, 'elearning/videos');
        }

        $pdfPath = null;
        if ($request->hasFile('pdf_file')) {
            $pdfPath = store_admin_upload($request->file('pdf_file'), $schoolId, 'elearning/pdfs');
        }

        Elearning::create([
            'school_id' => auth('admin')->user()->school_id,
            'class_id' => $request->class_id,
            'topic' => $request->topic,
            'sub_topic' => $request->sub_topic,
            'content' => $request->content,
            'video_link' => $request->video_link,
            'video_file' => $videoPath,
            'pdf_file' => $pdfPath
        ]);

        return redirect()->route('admin.elearning.index', ['class' => $request->class_id])
            ->with('success', 'Content uploaded successfully');
    }

    public function edit($id)
    {
        $content = Elearning::findOrFail($id);
        return view('admin.elearning.edit', compact('content'));
    }

    public function update(Request $request, $id)
    {
        if ($this->students->isEnabled() && ! $request->hasFile('video_file') && ! $request->hasFile('pdf_file')) {
            try {
                $data = $request->except(['video_file', 'pdf_file', '_token', '_method']);

                $result = $this->students->adminUpdateElearning(
                    $request->session()->get('admin_auth_token'),
                    $request->session()->get('admin_refresh_token'),
                    (int) $id,
                    $data,
                );

                $this->syncAdminRefreshedTokens($request, $result);

                if (($result['status'] ?? 500) === 422) {
                    $this->throwValidationFromMicroResult($result);
                }

                if (($result['status'] ?? 500) === 200 && ($result['body']['success'] ?? false)) {
                    return redirect()->route('admin.elearning.index', ['class' => $data['class_id'] ?? $request->input('class_id')])
                        ->with('success', 'Content updated successfully');
                }

                if (($result['status'] ?? 500) === 404) {
                    abort(404);
                }

                Log::warning('Admin elearning update micro call failed, falling back to DB', [
                    'status' => $result['status'] ?? null,
                ]);
            } catch (StudentServiceException $e) {
                Log::warning('Student service unavailable for elearning update, falling back to DB', [
                    'message' => $e->getMessage(),
                ]);
            }
        }

        $content = Elearning::findOrFail($id);

        $data = $request->except(['video_file', 'pdf_file']);

        $schoolId = (int) auth('admin')->user()->school_id;

        if ($request->hasFile('video_file')) {
            $data['video_file'] = store_admin_upload($request->file('video_file'), $schoolId, 'elearning/videos');
        }

        if ($request->hasFile('pdf_file')) {
            $data['pdf_file'] = store_admin_upload($request->file('pdf_file'), $schoolId, 'elearning/pdfs');
        }

        $content->update($data);

        return redirect()->route('admin.elearning.index', ['class' => $data['class_id'] ?? $content->class_id ?? null])
            ->with('success', 'Content updated successfully');
    }

    public function destroy(Request $request, $id)
    {
        if ($this->students->isEnabled()) {
            try {
                $result = $this->students->adminDeleteElearning(
                    $request->session()->get('admin_auth_token'),
                    $request->session()->get('admin_refresh_token'),
                    (int) $id,
                );

                $this->syncAdminRefreshedTokens($request, $result);

                if (($result['status'] ?? 500) === 200 && ($result['body']['success'] ?? false)) {
                    return back()->with('success', 'Content deleted');
                }

                if (($result['status'] ?? 500) === 404) {
                    abort(404);
                }

                Log::warning('Admin elearning delete micro call failed, falling back to DB', [
                    'status' => $result['status'] ?? null,
                ]);
            } catch (StudentServiceException $e) {
                Log::warning('Student service unavailable for elearning delete, falling back to DB', [
                    'message' => $e->getMessage(),
                ]);
            }
        }

        Elearning::findOrFail($id)->delete();

        return back()->with('success', 'Content deleted');
    }

    /**
     * @param  array<string, mixed>  $body
     */
    private function hydrateElearningPaginator(Request $request, array $body): LengthAwarePaginator
    {
        $rows = $body['contents'] ?? [];
        $meta = $body['meta'] ?? [];

        $items = collect($rows)->map(function (array $row): Elearning {
            $model = new Elearning;
            $model->forceFill($row);
            $model->exists = true;

            return $model;
        });

        return new LengthAwarePaginator(
            $items,
            (int) ($meta['total'] ?? $items->count()),
            (int) ($meta['per_page'] ?? 10),
            (int) ($meta['current_page'] ?? 1),
            [
                'path' => $request->url(),
                'query' => $request->query(),
            ],
        );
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
            'topic' => $result['body']['message'] ?? 'Validation failed.',
        ]);
    }

    /**
     * @param array{refreshed_token?:string,refreshed_refresh_token?:string} $result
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
}
