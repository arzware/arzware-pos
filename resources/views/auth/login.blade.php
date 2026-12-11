@extends('layouts.guest')
@section('title', __('auth.login'))

@section('container')
@php
	$arzSiteName = (app()->bound('site') && !empty(app('site')['name'])) ? app('site')['name'] : config('arzware.product_name');
	$arzHasCustomLogo = app()->bound('site') && !empty(app('site')['colored_logo']);
	$appVersion = getAppVersion();
	$dbVersion = getDatabaseMigrationAppVersion();
	$arzLanguages = \App\Models\Language::whereStatus(1)->select('id', 'name', 'emoji')->get();
@endphp

<main class="arz-auth">

	{{-- Product side: Arzware POS identity --}}
	<section class="arz-auth__brand" aria-labelledby="arz-auth-title">
		<a href="{{ config('arzware.url') }}" target="_blank" rel="noopener" class="d-inline-block" aria-label="Arzware">
			<img src="{{ asset(config('arzware.assets.lockup_on_dark')) }}" class="arz-auth__lockup" alt="Arzware" width="196" height="44">
		</a>

		<div class="arz-auth__statement">
			<span class="arz-auth__eyebrow">{{ config('arzware.product_name') }} · {{ __('app.auth_positioning') }}</span>
			<h2 class="arz-auth__title" id="arz-auth-title">{{ config('arzware.product_slogan') }}</h2>
			<p class="arz-auth__lead">{{ __('app.auth_statement') }}</p>
			<ul class="arz-auth__pillars">
				<li>{{ __('app.auth_pillar_sales') }}</li>
				<li>{{ __('app.auth_pillar_stock') }}</li>
				<li>{{ __('app.auth_pillar_finance') }}</li>
				<li>{{ __('app.auth_pillar_reports') }}</li>
			</ul>
		</div>

		<div class="arz-auth__foot">
			<span>{{ config('arzware.engineered_by') }} · {{ config('arzware.company_slogan') }}</span>
			<a href="{{ config('arzware.url') }}" target="_blank" rel="noopener">arzware.net</a>
		</div>
	</section>

	{{-- Sign-in --}}
	<section class="arz-auth__panel">
		<div class="arz-auth__form">

			@include('layouts.session')

			@if($arzHasCustomLogo)
			<img src="{{ url('/app/getimage/' . app('site')['colored_logo']) }}" class="arz-auth__app-logo" alt="{{ $arzSiteName }}">
			@else
			<img src="{{ asset(config('arzware.assets.mark')) }}" class="arz-auth__app-logo arz-logo-light" alt="" width="43" height="48">
			<img src="{{ asset(config('arzware.assets.mark_on_dark')) }}" class="arz-auth__app-logo arz-logo-dark" alt="" width="43" height="48">
			@endif

			<h1>{{ __('app.auth_welcome') }}</h1>
			<p class="arz-auth__sub">{{ __('auth.login_to_account') }} · {{ $arzSiteName }}</p>

			{{-- method="post" keeps credentials out of the URL if the script fails to load --}}
			<form class="row g-3" id="loginForm" action="{{ route('login') }}" method="post" enctype="multipart/form-data">
				@csrf
				@method('POST')

				<div class="col-12">
					<label for="username" class="form-label">{{ __('app.user_name') }}</label>
					<input type="text" id="username" name="username" class="form-control" required autofocus
						autocomplete="username" autocapitalize="none" spellcheck="false" placeholder="{{ __('app.user_name') }}">
				</div>

				<div class="col-12">
					<label for="password" class="form-label">{{ __('app.password') }}</label>
					<div class="input-group" id="show_hide_password">
						<input type="password" id="password" name="password" class="form-control" required
							autocomplete="current-password" placeholder="{{ __('app.password') }}">
						<a href="javascript:;" class="input-group-text" role="button" aria-label="{{ __('app.password') }}: show / hide"><i class="bx bx-show" aria-hidden="true"></i></a>
					</div>
				</div>

				<div class="col-12 d-grid">
					<button type="submit" class="btn btn-primary">{{ __('app.sign_in') }}</button>
				</div>

				@if($appVersion != $dbVersion)
				<div class="col-12">
					<div class="alert alert-danger mb-0" role="alert">
						<strong>Version mismatch.</strong>
						App {{ $appVersion ?: '—' }} · Database {{ $dbVersion ?: '—' }}. Run the pending migrations before using the system.
					</div>
				</div>
				@endif

				@include('auth.demo-login')
			</form>

			<div class="arz-auth__meta">
				<span>{{ config('arzware.product_name') }}@if($appVersion) · v{{ $appVersion }}@endif</span>
				@if($arzLanguages->count() > 1)
				<nav aria-label="Language" class="d-flex gap-3">
					@foreach($arzLanguages as $language)
					<a href="{{ route('language.switch', ['id' => $language->id]) }}" class="text-decoration-none"><span class="flag-icon {{ $language->emoji }} me-1" aria-hidden="true"></span>{{ $language->name }}</a>
					@endforeach
				</nav>
				@endif
			</div>
		</div>
	</section>

</main>
@endsection

@section('js')
<!-- Login page -->
<script src="{{ versionedAsset('custom/js/login.js') }}"></script>
@if(config('demo.enabled'))
<script src="{{ versionedAsset('custom/js/demo-login.js') }}"></script>
@endif
@endsection
