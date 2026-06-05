@extends('layouts.app')

@section('content')
<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; align-items: start; max-width: 1100px; margin: 0 auto;">
    <!-- Simulator Form -->
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">✉️ Email Inbound Simulator</h2>
        </div>

        <p style="font-size: 0.85rem; color: var(--text-muted); margin-bottom: 1.5rem;">
            Simulate a customer sending an email to a company support address (e.g. <code>support@techcorp.com</code>). The system will queue a job to process it.
        </p>

        <form action="{{ route('admin.simulator.simulate') }}" method="POST">
            @csrf

            <div class="form-group">
                <label for="support_email" class="form-label">Destination Support Email</label>
                <select name="support_email" id="support_email" class="form-control" required>
                    @foreach($companies as $company)
                        <option value="{{ $company->support_email }}">
                            {{ $company->name }} ({{ $company->support_email }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                <div class="form-group">
                    <label for="sender_name" class="form-label">Sender Name</label>
                    <input type="text" name="sender_name" id="sender_name" class="form-control" placeholder="e.g. Bob Customer" required>
                </div>
                <div class="form-group">
                    <label for="sender_email" class="form-label">Sender Email</label>
                    <input type="email" name="sender_email" id="sender_email" class="form-control" placeholder="bob@gmail.com" required>
                </div>
            </div>

            <div class="form-group">
                <label for="subject" class="form-label">Email Subject</label>
                <input type="text" name="subject" id="subject" class="form-control" placeholder="e.g. Help! VPN connection is timed out" required>
                <span style="font-size: 0.75rem; color: var(--text-muted); margin-top: 0.25rem; display: block;">
                    💡 Keywords in subject auto-trigger priority: <strong>urgent/critical/emergency</strong> ➡️ Critical; <strong>important/error/payment</strong> ➡️ High; <strong>issue/bug</strong> ➡️ Medium.
                </span>
            </div>

            <div class="form-group">
                <label for="body" class="form-label">Email Body (Plain Text)</label>
                <textarea name="body" id="body" class="form-control" placeholder="Write the email content here..." required></textarea>
            </div>

            <button type="submit" class="btn btn-primary" style="width: 100%; padding: 0.75rem;">
                📤 Send Simulated Email
            </button>
        </form>
    </div>

    <!-- Queue Status Dashboard -->
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">⚙️ Queue Status & Processing</h2>
        </div>

        <p style="font-size: 0.85rem; color: var(--text-muted); margin-bottom: 1.5rem;">
            Because the system processes inbound emails asynchronously, sending the email queues a job inside the <code>jobs</code> database table.
        </p>

        <div style="background-color: var(--bg-secondary); border: 1px solid var(--border-color); padding: 1.5rem; border-radius: 0.5rem; text-align: center; margin-bottom: 2rem;">
            <div style="font-size: 0.85rem; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.05em;">Pending Queued Jobs</div>
            <div style="font-size: 3rem; font-weight: 800; color: {{ $pendingJobs > 0 ? 'var(--in-progress-color)' : 'var(--text-main)' }}; margin: 0.5rem 0;">
                {{ $pendingJobs }}
            </div>
            @if($pendingJobs > 0)
                <span class="badge badge-in-progress" style="animation: pulse 2s infinite;">Jobs Waiting</span>
            @else
                <span class="badge badge-resolved">Queue Empty</span>
            @endif
        </div>

        @if($pendingJobs > 0)
            <div class="card" style="background-color: rgba(99, 102, 241, 0.05); border-color: rgba(99, 102, 241, 0.15); margin-bottom: 1.5rem;">
                <h4 style="font-size: 0.95rem; margin-bottom: 0.5rem; color: var(--accent-color);">⚡ Execute Queue Worker</h4>
                <p style="font-size: 0.8rem; color: var(--text-muted); margin-bottom: 1rem;">
                    In a production environment, a supervisor process runs the queue worker continuously. For local testing, click the button below to execute the queue worker once and process the job.
                </p>
                
                <form action="{{ route('admin.simulator.process-queue') }}" method="POST">
                    @csrf
                    <button type="submit" class="btn btn-primary" style="width: 100%;">
                        ⚙️ Run Queue Worker (`php artisan queue:work --once`)
                    </button>
                </form>
            </div>
        @else
            <div style="text-align: center; padding: 1rem; border: 1px dashed var(--border-color); border-radius: 0.5rem; color: var(--text-muted); font-size: 0.85rem;">
                Queue is empty. Send a simulated email on the left to queue a job!
            </div>
        @endif
    </div>
</div>
@endsection
