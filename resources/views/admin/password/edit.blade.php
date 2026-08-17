@extends('laravel-auth::admin.layouts.app')

@section('title', 'Change Password')
@section('header', 'Change Password')

@section('content')
    <div class="card" style="max-width:480px;">
        @if (auth()->user()?->must_change_password)
            <p class="text-muted" style="margin-bottom:1rem;">You must change the default development password before using the admin panel.</p>
        @endif

        <form method="POST" action="{{ route('admin.password.update') }}">
            @csrf
            @method('PUT')

            <div class="form-group">
                <label for="current_password">Current Password</label>
                <input id="current_password" type="password" name="current_password" class="form-control" required>
            </div>

            <div class="form-group">
                <label for="password">New Password</label>
                <input id="password" type="password" name="password" class="form-control" required>
            </div>

            <div class="form-group">
                <label for="password_confirmation">Confirm New Password</label>
                <input id="password_confirmation" type="password" name="password_confirmation" class="form-control" required>
            </div>

            <button type="submit" class="btn btn-primary">Update Password</button>
        </form>
    </div>
@endsection
