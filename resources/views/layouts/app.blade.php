<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? 'Smart Helpdesk' }}</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
    <script>
        // Load theme preference immediately
        if (localStorage.getItem('theme') === 'dark' || (!localStorage.getItem('theme') && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
            document.body.classList.add('dark-theme');
        }
    </script>
    <div class="app-container">
        @auth
            <!-- Sidebar -->
            <aside class="sidebar">
                <div class="sidebar-brand">
                    <span>Smart</span>Helpdesk
                </div>
                
                <ul class="sidebar-menu">
                    @if(auth()->user()->isSuperAdmin())
                        <li>
                            <a href="{{ route('superadmin.companies') }}" class="sidebar-link {{ request()->routeIs('superadmin.companies') ? 'active' : '' }}">
                                🏢 Companies
                            </a>
                        </li>
                    @elseif(auth()->user()->isAdmin())
                        <li>
                            <a href="{{ route('admin.dashboard') }}" class="sidebar-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                                📊 Dashboard (Reports)
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('tickets.index') }}" class="sidebar-link {{ request()->routeIs('tickets.index') ? 'active' : '' }}">
                                🎫 All Tickets
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('admin.faqs') }}" class="sidebar-link {{ request()->routeIs('admin.faqs') ? 'active' : '' }}">
                                📚 FAQs (KB)
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('admin.slas') }}" class="sidebar-link {{ request()->routeIs('admin.slas') ? 'active' : '' }}">
                                ⏱️ SLA Policies
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('admin.simulator') }}" class="sidebar-link {{ request()->routeIs('admin.simulator') ? 'active' : '' }}">
                                ✉️ Email Simulator
                            </a>
                        </li>
                    @elseif(auth()->user()->isAgent())
                        <li>
                            <a href="{{ route('tickets.index') }}" class="sidebar-link {{ request()->routeIs('tickets.index') ? 'active' : '' }}">
                                🎫 Assigned Tickets
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('agent.faqs') }}" class="sidebar-link {{ request()->routeIs('agent.faqs') ? 'active' : '' }}">
                                📚 FAQs (KB)
                            </a>
                        </li>
                    @elseif(auth()->user()->isCustomer())
                        <li>
                            <a href="{{ route('customer.tickets') }}" class="sidebar-link {{ request()->routeIs('customer.tickets') ? 'active' : '' }}">
                                🎫 My Tickets
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('tickets.create') }}" class="sidebar-link {{ request()->routeIs('tickets.create') ? 'active' : '' }}">
                                ➕ Create Ticket
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('customer.kb') }}" class="sidebar-link {{ request()->routeIs('customer.kb') ? 'active' : '' }}">
                                📚 Knowledge Base
                            </a>
                        </li>
                    @endif
                </ul>

                <div class="sidebar-footer">
                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button type="submit" class="btn btn-danger btn-sm" style="width: 100%;">
                            🚪 Logout
                        </button>
                    </form>
                </div>
            </aside>
        @endauth

        <!-- Main Workspace -->
        <div class="main-wrapper">
            @auth
                <!-- Top Header -->
                <header class="main-header">
                    <div class="header-tenant-name">
                        @if(app()->bound('tenant'))
                            🏢 {{ app('tenant')->name }}
                            <span class="header-tenant-badge">Tenant</span>
                        @else
                            🛡️ SaaS Administration
                        @endif
                    </div>

                    <div class="header-actions">
                        <!-- Theme Toggle -->
                        <button class="theme-toggle-btn" onclick="toggleTheme()" type="button" title="Toggle Light/Dark Mode">🌓</button>

                        <!-- Notifications Bell -->
                        @php
                            $notifications = auth()->user()->unreadNotifications;
                            $count = $notifications->count();
                        @endphp
                        <div class="notification-bell-container" id="bellContainer">
                            <span style="font-size: 1.25rem;">🔔</span>
                            @if($count > 0)
                                <span class="notification-badge">{{ $count }}</span>
                            @endif

                            <!-- Dropdown -->
                            <div class="notification-dropdown" id="notificationDropdown">
                                <div class="notification-header">
                                    <span>Notifications</span>
                                    @if($count > 0)
                                        <form action="{{ route('notifications.read') }}" method="POST" style="margin: 0;">
                                            @csrf
                                            <button type="submit" class="btn btn-secondary btn-sm" style="padding: 0.15rem 0.5rem; font-size: 0.7rem;">
                                                Mark all read
                                            </button>
                                        </form>
                                    @endif
                                </div>
                                
                                @if($count > 0)
                                    @foreach($notifications as $n)
                                        <div class="notification-item unread">
                                            <div class="notification-item-text">
                                                {{ $n->data['message'] ?? 'New notification' }}
                                                @if(isset($n->data['ticket_id']))
                                                    <br><a href="{{ route('tickets.show', $n->data['ticket_id']) }}" style="font-size: 0.75rem; text-decoration: underline;">View Ticket</a>
                                                @endif
                                            </div>
                                            <div class="notification-item-time">
                                                {{ $n->created_at->diffForHumans() }}
                                            </div>
                                        </div>
                                    @endforeach
                                @else
                                    <div class="notification-item" style="text-align: center; padding: 1.5rem 0;">
                                        No unread notifications
                                    </div>
                                @endif
                            </div>
                        </div>

                        <!-- User Profile -->
                        <div class="user-menu">
                            <div class="user-avatar">
                                {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                            </div>
                            <div class="user-info-text">
                                <span class="user-name">{{ auth()->user()->name }}</span>
                                <span class="user-role">{{ auth()->user()->role }}</span>
                            </div>
                        </div>
                    </div>
                </header>
            @endauth

            <!-- Content Area -->
            <main class="content-body">
                @if(session('success'))
                    <div class="card" style="background-color: var(--resolved-bg); border-color: rgba(52, 211, 153, 0.2); color: var(--resolved-color); margin-bottom: 1.5rem; padding: 1rem;">
                        {{ session('success') }}
                    </div>
                @endif

                @if(session('error'))
                    <div class="card" style="background-color: rgba(239, 68, 68, 0.12); border-color: rgba(239, 68, 68, 0.2); color: #ef4444; margin-bottom: 1.5rem; padding: 1rem;">
                        {{ session('error') }}
                    </div>
                @endif

                @if ($errors->any())
                    <div class="card" style="background-color: rgba(239, 68, 68, 0.12); border-color: rgba(239, 68, 68, 0.2); color: #ef4444; margin-bottom: 1.5rem; padding: 1rem;">
                        <ul style="list-style: none;">
                            @foreach ($errors->all() as $error)
                                <li>⚠️ {{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @yield('content')
            </main>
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

        // Notification dropdown toggle
        const bellContainer = document.getElementById('bellContainer');
        const dropdown = document.getElementById('notificationDropdown');

        if (bellContainer && dropdown) {
            bellContainer.addEventListener('click', function (e) {
                // Toggle active class
                dropdown.classList.toggle('active');
                e.stopPropagation();
            });

            document.addEventListener('click', function (e) {
                if (!bellContainer.contains(e.target)) {
                    dropdown.classList.remove('active');
                }
            });
        }
    </script>
</body>
</html>
