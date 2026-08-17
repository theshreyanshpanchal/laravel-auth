@extends('laravel-auth::admin.layouts.app')

@section('title', 'Users')
@section('header', 'Registered Users')

@section('content')
    <div class="card">
        <table>
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Verified</th>
                    <th>Last Login</th>
                    <th>Registered</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($users as $user)
                    <tr>
                        <td>{{ $user->name }}</td>
                        <td>{{ $user->email }}</td>
                        <td>
                            @if ($user->email_verified_at)
                                <span class="badge badge-success">Verified</span>
                            @else
                                <span class="badge badge-warning">Pending</span>
                            @endif
                        </td>
                        <td>{{ $user->last_login_at?->format('M j, Y g:i A') ?? '—' }}</td>
                        <td>{{ $user->created_at?->format('M j, Y') ?? '—' }}</td>
                        <td>
                            @if ($user->trashed())
                                <span class="badge badge-muted">Deleted</span>
                            @else
                                <span class="badge badge-success">Active</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-muted">No users found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        @if ($users->hasPages())
            {{ $users->links() }}
        @endif
    </div>
@endsection
