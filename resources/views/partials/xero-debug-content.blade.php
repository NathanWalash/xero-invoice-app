<h2>Xero Debug</h2>

<article>
    <header><strong>Connection</strong></header>
    <p>Tenant ID: <code>{{ $tenantId }}</code></p>
    @if($expiresAt)
        @php($tz = \Carbon\CarbonTimeZone::createFromHourOffset((int) ((int) date('Z') / 3600)))
        @php($label = date('T'))
        @php($expGmt = \Carbon\Carbon::createFromTimestampUTC($expiresAt)->setTimezone($tz))
        @php($nowGmt = \Carbon\Carbon::now($tz))
        @php($status = $nowGmt->lessThan($expGmt) ? 'Valid for ' . $nowGmt->diffForHumans($expGmt, ['parts'=>2,'short'=>true,'syntax'=>\Carbon\CarbonInterface::DIFF_ABSOLUTE]) : 'Expired ' . $expGmt->diffForHumans($nowGmt, ['parts'=>2,'short'=>true,'syntax'=>\Carbon\CarbonInterface::DIFF_ABSOLUTE]) . ' ago')
        <p>
            Current time ({{ $label }}): <code>{{ $nowGmt->format('Y-m-d H:i:s') }}</code><br>
            Token expires at ({{ $label }}): <code>{{ $expGmt->format('Y-m-d H:i:s') }}</code><br>
            <span class="muted">{{ $status }}</span>
        </p>
    @else
        <p>Token expires at: <code>n/a</code></p>
    @endif
    <p>Scopes: <code>{{ $scopes }}</code></p>
</article>

<article>
    <header><strong>Disconnect</strong></header>
    <form action="{{ route('xero.disconnect') }}" method="post">
        @csrf
        <button type="submit" class="contrast">Disconnect</button>
    </form>
    <small class="muted">Use Invoices to browse live API data with filters. Use RFM to compute from locally imported data. The import controls live on the RFM page.</small>
</article>

