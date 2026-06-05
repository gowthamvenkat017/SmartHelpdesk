@extends('layouts.app')

@section('content')
<div class="card">
    <div class="card-header" style="display: flex; justify-content: space-between; align-items: center;">
        <h2 class="card-title">🎫 My Support Tickets</h2>
        <a href="{{ route('tickets.create') }}" class="btn btn-primary btn-sm">
            ➕ Create New Ticket
        </a>
    </div>

    <div class="table-container">
        @if($tickets->isEmpty())
            <div style="text-align: center; padding: 3rem; color: var(--text-muted);">
                <p style="margin-bottom: 1rem;">You haven't created any support tickets yet.</p>
                <a href="{{ route('tickets.create') }}" class="btn btn-primary">
                    Create Your First Ticket
                </a>
            </div>
        @else
            <table class="custom-table">
                <thead>
                    <tr>
                        <th>Ticket #</th>
                        <th>Subject</th>
                        <th>Priority</th>
                        <th>Status</th>
                        <th>Created At</th>
                        <th>Assigned Agent</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($tickets as $ticket)
                        <tr>
                            <td><strong>#{{ $ticket->ticket_number }}</strong></td>
                            <td>
                                <a href="{{ route('tickets.show', $ticket->id) }}" style="font-weight: 600;">
                                    {{ $ticket->subject }}
                                </a>
                            </td>
                            <td>
                                <span class="priority-badge priority-{{ $ticket->priority }}">
                                    {{ $ticket->priority }}
                                </span>
                            </td>
                            <td>
                                <span class="badge badge-{{ str_replace('_', '-', $ticket->status) }}">
                                    {{ ucwords(str_replace('_', ' ', $ticket->status)) }}
                                </span>
                            </td>
                            <td>{{ $ticket->created_at->format('M d, Y h:i A') }}</td>
                            <td>
                                {{ $ticket->agent->name ?? 'Waiting for Assignment' }}
                            </td>
                            <td>
                                <a href="{{ route('tickets.show', $ticket->id) }}" class="btn btn-secondary btn-sm">
                                    View Discussion
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
</div>
@endsection
