@extends('layouts.app')

@section('content')
<div style="display: grid; grid-template-columns: 1fr 2fr; gap: 1.5rem; align-items: start;">
    <!-- Provision Tenant Form -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">🏢 Provision New Tenant</h3>
        </div>
        
        <form action="{{ route('superadmin.companies.store') }}" method="POST">
            @csrf
            
            <div class="form-group">
                <label for="name" class="form-label">Company Name</label>
                <input type="text" name="name" id="name" class="form-control" placeholder="e.g. Acme Corp" required>
            </div>

            <div class="form-group">
                <label for="slug" class="form-label">URL Slug (subdomain-safe)</label>
                <input type="text" name="slug" id="slug" class="form-control" placeholder="e.g. acme" required>
                <span style="font-size: 0.75rem; color: var(--text-muted); margin-top: 0.25rem; display: block;">
                    Used in routes like <code>smart-helpdesk.test/acme/login</code>
                </span>
            </div>

            <div class="form-group">
                <label for="support_email" class="form-label">Corporate Support Email</label>
                <input type="email" name="support_email" id="support_email" class="form-control" placeholder="support@acme.com" required>
                <span style="font-size: 0.75rem; color: var(--text-muted); margin-top: 0.25rem; display: block;">
                    Used for automatic email ticket routing.
                </span>
            </div>

            <button type="submit" class="btn btn-primary" style="width: 100%;">
                🏢 Spin Up Tenant Environment
            </button>
        </form>
    </div>

    <!-- Active Tenants List -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">🌐 Active SaaS Tenants</h3>
        </div>

        <div class="table-container">
            <table class="custom-table">
                <thead>
                    <tr>
                        <th>Company Name</th>
                        <th>Slug</th>
                        <th>Support Email</th>
                        <th>Total Users</th>
                        <th>Total Tickets</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($companies as $company)
                        <tr>
                            <td><strong>{{ $company->name }}</strong></td>
                            <td><code>{{ $company->slug }}</code></td>
                            <td><code>{{ $company->support_email }}</code></td>
                            <td>{{ $company->users_count }} users</td>
                            <td>{{ $company->tickets_count }} tickets</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
