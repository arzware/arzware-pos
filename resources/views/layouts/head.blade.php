<head>
	<!-- Required meta tags -->
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	@php
		$arzProductName = config('arzware.product_name', 'Arzware POS');
		$arzSiteName = (app()->bound('site') && !empty(app('site')['name'])) ? app('site')['name'] : $arzProductName;
	@endphp
	<meta name="application-name" content="{{ $arzSiteName }}">
	<meta name="theme-color" content="#0f2427">
	<!--favicon-->
	<link rel="icon" href='{{ url("/fevicon/" . $fevicon) }}' type="image/png" />
	<link rel="apple-touch-icon" href="{{ asset(config('arzware.assets.apple_touch_icon')) }}">
	<!--plugins-->
	<link href="{{ versionedAsset('assets/plugins/vectormap/jquery-jvectormap-2.0.2.css') }}" rel="stylesheet" />
	<link href="{{ versionedAsset('assets/plugins/simplebar/css/simplebar.css') }}" rel="stylesheet" />
	<link href="{{ versionedAsset('assets/plugins/perfect-scrollbar/css/perfect-scrollbar.css') }}" rel="stylesheet" />
	<link href="{{ versionedAsset('assets/plugins/metismenu/css/metisMenu.min.css') }}" rel="stylesheet" />
	<!-- Select2 -->
	<link rel="stylesheet" href="{{ versionedAsset('custom/libraries/select2-theme/select2-4.1.0-rc.0/dist/css/select2.min.css') }}">
	<link rel="stylesheet" href="{{ versionedAsset('custom/libraries/select2-theme/select2-bootstrap-5-theme-1.3.0/dist/select2-bootstrap-5-theme.min.css') }}">
	<!-- loader-->
	<script src="{{ versionedAsset('assets/js/pace.min.js') }}"></script>
	<link href="{{ versionedAsset('assets/css/pace.min.css') }}" rel="stylesheet" />
	<!-- Bootstrap CSS -->
	@if($appDirection=='ltr')
	<link href="{{ versionedAsset('assets/css/bootstrap.min.css') }}" rel="stylesheet">
	<link href="{{ versionedAsset('assets/css/bootstrap-extended.css') }}" rel="stylesheet">
	<link href="{{ versionedAsset('assets/css/app.css') }}" rel="stylesheet">
	@else
	<link href="{{ versionedAsset('assets/rtl/css/bootstrap.min.css') }}" rel="stylesheet">
	<link href="{{ versionedAsset('assets/rtl/css/bootstrap-extended.css') }}" rel="stylesheet">
	<link href="{{ versionedAsset('assets/rtl/css/app.css') }}" rel="stylesheet">
	@endif
	<!-- Arzware typefaces (self-hosted: no external font requests) -->
	<link rel="preload" href="{{ asset('arzware/fonts/dm-sans-latin-wght-normal.woff2') }}" as="font" type="font/woff2" crossorigin>
	<link href="{{ versionedAsset('arzware/css/arzware-fonts.css') }}" rel="stylesheet">
	<link href="{{ versionedAsset('assets/css/icons.css') }}" rel="stylesheet">
	<!-- Notification Toast -->
	<link rel="stylesheet" href="{{ versionedAsset('custom/libraries/iziToast/dist/css/iziToast.min.css') }}">
	<!-- Date & Time Picker -->
	<link rel="stylesheet" href="{{ versionedAsset('custom/libraries/flatpickr/flatpickr.min.css') }}">
	<!-- Autocomplete -->
	<link href="{{ versionedAsset('assets/plugins/jquery-ui/jquery-ui.css') }}" rel="stylesheet" />
	<!-- Theme Style CSS -->
	<link rel="stylesheet" href="{{ versionedAsset('assets/css/dark-theme.css') }}" />
	<link rel="stylesheet" href="{{ versionedAsset('assets/css/semi-dark.css') }}" />
	<link rel="stylesheet" href="{{ versionedAsset('assets/css/header-colors.css') }}" />
	<!-- BoxIcon CSS (self-hosted copy of boxicons 2.1.4, MIT) -->
	<link href="{{ versionedAsset('arzware/vendor/boxicons/css/boxicons.min.css') }}" rel="stylesheet">
	<!-- Flags CSS -->
	<link rel="stylesheet" href="{{ versionedAsset('custom/libraries/flag-icons-main/css/flag-icons.min.css') }}">
	<!-- Custom CSS -->
	<link rel="stylesheet" href="{{ versionedAsset('custom/css/custom.css') }}">
	@yield('css')
	<!-- Arzware design system: tokens, then the theme layer. Always last. -->
	<link rel="stylesheet" href="{{ versionedAsset('arzware/css/arzware-tokens.css') }}">
	<link rel="stylesheet" href="{{ versionedAsset('arzware/css/arzware-theme.css') }}">
	<title>@hasSection('title')@yield('title') · @endif{{ $arzSiteName }}</title>

	@if(config('arzware.allow_color_overrides') && !empty($custom))
	{{-- Legacy colour overrides (Settings → Customize). Light theme only. --}}
	<style>
		html:not(.dark-theme) .card-header { @if(!empty($custom['card_header_color'])) background-color: {{ $custom['card_header_color'] }}; @endif }
		html:not(.dark-theme) .card { @if(!empty($custom['card_border_color'])) border-color: {{ $custom['card_border_color'] }}; @endif }
		@if(!empty($custom['heading_color']))
		html:not(.dark-theme) :is(h1, h2, h3, h4, h5, h6, .heading) { color: {{ $custom['heading_color'] }} !important; }
		@endif
	</style>
	@endif
</head>
