@extends('layouts.auth')

@section('title', 'Registration Status')

@section('content')
    <div class="auth-form-wrap is-narrow">
        <div class="d-lg-none mb-5"><x-brand /></div>
        <h1 class="auth-heading mb-2">Registration status</h1>
        @if (session('status'))<x-alert type="success">{{ session('status') }}</x-alert>@endif

        <div class="auth-card">
            @if ($user->isRegistrationPending())
                <x-alert type="warning" title="Administrator approval pending">Your {{ $user->roleLabel() }} request is waiting for review. No role permissions are enabled until an Administrator approves it.</x-alert>
            @else
                <x-alert type="danger" title="Registration not approved">This registration was rejected or is inactive. Contact a CampusFix Administrator if you believe this is an error.</x-alert>
            @endif
            <dl class="row small mb-4">
                <dt class="col-4">Name</dt><dd class="col-8">{{ $user->name }}</dd>
                <dt class="col-4">Email</dt><dd class="col-8">{{ $user->email }}</dd>
                <dt class="col-4">Account type</dt><dd class="col-8">{{ $user->roleLabel() }}</dd>
            </dl>
            <form method="POST" action="{{ route('logout') }}">@csrf<button class="btn btn-outline-primary w-100" type="submit">Sign out</button></form>
        </div>
    </div>
@endsection
