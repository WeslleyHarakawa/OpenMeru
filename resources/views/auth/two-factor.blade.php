@extends('auth.layout')

@section('page', 'two-factor')

@section('card')
  @include('partials.logo', ['class' => ''])
  <h1 class="auth-title" data-i18n="twoFactorTitle">{{ __('twoFactorTitle') }}</h1>
  <p class="auth-lead" data-i18n="twoFactorLead">{{ __('twoFactorLead') }}</p>
  <form id="twoFactorForm" class="stack" novalidate>
    <label class="field">
      <i class="bi bi-shield-lock"></i>
      <input name="code" inputmode="numeric" autocomplete="one-time-code" autofocus data-i18n-ph="twoFactorCodePh" placeholder="{{ __('twoFactorCodePh') }}" required>
    </label>
    <p id="formError" class="form-error" role="alert"></p>
    <button class="btn-go" type="submit"><span data-i18n="twoFactorVerify">{{ __('twoFactorVerify') }}</span> <i class="bi bi-arrow-right"></i></button>
    <p class="hint" style="text-align:center;margin:6px 0 0" data-i18n="twoFactorRecoveryHint">{{ __('twoFactorRecoveryHint') }}</p>
  </form>
  {{-- Outside the code form: a browser drops a form written inside another, and the button did nothing. --}}
  <form method="POST" action="{{ url('/logout') }}" style="text-align:center;margin-top:10px">
    @csrf
    <button class="forgot" type="submit" style="background:none;border:0;cursor:pointer" data-i18n="signOut">{{ __('signOut') }}</button>
  </form>
@endsection
