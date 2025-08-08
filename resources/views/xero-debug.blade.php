@php($title = 'Xero Debug')
@include('layouts.app', [
    'title' => $title,
    'slot' => view('partials.xero-debug-content', compact('tenantId','expiresAt','scopes'))
])

