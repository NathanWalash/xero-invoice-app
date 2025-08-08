<?php

namespace App\Http\Controllers;

use App\Services\XeroService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use XeroAPI\XeroPHP\Api\AccountingApi;

class XeroController extends Controller
{
    public function __construct(private readonly XeroService $xeroService)
    {
    }

    public function index(Request $request): View
    {
        $isConnected = Session::has('xero.access_token') && Session::has('xero.tenant_id');
        return view('xero', [
            'isConnected' => $isConnected,
        ]);
    }

    public function connect(Request $request): RedirectResponse
    {
        [$authUrl, $state, $codeVerifier] = $this->xeroService->buildAuthorizationUrl();

        Session::put('xero.oauth_state', $state);
        Session::put('xero.code_verifier', $codeVerifier);

        return redirect()->away($authUrl);
    }

    public function callback(Request $request): RedirectResponse
    {
        $state = $request->query('state');
        $code = $request->query('code');

        if (!$state || !$code) {
            return redirect()->route('home')->with('xero_error', 'Missing state or code.');
        }

        $expectedState = Session::pull('xero.oauth_state');
        $codeVerifier = Session::pull('xero.code_verifier');

        if (!$expectedState || $state !== $expectedState) {
            return redirect()->route('home')->with('xero_error', 'Invalid OAuth state.');
        }

        try {
            $tokenSet = $this->xeroService->exchangeCodeForTokens($code, $codeVerifier);
            // Get tenants and pick the first (single org assumption)
            $tenant = $this->xeroService->getFirstTenant($tokenSet['access_token']);

            Session::put('xero.access_token', $tokenSet['access_token']);
            Session::put('xero.refresh_token', $tokenSet['refresh_token'] ?? null);
            Session::put('xero.expires_at', $tokenSet['expires_at']);
            Session::put('xero.id_token', $tokenSet['id_token'] ?? null);
            Session::put('xero.tenant_id', $tenant['tenantId']);

            return redirect()->route('xero.invoices');
        } catch (\GuzzleHttp\Exception\RequestException $e) {
            $message = $e->getMessage();
            if ($e->hasResponse()) {
                $message .= ' | Response: ' . (string) $e->getResponse()->getBody();
            }
            Log::error('Xero OAuth callback HTTP error: ' . $message, ['exception' => $e]);
            return redirect()->route('home')->with('xero_error', 'OAuth HTTP error: ' . $e->getMessage());
        } catch (\Throwable $e) {
            Log::error('Xero OAuth callback error: ' . $e->getMessage(), ['exception' => $e]);
            return redirect()->route('home')->with('xero_error', 'OAuth error: ' . $e->getMessage());
        }
    }

    public function invoices(Request $request): View|RedirectResponse
    {
        try {
            $this->xeroService->ensureAccessToken();
            $accessToken = Session::get('xero.access_token');
            $tenantId = Session::get('xero.tenant_id');
            if (!$accessToken || !$tenantId) {
                return redirect()->route('home')->with('xero_error', 'Not connected to Xero.');
            }

            $api = $this->xeroService->buildAccountingApi($accessToken);

            // Keep it small for demo: last 20 by Date desc
            $where = null;
            $order = 'Date DESC';
            $page = 1;
            $includeArchived = false;
            $createdByMyApp = null;
            $unitdp = null;

            $result = $api->getInvoices(
                $tenantId,
                null, // if_modified_since
                $where,
                $order,
                null, // ids
                null, // invoice_numbers
                null, // contact_ids
                null, // statuses
                $page,
                $includeArchived,
                $createdByMyApp,
                $unitdp
            );

            $invoices = $result->getInvoices();

            return view('xero', [
                'isConnected' => true,
                'invoices' => $invoices,
            ]);
        } catch (\Throwable $e) {
            Log::error('Xero invoices error: ' . $e->getMessage(), ['exception' => $e]);
            return view('xero', [
                'isConnected' => Session::has('xero.access_token'),
                'invoices' => [],
                'error' => $e->getMessage(),
            ]);
        }
    }
}

