<!doctype html>
<html class="{{ $themeMode }}" lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ $appDirection }}">

<meta name="csrf-token" content="{{ csrf_token() }}">

@include('layouts.head')

<body class="arz-pos">
	<!-- Page Loader -->
	@include('layouts.page-loader')

	<!--wrapper-->
	<div class="wrapper">
		@yield('content')
	</div>
	<!--end wrapper-->


	{{-- @include('layouts.search') --}}

	{{-- @include('layouts.switcher') --}}

	@include('layouts.script')

</body>

</html>
