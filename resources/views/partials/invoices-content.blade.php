<h2>Xero Invoices</h2>

@if (session('xero_error'))
    <article style="border-color:#ef4444; color:#991b1b;">{{ session('xero_error') }}</article>
@endif
@isset($error)
    <article style="border-color:#ef4444; color:#991b1b;">{{ $error }}</article>
@endisset

@if (empty($isConnected))
    <a href="{{ route('xero.connect') }}" role="button">Connect to Xero</a>
@else
    <details open>
        <summary>Filters</summary>
        <form method="get" action="{{ route('xero.invoices') }}">
            @php($sel = ($filters['statuses'] ?? []))
            <fieldset>
                <label><strong>Status</strong></label>
                @foreach(['AUTHORISED','PAID','DRAFT','SUBMITTED','VOIDED'] as $s)
                    <label><input type="checkbox" name="statuses[]" value="{{ $s }}" {{ in_array($s, $sel ?? []) ? 'checked' : '' }}> {{ $s }}</label>
                @endforeach
            </fieldset>
            <label><strong>Start date</strong>
                <input type="date" name="start_date" value="{{ $filters['start_date'] ?? '' }}">
            </label>
            <label><strong>Page</strong>
                <input type="number" name="page" min="1" value="{{ $filters['page'] ?? 1 }}">
            </label>
            <button type="submit">Apply</button>
            <small class="muted">Invoices shown here are fetched live from Xero with the filters above.</small>
        </form>
    </details>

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
                <th class="right">Total</th>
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
                    <td class="right">{{ number_format($inv->getTotal(), 2) }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
        @if(!empty($pagination))
            <p class="muted">Page: {{ $pagination['page'] ?? 1 }} @if(!empty($pagination['page_count'])) of {{ $pagination['page_count'] }} @endif</p>
        @endif
    @endif
@endif

