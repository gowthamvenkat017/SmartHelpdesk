@extends('layouts.app')

@section('content')
<div class="card">
    <div class="card-header">
        <h2 class="card-title">🎫 Manage Tickets</h2>
        @if(auth()->user()->isAdmin())
            <span class="badge" style="background-color: var(--border-color); color: var(--text-main);">
                Admin view (All Tickets)
            </span>
        @else
            <span class="badge" style="background-color: var(--border-color); color: var(--text-main);">
                Agent view (My Assigned Tickets)
            </span>
        @endif
    </div>

    <div class="table-container">
        @if($tickets->isEmpty())
            <div style="text-align: center; padding: 2rem; color: var(--text-muted);">
                No tickets found.
            </div>
        @else
            <table class="custom-table">
                <thead>
                    <tr>
                        <th>Ticket #</th>
                        <th>Subject</th>
                        <th>Customer</th>
                        <th>Priority</th>
                        <th>Status</th>
                        <th>SLA Due</th>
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
                            <td>{{ $ticket->customer->name }}</td>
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
                            <td>
                                @if($ticket->status === 'resolved' || $ticket->status === 'closed')
                                    <span class="sla-badge sla-fulfilled">✅ Fulfilled</span>
                                @elseif($ticket->sla_status === 'breached')
                                    <span class="sla-badge sla-breached">⚠️ Breached</span>
                                @elseif(!$ticket->sla_due_at)
                                    <span class="sla-badge" style="color: var(--text-muted);">No SLA</span>
                                @else
                                    @php
                                        $diff = now()->diffInMinutes($ticket->sla_due_at, false);
                                        $isOverdue = $diff < 0;
                                    @endphp
                                    @if($isOverdue)
                                        <span class="sla-badge sla-breached">⚠️ Overdue</span>
                                    @else
                                        <span class="sla-badge sla-active">
                                            ⏱️ {{ $ticket->sla_due_at->diffForHumans() }}
                                        </span>
                                    @endif
                                @endif
                            </td>
                            <td>
                                @if(auth()->user()->isAdmin())
                                    <form action="{{ route('tickets.assign', $ticket->id) }}" method="POST" style="margin: 0; display: flex; align-items: center; gap: 0.25rem;">
                                        @csrf
                                        <select name="assigned_agent_id" onchange="this.form.submit()" class="form-control" style="padding: 0.25rem 0.5rem; font-size: 0.8rem; min-width: 140px;">
                                            <option value="">-- Unassigned --</option>
                                            @foreach($agents as $agent)
                                                <option value="{{ $agent->id }}" {{ $ticket->assigned_agent_id === $agent->id ? 'selected' : '' }}>
                                                    {{ $agent->name }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </form>
                                @else
                                    {{ $ticket->agent->name ?? 'Unassigned' }}
                                @endif
                            </td>
                            <td>
                                <a href="{{ route('tickets.show', $ticket->id) }}" class="btn btn-secondary btn-sm">
                                    View & Reply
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
