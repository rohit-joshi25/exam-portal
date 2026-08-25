<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\SupportServiceException;
use App\Http\Controllers\Controller;
use App\Services\Support\SupportServiceClient;
use Illuminate\Http\Request;

class TicketAssignSettingsController extends Controller
{
    public function __construct(
        private readonly SupportServiceClient $support,
    ) {}

    public function edit(Request $request)
    {
        if ((auth('admin')->user()->role ?? '') !== 'school_admin') {
            abort(403);
        }

        $settings = [
            'mode' => 'off',
            'pool_admin_ids' => [],
            'assignees' => [],
        ];
        $error = null;

        try {
            $result = $this->support->adminAssignSettings(
                $request->session()->get('admin_auth_token'),
                $request->session()->get('admin_refresh_token'),
            );
            $this->sync($request, $result);
            if (($result['status'] ?? 0) === 200) {
                $settings = array_merge($settings, $result['body']['settings'] ?? []);
            } else {
                $error = $result['body']['message'] ?? 'Unable to load assign settings.';
            }
        } catch (SupportServiceException $e) {
            $error = $e->getMessage();
        }

        return view('admin.settings.ticket_assign', compact('settings', 'error'));
    }

    public function update(Request $request)
    {
        if ((auth('admin')->user()->role ?? '') !== 'school_admin') {
            abort(403);
        }

        $validated = $request->validate([
            'mode' => 'required|in:off,least_open',
            'pool_admin_ids' => 'nullable|array',
            'pool_admin_ids.*' => 'integer',
        ]);

        try {
            $result = $this->support->adminUpdateAssignSettings(
                $request->session()->get('admin_auth_token'),
                $request->session()->get('admin_refresh_token'),
                [
                    'mode' => $validated['mode'],
                    'pool_admin_ids' => $validated['pool_admin_ids'] ?? [],
                ],
            );
            $this->sync($request, $result);
            if (($result['status'] ?? 0) === 200) {
                return redirect()->route('admin.settings.ticket_assign')->with('success', 'Ticket assign settings saved.');
            }

            $errors = $result['body']['errors'] ?? null;
            if (is_array($errors) && $errors !== []) {
                return back()->withInput()->withErrors($errors);
            }

            return back()->withInput()->with('error', $result['body']['message'] ?? 'Could not save settings.');
        } catch (SupportServiceException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    /**
     * @param  array{refreshed_token?:string,refreshed_refresh_token?:string}  $result
     */
    private function sync(Request $request, array $result): void
    {
        if (! empty($result['refreshed_token'])) {
            $request->session()->put('admin_auth_token', $result['refreshed_token']);
        }
        if (! empty($result['refreshed_refresh_token'])) {
            $request->session()->put('admin_refresh_token', $result['refreshed_refresh_token']);
        }
    }
}
