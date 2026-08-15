@extends('layouts.superadmin')

@section('title', $ticket['public_id'] ?? 'Support')

@section('content')
    @include('partials.support-ticket-detail', [
        'ticket' => $ticket,
        'backUrl' => route('superadmin.support.index'),
        'replyUrl' => route('superadmin.support.reply', $ticket['id']),
        'closeUrl' => null,
        'reopenUrl' => null,
        'assignUrl' => (($role ?? '') !== 'sub_superadmin')
            ? route('superadmin.support.assign', $ticket['id'])
            : null,
        'assignees' => $assignees ?? [],
        'showAssigneeRole' => true,
        'assignLabel' => 'Assign to platform staff',
        'assignHint' => 'Only platform sub-admins / staff. Not anyone from a school.',
        'assignEmpty' => 'No active platform sub-admin or staff yet.',
        'statusUrl' => route('superadmin.support.status', $ticket['id']),
    ])
@endsection
