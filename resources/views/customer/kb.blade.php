@if(auth()->check())
    @extends('layouts.app')
    @section('content')
        @include('customer.kb_content')
        <div style="margin-top: 1rem;">
            <a href="{{ route('customer.tickets') }}" class="btn btn-secondary">
                ⬅️ Back to My Tickets
            </a>
        </div>
    @endsection
@else
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>FAQs - {{ $tenant->name }}</title>
        <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    </head>
    <body style="background-color: var(--bg-primary); padding: 2rem;">
        <script>
            // Load theme preference immediately
            if (localStorage.getItem('theme') === 'dark' || (!localStorage.getItem('theme') && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
                document.body.classList.add('dark-theme');
            }
        </script>
        <div style="max-width: 900px; margin: 0 auto;">
            <header style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem; border-bottom: 1px solid var(--border-color); padding-bottom: 1rem;">
                <h1 style="font-size: 1.5rem; display: flex; align-items: center; gap: 0.5rem;">
                    🏢 {{ $tenant->name }} <span class="header-tenant-badge" style="font-size: 0.75rem;">Support Center</span>
                </h1>
                <div style="display: flex; gap: 0.5rem; align-items: center;">
                    <button class="theme-toggle-btn" onclick="toggleTheme()" type="button" title="Toggle Light/Dark Mode" style="width: 32px; height: 32px; font-size: 1rem;">🌓</button>
                    <a href="{{ route('landing') }}" class="btn btn-secondary btn-sm">🌍 SaaS Home</a>
                    <a href="{{ route('tenant.login', $tenant->slug) }}" class="btn btn-primary btn-sm">🔑 Login to Portal</a>
                </div>
            </header>

            @include('customer.kb_content')

            <footer style="margin-top: 3rem; text-align: center; border-top: 1px solid var(--border-color); padding-top: 1.5rem; font-size: 0.8rem; color: var(--text-muted);">
                Powered by Smart Helpdesk
            </footer>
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
@endif
