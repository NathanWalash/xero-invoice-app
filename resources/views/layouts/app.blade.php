<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? 'App' }}</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@picocss/pico@2/css/pico.min.css">
    <style>
        body { max-width: 1100px; margin: 2rem auto; }
        .right { text-align: right; }
        .muted { color: #6b7280; }
        nav ul { align-items: center; }
        .badge { background: #e5e7eb; border-radius: 9999px; padding: 0.1rem 0.6rem; font-size: 0.8rem; }
        .container { margin-top: 1rem; }
    </style>
</head>
<body>

<nav>
    <ul>
        <li><strong>Xero Insights Demo</strong></li>
    </ul>
    <ul>
        <li><a href="{{ route('home') }}">Home</a></li>
        @if (session()->has('xero.access_token') && session()->has('xero.tenant_id'))
            <li><a href="{{ route('xero.invoices') }}">Invoices</a></li>
            <li><a href="{{ route('rfm.index') }}">RFM</a></li>
            <li><a href="{{ route('xero.debug') }}">Xero Debug</a></li>
            <li><span style="border:1px solid #d1d5db; padding:0.15rem 0.5rem; border-radius:9999px; font-size:0.85rem;">Connected</span></li>
        @else
            <li><a href="{{ route('xero.connect') }}" role="button">Connect to Xero</a></li>
        @endif
    </ul>
</nav>

<div class="container">
    @if (session('status'))
        <article>{{ session('status') }}</article>
    @endif
    @if (session('xero_error'))
        <article style="border-color:#ef4444; color:#991b1b;">{{ session('xero_error') }}</article>
    @endif

    {!! $slot ?? '' !!}
</div>

</body>
</html>

