@extends('layouts.admin')

@section('title', $ticket['public_id'] ?? 'Support')

@section('content')
    @include('partials.support-ticket-detail', [
        'ticket' => $ticket,
        'backUrl' => route('admin.support.index'),
        'replyUrl' => route('admin.support.reply', $ticket['public_id'] ?? $ticket['id']),
        'closeUrl' => null,
        'reopenUrl' => null,
        'assignUrl' => ($role === 'school_admin' && ($ticket['queue'] ?? '') === 'school')
            ? route('admin.support.assign', $ticket['public_id'] ?? $ticket['id'])
            : null,
        'assignees' => $assignees ?? [],
        'showAssigneeRole' => true,
        'assignLabel' => 'Assign to institution staff',
        'assignHint' => 'Only staff and sub-admins in your institution. Not other institutions.',
        'assignEmpty' => 'No staff or sub-admin in this institution yet.',
        'statusUrl' => route('admin.support.status', $ticket['public_id'] ?? $ticket['id']),
    ])
@endsection
