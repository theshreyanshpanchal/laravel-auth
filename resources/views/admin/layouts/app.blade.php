<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Admin Panel')</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif; background: #f1f5f9; color: #1e293b; }
        .layout { display: flex; min-height: 100vh; }
        .sidebar { width: 240px; background: #0f172a; color: #e2e8f0; padding: 1.5rem 0; flex-shrink: 0; }
        .sidebar-brand { padding: 0 1.5rem 1.5rem; font-size: 1.125rem; font-weight: 700; color: #fff; border-bottom: 1px solid #1e293b; margin-bottom: 1rem; }
        .sidebar-nav a { display: block; padding: .75rem 1.5rem; color: #cbd5e1; text-decoration: none; transition: background .15s; }
        .sidebar-nav a:hover, .sidebar-nav a.active { background: #1e293b; color: #fff; }
        .main { flex: 1; display: flex; flex-direction: column; }
        .header { background: #fff; border-bottom: 1px solid #e2e8f0; padding: 1rem 1.5rem; display: flex; justify-content: space-between; align-items: center; }
        .header-title { font-size: 1.125rem; font-weight: 600; }
        .header-actions { display: flex; gap: .75rem; align-items: center; }
        .content { padding: 1.5rem; flex: 1; }
        .card { background: #fff; border-radius: .5rem; border: 1px solid #e2e8f0; padding: 1.5rem; }
        .btn { display: inline-block; padding: .5rem 1rem; border-radius: .375rem; font-size: .875rem; font-weight: 500; text-decoration: none; border: none; cursor: pointer; }
        .btn-primary { background: #2563eb; color: #fff; }
        .btn-primary:hover { background: #1d4ed8; }
        .btn-secondary { background: #e2e8f0; color: #334155; }
        .btn-secondary:hover { background: #cbd5e1; }
        .btn-danger { background: #dc2626; color: #fff; }
        .alert { padding: .75rem 1rem; border-radius: .375rem; margin-bottom: 1rem; font-size: .875rem; }
        .alert-success { background: #dcfce7; color: #166534; border: 1px solid #bbf7d0; }
        .alert-error { background: #fee2e2; color: #991b1b; border: 1px solid #fecaca; }
        table { width: 100%; border-collapse: collapse; font-size: .875rem; }
        th, td { text-align: left; padding: .75rem 1rem; border-bottom: 1px solid #e2e8f0; }
        th { background: #f8fafc; font-weight: 600; color: #475569; }
        .badge { display: inline-block; padding: .125rem .5rem; border-radius: 9999px; font-size: .75rem; font-weight: 500; }
        .badge-success { background: #dcfce7; color: #166534; }
        .badge-warning { background: #fef3c7; color: #92400e; }
        .badge-muted { background: #f1f5f9; color: #64748b; }
        .pagination { display: flex; gap: .5rem; margin-top: 1rem; list-style: none; }
        .pagination a, .pagination span { padding: .375rem .75rem; border: 1px solid #e2e8f0; border-radius: .375rem; text-decoration: none; color: #334155; font-size: .875rem; }
        .pagination .active span { background: #2563eb; color: #fff; border-color: #2563eb; }
        .form-group { margin-bottom: 1rem; }
        .form-group label { display: block; font-size: .875rem; font-weight: 500; margin-bottom: .375rem; color: #374151; }
        .form-control { width: 100%; padding: .5rem .75rem; border: 1px solid #d1d5db; border-radius: .375rem; font-size: .875rem; }
        .form-control:focus { outline: none; border-color: #2563eb; box-shadow: 0 0 0 3px rgba(37,99,235,.1); }
        .text-muted { color: #64748b; font-size: .875rem; }
        .user-name { font-size: .875rem; color: #64748b; }
    </style>
</head>
<body>
    <div class="layout">
        @include('laravel-auth::admin.partials.sidebar')

        <div class="main">
            @include('laravel-auth::admin.partials.header')

            <div class="content">
                @if (session('status'))
                    <div class="alert alert-success">{{ session('status') }}</div>
                @endif

                @if ($errors->any())
                    <div class="alert alert-error">
                        @foreach ($errors->all() as $error)
                            <div>{{ $error }}</div>
                        @endforeach
                    </div>
                @endif

                @yield('content')
            </div>
        </div>
    </div>
</body>
</html>
