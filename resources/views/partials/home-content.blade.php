<h2>Welcome</h2>

@if (!$isConnected)
    <p>Connect your Xero organisation to import invoices and view insights.</p>
    <a href="{{ route('xero.connect') }}" role="button">Connect to Xero</a>
@else
    <article>
        <header>
            <strong>Next steps</strong>
        </header>
        <p class="muted">Choose where to go:</p>
        <div role="group">
            <a href="{{ route('xero.invoices') }}" role="button">Invoices</a>
            <a href="{{ route('rfm.index') }}" role="button" class="secondary">RFM</a>
            <a href="{{ route('xero.debug') }}" role="button" class="contrast">Xero Debug</a>
        </div>
        <footer class="muted" style="margin-top:0.5rem;">Debug shows connection info and lets you disconnect. Import controls live on the RFM page.</footer>
    </article>
@endif

