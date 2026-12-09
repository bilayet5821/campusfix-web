@extends('layouts.auth')

@section('title', 'Verify Email')

@section('content')
    <div class="auth-form-wrap is-narrow">
        <div class="d-lg-none mb-5"><x-brand /></div>
        <h1 class="auth-heading mb-2">Verify your email</h1>
        <p class="text-muted-cf mb-4">We sent a signed verification link to <strong>{{ auth()->user()->email }}</strong>. Open it before accessing CampusFix.</p>

        @if (session('status'))<x-alert type="success">{{ session('status') }}</x-alert>@endif
        @if ($errors->any())<x-alert type="danger">{{ $errors->first() }}</x-alert>@endif

        <div class="auth-card">
            <p class="small text-muted-cf">The link is time-limited. If it has expired or did not arrive, request another one below.</p>
            <form method="POST" action="{{ route('verification.send') }}">@csrf<button class="btn btn-primary w-100" type="submit">Resend verification email</button></form>
            <form method="POST" action="{{ route('logout') }}" class="mt-3">@csrf<button class="btn btn-outline-primary w-100" type="submit">Sign out</button></form>
        </div>
    </div>
@endsection
