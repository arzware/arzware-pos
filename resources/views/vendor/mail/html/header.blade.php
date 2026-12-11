@props(['url'])
<tr>
<td class="header">
<a href="{{ $url }}" style="display: inline-block;">
@if (in_array(trim($slot), ['Laravel', 'DeltaApp'], true))
{{ app('company')['name'] }}
@else
{{ $slot }}
@endif
</a>
</td>
</tr>
