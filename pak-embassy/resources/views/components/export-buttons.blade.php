{{-- Export buttons for a listing table. Handled by public/js/table-export.js.
     url:       listing endpoint, when it is not the current page
     params:    extra query parameters the endpoint needs
     inputs:    ids of other filter inputs sent as query parameters
     onPage:    the table already holds every record, so read it instead of requesting it
     columns:   column names for the file, when they differ from the table on the page
     formats:   format => button label, to offer other buttons than the usual ones --}}
@props([
    'title',
    'filename',
    'url' => null,
    'params' => [],
    'inputs' => [],
    'onPage' => false,
    'csv' => false,
    'columns' => null,
    'formats' => null,
])

@php
    $formats ??= ['excel' => 'Excel', 'pdf' => 'PDF', 'print' => 'Print'] + ($csv ? ['csv' => 'CSV'] : []);
@endphp
<div class="table-export" style="display: contents"
    data-title="{{ $title }}" data-filename="{{ $filename }}" data-url="{{ $url }}"
    data-params="{{ http_build_query($params) }}"
    data-inputs="{{ implode(',', $inputs) }}" data-on-page="{{ $onPage ? 1 : 0 }}"
    @if ($columns) data-columns="{{ json_encode($columns) }}" @endif>
    @foreach ($formats as $format => $label)
        <button type="button" data-export="{{ $format }}"
            {{ $attributes->merge(['class' => 'btn btn-outline-secondary border-2 button-style']) }}>{{ $label }}</button>
    @endforeach
</div>
