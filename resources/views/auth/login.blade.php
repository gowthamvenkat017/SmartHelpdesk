<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - {{ $company->name }}</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="auth-page">
    <div class="auth-card">
        <div class="auth-header">
            <h2 class="auth-title">🏢 {{ $company->name }}</h2>
            <p class="auth-subtitle">Customer Support Portal Login</p>
        </div>

        @if ($errors->any())
            <div class="card" style="background-color: rgba(239, 68, 68, 0.12); border-color: rgba(239, 68, 68, 0.2); color: #ef4444; margin-bottom: 1.5rem; padding: 0.75rem;">
                <ul style="list-style: none; font-size: 0.8rem;">
                    @foreach ($errors->all() as $error)
                        <li>⚠️ {{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('tenant.login.post', ['tenant_slug' => $company->slug]) }}" method="POST">
            @csrf
            
            <div class="form-group">
                <label for="email" class="form-label">Email Address</label>
                <input type="email" name="email" id="email" class="form-control" required value="{{ old('email') }}" placeholder="you@company.com">
            </div>

            <div class="form-group">
                <label for="password" class="form-label">Password</label>
                <input type="password" name="password" id="password" class="form-control" required placeholder="••••••••">
            </div>

            <div class="form-group" style="display: flex; align-items: center; gap: 0.5rem; margin-top: 1.5rem; margin-bottom: 1.5rem;">
                <input type="checkbox" name="remember" id="remember" style="accent-color: var(--accent-color);">
                <label for="remember" style="font-size: 0.8rem; color: var(--text-muted); cursor: pointer;">Remember this device</label>
            </div>

            <button type="submit" class="btn btn-primary" style="width: 100%; padding: 0.75rem;">
                🔐 Secure Sign In
            </button>
        </form>

        <div style="margin-top: 2rem; text-align: center;">
            <a href="{{ route('landing') }}" style="font-size: 0.8rem; color: var(--text-muted); display: inline-flex; align-items: center; gap: 0.25rem;">
                ⬅️ Back to Portal Directory
            </a>
        </div>
    </div>
</body>
</html>
