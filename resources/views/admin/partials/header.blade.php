<header class="header">
    <div class="header-title">@yield('header', 'Dashboard')</div>
    <div class="header-actions">
        <span class="user-name">{{ auth()->user()->name ?? 'Admin' }}</span>
        <form action="{{ route('admin.logout') }}" method="POST">
            @csrf
            <button type="submit" class="btn btn-danger">Logout</button>
        </form>
    </div>
</header>
