@extends('layouts.app')

@section('content')
<div style="margin-bottom: 2rem;">
    <h2>📊 Reports & Analytical Insights</h2>
    <p style="color: var(--text-muted); font-size: 0.9rem;">Real-time performance indicators and ticket analysis.</p>
</div>

<!-- Stats Widgets Grid -->
<div class="stats-grid">
    <div class="stat-card" style="--accent-color: #6366f1;">
        <span class="stat-title">Total Tickets</span>
        <span class="stat-value">{{ $totalTickets }}</span>
    </div>
    <div class="stat-card" style="--accent-color: #38bdf8;">
        <span class="stat-title">Active (Open/In Progress)</span>
        <span class="stat-value">{{ $openTickets }}</span>
    </div>
    <div class="stat-card" style="--accent-color: #34d399;">
        <span class="stat-title">Resolved Tickets</span>
        <span class="stat-value">{{ $resolvedTickets }}</span>
    </div>
    <div class="stat-card" style="--accent-color: #ef4444;">
        <span class="stat-title">SLA Breaches</span>
        <span class="stat-value" style="color: {{ $breachedTickets > 0 ? '#ef4444' : 'var(--text-main)' }};">
            {{ $breachedTickets }}
        </span>
    </div>
</div>

<!-- Charts Grid -->
<div style="display: grid; grid-template-columns: 1fr 1.5fr; gap: 1.5rem; margin-bottom: 2rem; align-items: start;">
    <!-- Priority Chart Box -->
    <div class="chart-box">
        <h3 style="font-size: 1rem; margin-bottom: 1.5rem; font-weight: 600;">🎫 Tickets by Priority</h3>
        <div style="position: relative; height: 220px; display: flex; align-items: center; justify-content: center;">
            <canvas id="priorityChart"></canvas>
        </div>
    </div>

    <!-- Agent Workload Chart Box -->
    <div class="chart-box">
        <h3 style="font-size: 1rem; margin-bottom: 1.5rem; font-weight: 600;">🧑‍💻 Agent Workload & Performance</h3>
        <div style="position: relative; height: 220px;">
            <canvas id="agentChart"></canvas>
        </div>
    </div>
</div>

<!-- Agent List Table -->
<div class="card">
    <div class="card-header">
        <h3 class="card-title">👥 Support Team Performance Metrics</h3>
    </div>

    <div class="table-container">
        @if($agents->isEmpty())
            <div style="text-align: center; padding: 1.5rem; color: var(--text-muted);">
                No support agents registered for this company.
            </div>
        @else
            <table class="custom-table">
                <thead>
                    <tr>
                        <th>Agent Name</th>
                        <th>Email</th>
                        <th>Tickets Assigned</th>
                        <th>Tickets Resolved</th>
                        <th>Resolution Rate</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($agents as $agent)
                        @php
                            $rate = $agent->total_assigned > 0 ? round(($agent->total_resolved / $agent->total_assigned) * 100) : 0;
                        @endphp
                        <tr>
                            <td><strong>{{ $agent->name }}</strong></td>
                            <td><code>{{ $agent->email }}</code></td>
                            <td>{{ $agent->total_assigned }}</td>
                            <td>{{ $agent->total_resolved }}</td>
                            <td>
                                <div style="display: flex; align-items: center; gap: 0.5rem;">
                                    <span style="font-weight: 600; width: 35px;">{{ $rate }}%</span>
                                    <div style="flex-grow: 1; height: 6px; background-color: var(--border-color); border-radius: 3px; max-width: 120px; overflow: hidden;">
                                        <div style="height: 100%; background-color: var(--resolved-color); width: {{ $rate }}%; border-radius: 3px;"></div>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
</div>

<!-- Load Chart.js from CDN -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    document.addEventListener("DOMContentLoaded", function() {
        // Colors corresponding to our custom CSS theme
        const priorityColors = {
            low: '#10b981',      // Emerald
            medium: '#fbbf24',   // Amber
            high: '#f97316',     // Orange
            critical: '#ef4444'  // Red
        };

        // 1. Priority Pie Chart
        const priorityCtx = document.getElementById('priorityChart').getContext('2d');
        new Chart(priorityCtx, {
            type: 'doughnut',
            data: {
                labels: ['Low', 'Medium', 'High', 'Critical'],
                datasets: [{
                    data: [
                        {{ $priorityStats['low'] }}, 
                        {{ $priorityStats['medium'] }}, 
                        {{ $priorityStats['high'] }}, 
                        {{ $priorityStats['critical'] }}
                    ],
                    backgroundColor: [priorityColors.low, priorityColors.medium, priorityColors.high, priorityColors.critical],
                    borderWidth: 2,
                    borderColor: '#1f2a3c' // Card background
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            color: '#94a3b8',
                            font: { family: 'Inter', size: 11 }
                        }
                    }
                },
                cutout: '65%'
            }
        });

        // 2. Agent Bar Chart
        const agentCtx = document.getElementById('agentChart').getContext('2d');
        const agentNames = [@foreach($agents as $a) '{{ $a->name }}', @endforeach];
        const assignedData = [@foreach($agents as $a) {{ $a->total_assigned }}, @endforeach];
        const resolvedData = [@foreach($agents as $a) {{ $a->total_resolved }}, @endforeach];

        new Chart(agentCtx, {
            type: 'bar',
            data: {
                labels: agentNames,
                datasets: [
                    {
                        label: 'Assigned',
                        data: assignedData,
                        backgroundColor: '#6366f1',
                        borderRadius: 4
                    },
                    {
                        label: 'Resolved',
                        data: resolvedData,
                        backgroundColor: '#34d399',
                        borderRadius: 4
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    x: {
                        grid: { display: false },
                        ticks: { color: '#94a3b8', font: { family: 'Inter' } }
                    },
                    y: {
                        grid: { color: '#2e3e56' },
                        ticks: { color: '#94a3b8', font: { family: 'Inter' }, stepSize: 1 }
                    }
                },
                plugins: {
                    legend: {
                        position: 'top',
                        labels: {
                            color: '#94a3b8',
                            font: { family: 'Inter', size: 11 }
                        }
                    }
                }
            }
        });
    });
</script>
@endsection
