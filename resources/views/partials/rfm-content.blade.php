<h2>RFM Scores</h2>
<p class="muted">Window: {{ $window_start }} to {{ $window_end }}</p>

<form action="{{ route('xero.import12m') }}" method="post" style="margin-bottom:1rem;">
    @csrf
    <fieldset role="group">
        <label><strong>Resync DB (last 12 months)</strong></label>
        <input type="hidden" name="redirect" value="rfm">
        <button type="submit">Resync DB & Refresh RFM</button>
    </fieldset>
    <small class="muted">Imports all invoices (all statuses) from the last 12 months and replaces the local snapshot. RFM uses this DB snapshot.</small>
</form>

@php($statuses = request()->input('statuses', ['AUTHORISED','PAID']))
@php($allStatuses = ['AUTHORISED','PAID','DRAFT','SUBMITTED','VOIDED'])

<article>
    <header><strong>RFM filters</strong></header>
    <p class="muted" style="margin:0 0 .5rem 0;">Included: {{ implode(', ', $statuses) }}</p>

    <details>
        <summary>Change filters</summary>
        <form method="get" action="{{ route('rfm.index') }}" style="margin-top:.5rem;">
            @foreach($allStatuses as $s)
                <label style="display:inline-block;margin-right:.75rem;">
                    <input type="checkbox" name="statuses[]" value="{{ $s }}" {{ in_array($s, $statuses) ? 'checked' : '' }}> {{ $s }}
                </label>
            @endforeach
            <div style="margin-top:.5rem;">
                <button type="submit">Apply</button>
            </div>
        </form>
    </details>
</article>

<table>
    <thead>
    <tr>
        <th>Client</th>
        <th>Last Invoice</th>
        <th class="right">Total 12m</th>
        <th class="right">R</th>
        <th class="right">F</th>
        <th class="right">M</th>
        <th class="right">RFM</th>
    </tr>
    </thead>
    <tbody>
    @foreach($rows as $row)
        <tr>
            <td>{{ $row['client']->name }}</td>
            <td>{{ optional($row['last_invoice_date'])->format('Y-m-d') }}</td>
            <td class="right">{{ number_format($row['total_12m'], 2) }}</td>
            <td class="right">{{ $row['recency'] }}</td>
            <td class="right">{{ $row['frequency'] }}</td>
            <td class="right">{{ $row['monetary'] }}</td>
            <td class="right"><strong>{{ $row['rfm'] }}</strong></td>
        </tr>
    @endforeach
    </tbody>
    </table>

