@extends('layouts.app')

@section('title', __('messages.ui.reset_password_title'))

@section('content')
<div class="container-narrow mx-auto">
    <div class="text-center mb-4">
        <div class="section-kicker mb-2">{{ __('messages.ui.reset_password_title') }}</div>
        <h1 class="display-6 fw-bold">{{ __('messages.ui.reset_password_heading') }}</h1>
    </div>

    <form method="POST" action="{{ route('password.update', $token) }}" class="app-card p-3 p-md-5">
        @csrf
        <div class="mb-3">
            <label class="form-label" for="reset-email">{{ __('messages.ui.email') }}</label>
            <input class="form-control" id="reset-email" type="email" name="email" value="{{ old('email', $email) }}" autocomplete="email" required>
        </div>
        <div class="mb-3">
            <label class="form-label" for="reset-password">{{ __('messages.ui.password') }}</label>
            <input class="form-control" id="reset-password" type="password" name="password" autocomplete="new-password" required>
        </div>
        <div class="mb-4">
            <label class="form-label" for="reset-password-confirmation">{{ __('messages.ui.confirm_password') }}</label>
            <input class="form-control" id="reset-password-confirmation" type="password" name="password_confirmation" autocomplete="new-password" required>
        </div>
        <button class="btn btn-success btn-custom w-100 py-2">{{ __('messages.ui.reset_password_button') }}</button>
    </form>
</div>
@endsection
