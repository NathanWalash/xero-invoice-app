@php($title = 'Home')
@include('layouts.app', [
    'title' => $title,
    'slot' => view('partials.home-content', ['isConnected' => $isConnected])
])

