@php($title = 'RFM Scores')
@include('layouts.app', [
    'title' => $title,
    'slot' => view('partials.rfm-content', compact('rows','window_start','window_end'))
])

