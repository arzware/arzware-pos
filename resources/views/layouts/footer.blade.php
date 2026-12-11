<!--start overlay-->
<div class="overlay toggle-icon"></div>
<!--end overlay-->
<!--Start Back To Top Button-->
  <a href="javaScript:;" class="back-to-top" aria-label="Back to top"><i class='bx bxs-up-arrow-alt' aria-hidden="true"></i></a>
<!--End Back To Top Button-->
@php($arzVersion = getAppVersion())
<footer class="page-footer">
    {{-- $footerText is set by an administrator in Settings → App Settings --}}
    <p class="mb-0">{!! $footerText !!}@if(!empty($arzVersion)) · v{{ $arzVersion }}@endif</p>
</footer>
