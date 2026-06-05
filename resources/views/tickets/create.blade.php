@extends('layouts.app')

@section('content')
<div class="card" style="max-width: 800px; margin: 0 auto;">
    <div class="card-header">
        <h2 class="card-title">➕ Create Support Ticket</h2>
    </div>

    <form action="{{ route('tickets.store') }}" method="POST" enctype="multipart/form-data">
        @csrf

        <div class="form-group">
            <label for="subject" class="form-label">Subject</label>
            <input type="text" name="subject" id="subject" class="form-control" placeholder="Brief summary of the issue" value="{{ old('subject') }}" required>
        </div>

        <div class="form-group">
            <label for="priority" class="form-label">Priority Level</label>
            <select name="priority" id="priority" class="form-control" required>
                <option value="low" {{ old('priority') == 'low' ? 'selected' : '' }}>Low (Response within 24 hours)</option>
                <option value="medium" {{ old('priority') == 'medium' ? 'selected' : '' }} selected>Medium (Response within 8 hours)</option>
                <option value="high" {{ old('priority') == 'high' ? 'selected' : '' }}>High (Response within 2 hours)</option>
                <option value="critical" {{ old('priority') == 'critical' ? 'selected' : '' }}>Critical (Response within 1 hour)</option>
            </select>
        </div>

        <div class="form-group">
            <label for="description" class="form-label">Detailed Description</label>
            <textarea name="description" id="description" class="form-control" placeholder="Please provide steps to reproduce, error logs, or any detail that helps us troubleshoot." required>{{ old('description') }}</textarea>
        </div>

        <div class="form-group">
            <label for="attachments" class="form-label">Attach Files (Images, PDF, TXT. Max 5MB per file)</label>
            <input type="file" name="attachments[]" id="attachments" class="form-control" multiple style="padding: 0.5rem 0.75rem;">
        </div>

        <div style="display: flex; gap: 1rem; justify-content: flex-end; margin-top: 2rem;">
            <a href="{{ route('customer.tickets') }}" class="btn btn-secondary">
                Cancel
            </a>
            <button type="submit" class="btn btn-primary">
                🚀 Submit Ticket
            </button>
        </div>
    </form>
</div>
@endsection
