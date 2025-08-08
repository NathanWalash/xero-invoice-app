<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Xero Invoices Demo</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@picocss/pico@2/css/pico.min.css">
    <style>
        body { max-width: 1100px; margin: 2rem auto; }
        table { width: 100%; }
        .muted { color: #666; font-size: 0.9rem; }
        .error { color: #b91c1c; margin: 1rem 0; }
    </style>
</head>
<body>
<main>
    <h2>Xero Invoices Demo</h2>

    @if (session('xero_error'))
        <p class="error">{{ session('xero_error') }}</p>
    @endif
    @isset($error)
        <p class="error">{{ $error }}</p>
    @endisset

    @if (empty($isConnected))
        <a href="{{ route('xero.connect') }}" role="button">Connect to Xero</a>
    @else
        <div class="muted">Connected to Xero. <a href="{{ route('xero.invoices') }}">Reload invoices</a></div>

        @php($rows = $invoices ?? [])
        @if (count($rows) === 0)
            <p>No invoices found.</p>
        @else
            <table>
                <thead>
                <tr>
                    <th>Invoice #</th>
                    <th>Contact</th>
                    <th>Date</th>
                    <th>Due</th>
                    <th>Status</th>
                    <th style="text-align:right;">Total</th>
                </tr>
                </thead>
                <tbody>
                @foreach($rows as $inv)
                    <tr>
                        <td>{{ $inv->getInvoiceNumber() }}</td>
                        <td>{{ optional($inv->getContact())->getName() }}</td>
                        <td>{{ optional($inv->getDateAsDate())->format('Y-m-d') }}</td>
                        <td>{{ optional($inv->getDueDateAsDate())->format('Y-m-d') }}</td>
                        <td>{{ $inv->getStatus() }}</td>
                        <td style="text-align:right;">{{ number_format($inv->getTotal(), 2) }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        @endif
    @endif
</main>
</body>
</html>

