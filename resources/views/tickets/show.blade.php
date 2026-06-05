@extends('layouts.app')

@section('content')
<div style="display: grid; grid-template-columns: 2fr 1fr; gap: 1.5rem; align-items: start;">
    <!-- Left Column: Details & Discussion -->
    <div>
        <!-- Ticket Description Card -->
        <div class="card">
            <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 1rem;">
                <div>
                    <span style="font-size: 0.85rem; color: var(--text-muted);">Ticket #{{ $ticket->ticket_number }}</span>
                    <h2 class="card-title" style="font-size: 1.5rem; margin-top: 0.25rem;">{{ $ticket->subject }}</h2>
                </div>
                <div>
                    <span class="priority-badge priority-{{ $ticket->priority }}">{{ $ticket->priority }}</span>
                    <span class="badge badge-{{ str_replace('_', '-', $ticket->status) }}" style="margin-left: 0.5rem;">
                        {{ ucwords(str_replace('_', ' ', $ticket->status)) }}
                    </span>
                </div>
            </div>

            <p style="font-size: 0.85rem; color: var(--text-muted); margin-bottom: 1.5rem;">
                Opened by <strong>{{ $ticket->customer->name }}</strong> ({{ $ticket->customer->email }}) • {{ $ticket->created_at->format('M d, Y h:i A') }}
            </p>

            <div style="background-color: var(--bg-secondary); border: 1px solid var(--border-color); padding: 1.25rem; border-radius: 0.5rem; font-size: 0.95rem; white-space: pre-wrap; margin-bottom: 1.5rem;">{{ $ticket->description }}</div>

            <!-- Description Attachments -->
            @if($ticket->attachments->where('ticket_reply_id', null)->isNotEmpty())
                <div style="margin-top: 1rem;">
                    <h5 style="font-size: 0.85rem; color: var(--text-muted); margin-bottom: 0.5rem;">📎 Initial Attachments</h5>
                    <div class="attachments-list">
                        @foreach($ticket->attachments->where('ticket_reply_id', null) as $att)
                            <span class="attachment-badge">
                                📄 <a href="{{ asset($att->file_path) }}" target="_blank">{{ $att->file_name }}</a>
                            </span>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        <!-- Replies Timeline -->
        <div class="card">
            <h3 class="card-title" style="margin-bottom: 1rem;">💬 Conversation</h3>
            
            <div class="discussion-container">
                @if($replies->isEmpty())
                    <div style="text-align: center; color: var(--text-muted); padding: 1.5rem 0; font-size: 0.9rem;">
                        No replies yet.
                    </div>
                @else
                    @foreach($replies as $reply)
                        @php
                            $bubbleType = 'customer-note';
                            if (!$reply->user->isCustomer()) {
                                $bubbleType = $reply->is_internal ? 'internal-note' : 'agent-note';
                            }
                        @endphp
                        
                        <div class="discussion-bubble {{ $bubbleType }}">
                            <div class="discussion-avatar">
                                {{ strtoupper(substr($reply->user->name, 0, 1)) }}
                            </div>
                            <div class="discussion-content-wrapper">
                                <div class="discussion-meta">
                                    <span class="discussion-author">{{ $reply->user->name }}</span>
                                    <span class="user-role">({{ $reply->user->role }})</span>
                                    <span>• {{ $reply->created_at->diffForHumans() }}</span>
                                    @if($reply->is_internal)
                                        <span class="internal-badge">Internal Note</span>
                                    @endif
                                </div>
                                <div class="discussion-text">{{ $reply->message }}</div>

                                <!-- Reply Attachments -->
                                @if($reply->attachments->isNotEmpty())
                                    <div class="attachments-list" style="margin-top: 0.75rem; border-top: 1px dashed var(--border-color); padding-top: 0.5rem;">
                                        @foreach($reply->attachments as $att)
                                            <span class="attachment-badge" style="background-color: var(--bg-card);">
                                                📄 <a href="{{ asset($att->file_path) }}" target="_blank">{{ $att->file_name }}</a>
                                            </span>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endforeach
                @endif
            </div>

            <!-- Post a Reply Form -->
            <div style="border-top: 1px solid var(--border-color); padding-top: 1.5rem; margin-top: 1rem;">
                <h4 style="margin-bottom: 1rem; font-size: 1rem;">✍️ Post a Reply</h4>
                
                <form action="{{ route('tickets.reply', $ticket->id) }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    
                    <div class="form-group">
                        <textarea name="message" class="form-control" placeholder="Type your reply here..." required></textarea>
                    </div>

                    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
                        <div style="display: flex; gap: 1rem; align-items: center;">
                            <div class="form-group" style="margin: 0;">
                                <input type="file" name="attachments[]" multiple class="form-control" style="padding: 0.35rem 0.5rem; font-size: 0.8rem; width: auto;">
                            </div>
                            
                            @if(!auth()->user()->isCustomer())
                                <div style="display: flex; align-items: center; gap: 0.25rem;">
                                    <input type="checkbox" name="is_internal" value="1" id="is_internal" style="accent-color: #d97706;">
                                    <label for="is_internal" style="font-size: 0.8rem; color: #d97706; font-weight: 600; cursor: pointer;">
                                        🔒 Internal Note (Agents Only)
                                    </label>
                                </div>
                            @endif
                        </div>

                        <button type="submit" class="btn btn-primary">
                            📤 Post Reply
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Right Column: Control & Metadata Panel -->
    <div>
        <!-- SLA SLA Status Card -->
        <div class="card">
            <h3 class="card-title" style="font-size: 0.95rem; text-transform: uppercase; letter-spacing: 0.05em; color: var(--text-muted); margin-bottom: 1rem;">
                ⏱️ SLA Status
            </h3>
            
            <div style="text-align: center; padding: 1rem; border-radius: 0.5rem; background-color: var(--bg-secondary); border: 1px solid var(--border-color);">
                @if($ticket->status === 'resolved' || $ticket->status === 'closed')
                    <h4 style="color: var(--resolved-color); font-size: 1.25rem;">✅ SLA Fulfilled</h4>
                    <p style="font-size: 0.8rem; color: var(--text-muted); margin-top: 0.25rem;">First reply was sent in time.</p>
                @elseif($ticket->sla_status === 'breached')
                    <h4 style="color: #ef4444; font-size: 1.25rem; animation: pulse 2s infinite;">⚠️ SLA Breached</h4>
                    <p style="font-size: 0.8rem; color: var(--text-muted); margin-top: 0.25rem;">Deadline missed!</p>
                @elseif(!$ticket->sla_due_at)
                    <h4 style="color: var(--text-muted); font-size: 1.25rem;">No SLA</h4>
                    <p style="font-size: 0.8rem; color: var(--text-muted); margin-top: 0.25rem;">No SLA target set for this ticket.</p>
                @else
                    @php
                        $diff = now()->diffInMinutes($ticket->sla_due_at, false);
                        $isOverdue = $diff < 0;
                    @endphp
                    @if($isOverdue)
                        <h4 style="color: #ef4444; font-size: 1.25rem;">⚠️ Overdue</h4>
                        <p style="font-size: 0.8rem; color: var(--text-muted); margin-top: 0.25rem;">Response is overdue.</p>
                    @else
                        <h4 style="color: #60a5fa; font-size: 1.25rem;">⏱️ Active</h4>
                        <p style="font-size: 0.8rem; color: var(--text-muted); margin-top: 0.25rem;">Due {{ $ticket->sla_due_at->diffForHumans() }}</p>
                        <p style="font-size: 0.75rem; color: var(--text-muted);">Deadline: {{ $ticket->sla_due_at->format('M d, H:i') }}</p>
                    @endif
                @endif
            </div>
        </div>

        <!-- Ticket Controls Card (For Agents/Admins) -->
        @if(!auth()->user()->isCustomer())
            <div class="card">
                <h3 class="card-title" style="font-size: 0.95rem; text-transform: uppercase; letter-spacing: 0.05em; color: var(--text-muted); margin-bottom: 1rem;">
                    ⚙️ Ticket Controls
                </h3>

                <!-- Status Update Form -->
                <form action="{{ route('tickets.status', $ticket->id) }}" method="POST" style="margin-bottom: 1.25rem;">
                    @csrf
                    <div class="form-group">
                        <label for="status" class="form-label">Update Status</label>
                        <select name="status" id="status" onchange="this.form.submit()" class="form-control">
                            <option value="open" {{ $ticket->status === 'open' ? 'selected' : '' }}>Open</option>
                            <option value="in_progress" {{ $ticket->status === 'in_progress' ? 'selected' : '' }}>In Progress</option>
                            <option value="resolved" {{ $ticket->status === 'resolved' ? 'selected' : '' }}>Resolved</option>
                            <option value="closed" {{ $ticket->status === 'closed' ? 'selected' : '' }}>Closed</option>
                        </select>
                    </div>
                </form>

                <!-- Assignment Form (Admins Only) -->
                @if(auth()->user()->isAdmin())
                    @php
                        $agents = App\Models\User::where('role', 'agent')->get();
                    @endphp
                    <form action="{{ route('tickets.assign', $ticket->id) }}" method="POST">
                        @csrf
                        <div class="form-group">
                            <label for="assigned_agent_id" class="form-label">Assign Agent</label>
                            <select name="assigned_agent_id" id="assigned_agent_id" onchange="this.form.submit()" class="form-control">
                                <option value="">-- Unassigned --</option>
                                @foreach($agents as $agent)
                                    <option value="{{ $agent->id }}" {{ $ticket->assigned_agent_id === $agent->id ? 'selected' : '' }}>
                                        {{ $agent->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </form>
                @else
                    <div class="form-group">
                        <label class="form-label">Assigned Agent</label>
                        <div style="background-color: var(--bg-secondary); border: 1px solid var(--border-color); padding: 0.5rem 0.75rem; border-radius: 4px; font-size: 0.9rem;">
                            {{ $ticket->agent->name ?? 'Unassigned' }}
                        </div>
                    </div>
                @endif
            </div>
        @else
            <!-- Customer Metadata -->
            <div class="card">
                <h3 class="card-title" style="font-size: 0.95rem; text-transform: uppercase; letter-spacing: 0.05em; color: var(--text-muted); margin-bottom: 1rem;">
                    👤 Support Agent
                </h3>
                <div style="display: flex; align-items: center; gap: 0.75rem;">
                    <div class="user-avatar" style="background-color: #3b82f6;">
                        {{ $ticket->agent ? strtoupper(substr($ticket->agent->name, 0, 1)) : '?' }}
                    </div>
                    <div>
                        <h4 style="font-size: 0.9rem; font-weight: 600;">{{ $ticket->agent->name ?? 'Waiting for Assignment' }}</h4>
                        <p style="font-size: 0.75rem; color: var(--text-muted);">{{ $ticket->agent ? 'Support Representative' : 'Your ticket will be assigned shortly.' }}</p>
                    </div>
                </div>
            </div>
        @endif
    </div>
</div>

<div style="margin-top: 1rem;">
    @if(auth()->user()->isCustomer())
        <a href="{{ route('customer.tickets') }}" class="btn btn-secondary">
            ⬅️ Back to Ticket List
        </a>
    @else
        <a href="{{ route('tickets.index') }}" class="btn btn-secondary">
            ⬅️ Back to Ticket Dashboard
        </a>
    @endif
</div>
@endsection
