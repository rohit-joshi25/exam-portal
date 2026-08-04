<?php

namespace App\Http\Controllers;

use App\Mail\DemoRequestReceived;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

class DemoRequestController extends Controller
{
    public function create(): View
    {
        return view('marketing.demo-request');
    }

    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'institution' => 'required|string|max:255',
            'phone' => 'nullable|string|max:20',
            'role' => 'nullable|string|max:100',
            'message' => 'nullable|string|max:2000',
        ]);

        try {
            Mail::to(config('mail.from.address'))->send(new DemoRequestReceived($validated));
        } catch (\Throwable $e) {
            Log::error('Demo request email failed to send: '.$e->getMessage());

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Could not process your request at this time. Please try again later.',
                ], 500);
            }

            return back()->withInput()->with('error', 'Could not process your request at this time. Please try again later.');
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Thank you! Your request has been submitted. We will get back to you shortly.',
            ]);
        }

        return redirect()
            ->route('request.demo')
            ->with('success', 'Thank you! Your request has been submitted. We will get back to you shortly.');
    }
}
