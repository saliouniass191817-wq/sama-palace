@extends('layouts.app')

@section('title', __('messages.ui.forgot_password_title'))

@section('content')
<div class="container-narrow mx-auto">
    <div class="text-center mb-4">
        <div class="section-kicker mb-2">{{ __('messages.ui.forgot_password_title') }}</div>
        <h1 class="display-6 fw-bold">{{ __('messages.ui.forgot_password_heading') }}</h1>
        <p class="text-muted-soft mb-0">{{ __('messages.ui.forgot_password_description') }}</p>
    </div>

    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif

    <form method="POST" action="{{ route('password.email') }}" class="app-card p-3 p-md-5">
        @csrf
        <div class="mb-3">
            <label class="form-label" for="forgot-email">{{ __('messages.ui.email') }}</label>
            <input class="form-control" id="forgot-email" type="email" name="email" value="{{ old('email') }}" autocomplete="email" required autofocus>
        </div>
        <button class="btn btn-success btn-custom w-100 py-2">{{ __('messages.ui.send_reset_link') }}</button>
    </form>
</div>
@endsection
