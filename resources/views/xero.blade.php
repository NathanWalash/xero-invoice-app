@php($title = 'Invoices')
@include('layouts.app', [
    'title' => $title,
    'slot' => view('partials.invoices-content', ['isConnected' => $isConnected ?? false, 'invoices' => $invoices ?? [], 'error' => $error ?? null])
])

