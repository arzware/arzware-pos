<!DOCTYPE html>
<html class="{{ $themeMode ?? 'light-theme' }}" lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ $appDirection }}">
    @include('layouts.head')

    <body class="arz-guest">
        @yield('container')

        @include('layouts.script')
    </body>


</html>
