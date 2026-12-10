<nav class="admin-nav">
    <b>Admin</b>
    <a href="{{ route('admin.dashboard') }}" @class(['active' => request()->routeIs('admin.dashboard')])>Dashboard</a>
    <a href="{{ route('admin.users') }}" @class(['active' => request()->routeIs('admin.users')])>Players</a>
</nav>
