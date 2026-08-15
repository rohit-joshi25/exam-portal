@extends('layouts.student')

@section('title', $ticket['public_id'] ?? 'My Tickets')

@section('content')
    @include('partials.support-ticket-detail', [
        'ticket' => $ticket,
        'backUrl' => route('student.support.index'),
        'reopenUrl' => route('student.support.reopen', $ticket['id']),
        'replyUrl' => route('student.support.reply', $ticket['id']),
        'closeUrl' => route('student.support.close', $ticket['id']),
    ])
@endsection
