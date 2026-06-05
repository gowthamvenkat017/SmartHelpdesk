<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Smart Helpdesk SaaS Portal</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="landing-page">
    <script>
        // Load theme preference immediately
        if (localStorage.getItem('theme') === 'dark' || (!localStorage.getItem('theme') && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
            document.body.classList.add('dark-theme');
        }
    </script>
    <div class="landing-card">
        <div style="position: relative; margin-bottom: 0.5rem;">
            <div class="landing-logo" style="margin-bottom: 0;"><span>Smart</span>Helpdesk</div>
            <button class="theme-toggle-btn" onclick="toggleTheme()" type="button" title="Toggle Light/Dark Mode" style="position: absolute; top: 0; right: 0;">🌓</button>
        </div>
        <p class="landing-tagline">Multi-Tenant SaaS Support & SLA Management Platform</p>

        <h3 style="margin-bottom: 1rem; text-align: left;">🏢 Active Companies (Tenants)</h3>
        <div class="landing-grid">
            @foreach($companies as $company)
                <div class="landing-option">
                    <div class="landing-option-title">
                        <span>🏢</span> {{ $company->name }}
                    </div>
                    <div class="landing-option-desc" style="margin-bottom: 1rem;">
                        Slug: <code>{{ $company->slug }}</code><br>
                        Support: <code>{{ $company->support_email }}</code>
                    </div>
                    <div style="display: flex; gap: 0.5rem;">
                        <a href="{{ route('tenant.kb', ['tenant_slug' => $company->slug]) }}" class="btn btn-secondary btn-sm" style="flex: 1;">
                            📚 Knowledge Base
                        </a>
                        <a href="{{ route('tenant.login', ['tenant_slug' => $company->slug]) }}" class="btn btn-primary btn-sm" style="flex: 1;">
                            🎫 Customer Portal
                        </a>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="card" style="background-color: var(--bg-primary); text-align: left; margin-top: 2rem;">
            <h4 style="margin-bottom: 1rem; color: var(--accent-color); display: flex; align-items: center; gap: 0.5rem;">
                ⚡ Demo Quick Switcher (Auto-Login)
            </h4>
            <p style="font-size: 0.8rem; color: var(--text-muted); margin-bottom: 1.5rem;">
                Click any persona below to automatically log in and experience the respective dashboard interface. Default password is <code>password</code>.
            </p>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                <!-- TechCorp -->
                <div style="border-right: 1px solid var(--border-color); padding-right: 1rem;">
                    <h5 style="color: var(--text-main); margin-bottom: 0.5rem;">🛠️ TechCorp Solutions</h5>
                    <div style="display: flex; flex-direction: column; gap: 0.5rem;">
                        <form action="{{ route('demo.login') }}" method="POST">
                            @csrf
                            <input type="hidden" name="email" value="customer@techcorp.com">
                            <button type="submit" class="btn btn-secondary btn-sm" style="width: 100%; justify-content: flex-start;">
                                👤 Customer (customer@techcorp.com)
                            </button>
                        </form>
                        <form action="{{ route('demo.login') }}" method="POST">
                            @csrf
                            <input type="hidden" name="email" value="agent.a@techcorp.com">
                            <button type="submit" class="btn btn-secondary btn-sm" style="width: 100%; justify-content: flex-start;">
                                🧑‍💻 Agent A (agent.a@techcorp.com)
                            </button>
                        </form>
                        <form action="{{ route('demo.login') }}" method="POST">
                            @csrf
                            <input type="hidden" name="email" value="admin@techcorp.com">
                            <button type="submit" class="btn btn-primary btn-sm" style="width: 100%; justify-content: flex-start;">
                                🛡️ Admin (admin@techcorp.com)
                            </button>
                        </form>
                    </div>
                </div>

                <!-- FinBank -->
                <div>
                    <h5 style="color: var(--text-main); margin-bottom: 0.5rem;">🏦 FinBank Corporation</h5>
                    <div style="display: flex; flex-direction: column; gap: 0.5rem;">
                        <form action="{{ route('demo.login') }}" method="POST">
                            @csrf
                            <input type="hidden" name="email" value="customer@finbank.com">
                            <button type="submit" class="btn btn-secondary btn-sm" style="width: 100%; justify-content: flex-start;">
                                👤 Customer (customer@finbank.com)
                            </button>
                        </form>
                        <form action="{{ route('demo.login') }}" method="POST">
                            @csrf
                            <input type="hidden" name="email" value="agent.a@finbank.com">
                            <button type="submit" class="btn btn-secondary btn-sm" style="width: 100%; justify-content: flex-start;">
                                🧑‍💻 Agent A (agent.a@finbank.com)
                            </button>
                        </form>
                        <form action="{{ route('demo.login') }}" method="POST">
                            @csrf
                            <input type="hidden" name="email" value="admin@finbank.com">
                            <button type="submit" class="btn btn-primary btn-sm" style="width: 100%; justify-content: flex-start;">
                                🛡️ Admin (admin@finbank.com)
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Super Admin -->
            <div style="border-top: 1px solid var(--border-color); padding-top: 1rem; margin-top: 1rem; display: flex; justify-content: space-between; align-items: center;">
                <span style="font-size: 0.85rem; color: var(--text-muted);">🛡️ Global Super Administration:</span>
                <form action="{{ route('demo.login') }}" method="POST" style="margin: 0;">
                    @csrf
                    <input type="hidden" name="email" value="admin@saas.com">
                    <button type="submit" class="btn btn-danger btn-sm">
                        🔑 Super Admin login (admin@saas.com)
                    </button>
                </form>
            </div>
        </div>

        <div class="landing-footer">
            Smart Helpdesk SaaS platform is powered by Laravel 12 & Vanilla CSS.
        </div>
    </div>

    <script>
        // Theme switching logic
        function toggleTheme() {
            if (document.body.classList.contains('dark-theme')) {
                document.body.classList.remove('dark-theme');
                localStorage.setItem('theme', 'light');
            } else {
                document.body.classList.add('dark-theme');
                localStorage.setItem('theme', 'dark');
            }
        }
    </script>
</body>
</html>
