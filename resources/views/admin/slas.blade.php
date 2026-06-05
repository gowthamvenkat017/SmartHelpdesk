@extends('layouts.app')

@section('content')
<div class="card" style="max-width: 650px; margin: 0 auto;">
    <div class="card-header">
        <h2 class="card-title">⏱️ SLA Management (Service Level Agreement)</h2>
    </div>

    <p style="font-size: 0.85rem; color: var(--text-muted); margin-bottom: 2rem;">
        Configure response times (in hours) for each ticket priority level. Active tickets that do not receive a support response within this time frame will trigger a breach alarm.
    </p>

    <form action="{{ route('admin.slas.update') }}" method="POST">
        @csrf
        @method('PUT')

        <div style="display: flex; flex-direction: column; gap: 1.5rem;">
            @foreach($slas as $sla)
                <div style="display: flex; justify-content: space-between; align-items: center; background-color: var(--bg-secondary); border: 1px solid var(--border-color); padding: 1rem 1.5rem; border-radius: 0.5rem;">
                    <div style="display: flex; align-items: center; gap: 0.75rem;">
                        <span class="priority-badge priority-{{ $sla->priority }}">{{ $sla->priority }}</span>
                        <span style="font-weight: 500;">Priority SLA</span>
                    </div>

                    <div style="display: flex; align-items: center; gap: 0.5rem;">
                        <input type="number" name="hours[{{ $sla->id }}]" value="{{ $sla->response_time_hours }}" min="1" max="720" class="form-control" style="width: 100px; text-align: center;" required>
                        <span style="font-size: 0.85rem; color: var(--text-muted);">Hours</span>
                    </div>
                </div>
            @endforeach
        </div>

        <div style="display: flex; justify-content: flex-end; margin-top: 2.5rem;">
            <button type="submit" class="btn btn-primary" style="padding: 0.75rem 2rem;">
                💾 Save SLA Configurations
            </button>
        </div>
    </form>
</div>
@endsection
