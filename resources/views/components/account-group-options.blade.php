@php
    if (! function_exists('arzAccountGroupOptions')) {
    function arzAccountGroupOptions($group, $indent = 0) {
        echo '<option value="' . $group->id . '">' . str_repeat('&nbsp;', $indent * 4) . $group->name . '</option>';
        if ($group->children->isNotEmpty()) {
            foreach ($group->children as $child) {
                arzAccountGroupOptions($child, $indent + 1);
            }
        }
    }
    }
    @endphp