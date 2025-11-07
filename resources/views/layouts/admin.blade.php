<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Gym Access Control') - Admin Panel</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Orbitron:wght@400;500;700;900&display=swap" rel="stylesheet">
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    <style>
        /* Global Font Styling */
        body {
            font-family: 'Poppins', sans-serif;
            font-weight: 400;
        }
        h1, h2, h3, h4, h5, h6 {
            font-family: 'Poppins', sans-serif;
            font-weight: 600;
        }
        .navbar-brand, .sidebar h4 {
            font-family: 'Orbitron', monospace;
            font-weight: 700;
            letter-spacing: 1px;
        }
        .btn {
            font-family: 'Poppins', sans-serif;
            font-weight: 500;
            letter-spacing: 0.5px;
        }
        .form-control, .form-select {
            font-family: 'Poppins', sans-serif;
            font-weight: 400;
        }
        .table {
            font-family: 'Poppins', sans-serif;
        }
        .table th {
            font-weight: 600;
            letter-spacing: 0.5px;
        }
        .card-title {
            font-family: 'Poppins', sans-serif;
            font-weight: 600;
        }
        .stat-number {
            font-family: 'Orbitron', monospace;
            font-weight: 700;
        }
        
        .sidebar {
            min-height: 100vh;
            background: #343a40;
        }
        .sidebar .nav-link {
            color: #adb5bd;
            padding: 0.75rem 1rem;
            font-family: 'Poppins', sans-serif;
            font-weight: 500;
            transition: all 0.3s ease;
            border-radius: 5px;
            margin: 2px 8px;
        }
        .sidebar .nav-link:hover {
            color: #fff;
            background: rgba(255,255,255,0.1);
            transform: translateX(3px);
        }
        .sidebar .nav-link.active {
            color: #fff;
            background: #0d6efd;
            font-weight: 600;
        }
        .content-wrapper {
            padding: 20px;
        }
        .stat-card {
            background: #fff;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            padding: 20px;
            margin-bottom: 20px;
        }
        .stat-number {
            font-size: 2rem;
            font-weight: bold;
            margin-bottom: 5px;
        }
        .device-status {
            display: inline-block;
            width: 10px;
            height: 10px;
            border-radius: 50%;
            margin-right: 8px;
        }
        .device-status.online { background: #28a745; }
        .device-status.offline { background: #dc3545; }
        .badge-granted { background: #28a745; }
        .badge-denied { background: #dc3545; }
        .badge-pending { background: #ffc107; }
    </style>
    
    @stack('styles')
    <meta name="csrf-token" content="{{ csrf_token() }}">
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <nav class="col-md-3 col-lg-2 d-md-block sidebar collapse">
                <div class="position-sticky pt-3">
                    <h4 class="text-white text-center mb-4">
                        <i class="fas fa-dumbbell"></i> Gym Admin
                    </h4>
                    
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link {{ Request::routeIs('admin.dashboard') ? 'active' : '' }}" 
                               href="{{ route('admin.dashboard') }}">
                                <i class="fas fa-tachometer-alt"></i> Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ Request::routeIs('admin.users.*') ? 'active' : '' }}" 
                               href="{{ route('admin.users.index') }}">
                                <i class="fas fa-users"></i> Users
                                @if(Request::routeIs('admin.users.*'))
                                <i class="fas fa-chevron-down float-end mt-1"></i>
                                @endif
                            </a>
                            @if(Request::routeIs('admin.users.*'))
                            <ul class="nav flex-column ms-3" style="font-size: 0.9em;">
                                <li class="nav-item">
                                    <a class="nav-link {{ Request::routeIs('admin.users.index') ? 'active' : '' }}" 
                                       href="{{ route('admin.users.index') }}" style="padding: 0.5rem 1rem;">
                                        <i class="fas fa-list"></i> All Users
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link {{ Request::routeIs('admin.users.create') ? 'active' : '' }}" 
                                       href="{{ route('admin.users.create') }}" style="padding: 0.5rem 1rem;">
                                        <i class="fas fa-plus"></i> Add New User
                                    </a>
                                </li>
                            </ul>
                            @endif
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ Request::routeIs('admin.access-logs.*') ? 'active' : '' }}" 
                               href="{{ route('admin.access-logs.index') }}">
                                <i class="fas fa-door-open"></i> Access Logs
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ Request::routeIs('admin.subscriptions.*') ? 'active' : '' }}" 
                               href="{{ route('admin.subscriptions.index') }}">
                                <i class="fas fa-credit-card"></i> Subscriptions
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ Request::routeIs('admin.payments.*') ? 'active' : '' }}" 
                               href="{{ route('admin.payments.index') }}">
                                <i class="fas fa-money-bill"></i> Payments
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ Request::routeIs('admin.reports.*') ? 'active' : '' }}" 
                               href="{{ route('admin.reports.index') }}">
                                <i class="fas fa-chart-bar"></i> Reports
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ Request::routeIs('admin.settings.*') ? 'active' : '' }}" 
                               href="{{ route('admin.settings.index') }}">
                                <i class="fas fa-cog"></i> Settings
                            </a>
                        </li>
                    </ul>
                    
                    <hr class="my-3" style="border-color: #495057;">
                    
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link" href="#" onclick="refreshData()">
                                <i class="fas fa-sync-alt"></i> Refresh Data
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="/" target="_blank">
                                <i class="fas fa-external-link-alt"></i> View Site
                            </a>
                        </li>
                        <li class="nav-item">
                            <form method="POST" action="{{ route('admin.logout') }}" class="d-inline">
                                @csrf
                                <button type="submit" class="nav-link btn btn-link text-start w-100" 
                                        onclick="return confirm('Are you sure you want to logout?')">
                                    <i class="fas fa-sign-out-alt"></i> Logout
                                </button>
                            </form>
                        </li>
                    </ul>
                    
                    @if(session('admin_username'))
                    <div class="mt-3 pt-3 border-top" style="border-color: #495057 !important;">
                        <small class="text-muted d-block">Logged in as:</small>
                        <strong class="text-white">{{ session('admin_username') }}</strong>
                    </div>
                    @endif
                </div>
            </nav>

            <!-- Main content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="content-wrapper">
                    <!-- Page Header -->
                    <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                        <h1 class="h2">@yield('page-title', 'Dashboard')</h1>
                        <div class="btn-toolbar mb-2 mb-md-0">
                            @yield('page-actions')
                        </div>
                    </div>

                    <!-- Alerts -->
                    @if(session('success'))
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            {{ session('success') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    @endif

                    @if(session('error'))
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            {{ session('error') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    @endif

                    <!-- Page Content -->
                    @yield('content')
                </div>
            </main>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Auto-refresh functionality
        function refreshData() {
            location.reload();
        }
        
        // Auto-refresh every 30 seconds for dashboard
        @if(Request::routeIs('admin.dashboard'))
        setInterval(function() {
            // Only refresh if user is active (not idle)
            if (document.hasFocus()) {
                // You can implement AJAX refresh here instead of full page reload
                console.log('Auto-refresh triggered');
            }
        }, 30000);
        @endif
        
        // Format numbers with commas
        function formatNumber(num) {
            return num.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ",");
        }
        
        // Update relative timestamps
        function updateTimeAgo() {
            document.querySelectorAll('[data-time]').forEach(function(element) {
                const time = new Date(element.getAttribute('data-time'));
                const now = new Date();
                const diff = now - time;
                const minutes = Math.floor(diff / 60000);
                
                if (minutes < 1) {
                    element.textContent = 'Just now';
                } else if (minutes < 60) {
                    element.textContent = minutes + ' minutes ago';
                } else if (minutes < 1440) {
                    element.textContent = Math.floor(minutes / 60) + ' hours ago';
                } else {
                    element.textContent = Math.floor(minutes / 1440) + ' days ago';
                }
            });
        }
        
        // Update timestamps every minute
        setInterval(updateTimeAgo, 60000);
        updateTimeAgo(); // Initial call
    </script>
    
    @stack('scripts')
</body>
</html>