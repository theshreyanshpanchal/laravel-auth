@extends('laravel-auth::admin.layouts.app')

@section('title', 'Dashboard')
@section('header', 'Dashboard')

@section('content')
    <div class="card">
        <h2 style="font-size:1.125rem;margin-bottom:.5rem;">Welcome, {{ auth()->user()->name }}</h2>
        <p class="text-muted">Use the sidebar to browse registered users or change your password.</p>
    </div>
@endsection
