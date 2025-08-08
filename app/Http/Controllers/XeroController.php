<?php

namespace App\Http\Controllers;

use App\Services\XeroService;
use App\Models\Client;
use App\Models\XeroInvoice;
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
        return view('home', [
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

            return redirect()->route('xero.debug');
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

    public function debug(): View|RedirectResponse
    {
        $isConnected = Session::has('xero.access_token') && Session::has('xero.tenant_id');
        if (!$isConnected) {
            return redirect()->route('home')->with('xero_error', 'Not connected to Xero.');
        }

        return view('xero-debug', [
            'tenantId' => Session::get('xero.tenant_id'),
            'expiresAt' => Session::get('xero.expires_at'),
            'scopes' => $this->xeroService->getScopes(),
        ]);
    }

    public function disconnect(): RedirectResponse
    {
        Session::forget([
            'xero.access_token',
            'xero.refresh_token',
            'xero.expires_at',
            'xero.id_token',
            'xero.tenant_id',
        ]);
        return redirect()->route('home')->with('status', 'Disconnected from Xero.');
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

            // Filters
            $statuses = $request->input('statuses');
            if (is_array($statuses) && !empty($statuses)) {
                $statusExpr = '(' . implode(' || ', array_map(fn($s) => 'Status=="' . addslashes($s) . '"', $statuses)) . ')';
            } else {
                $statusExpr = null; // no status filter means all statuses
            }

            // Date filter (start date), default last 12 months
            $start = $request->date('start_date') ?: now()->subMonths(12);
            $start = \Carbon\Carbon::parse($start)->startOfDay();
            $whereDate = sprintf('Date >= DateTime(%d,%d,%d)', $start->year, $start->month, $start->day);

            $where = $whereDate;
            if ($statusExpr) {
                $where .= ' && ' . $statusExpr;
            }

            $order = 'Date DESC';
            $page = max(1, (int) $request->integer('page', 1));
            $includeArchived = false;
            $createdByMyApp = null;
            $unitdp = null;

            $result = $api->getInvoices(
                $tenantId,
                null,
                $where,
                $order,
                null,
                null,
                null,
                null,
                $page,
                $includeArchived,
                $createdByMyApp,
                $unitdp
            );

            $invoices = $result->getInvoices();

            // Best-effort pagination info
            $pagination = null;
            if (method_exists($result, 'getPagination') && $result->getPagination()) {
                $p = $result->getPagination();
                $pagination = [
                    'page' => method_exists($p, 'getPage') ? $p->getPage() : $page,
                    'page_size' => method_exists($p, 'getPageSize') ? $p->getPageSize() : null,
                    'page_count' => method_exists($p, 'getPageCount') ? $p->getPageCount() : null,
                    'item_count' => method_exists($p, 'getItemCount') ? $p->getItemCount() : null,
                ];
            } else {
                $pagination = [ 'page' => $page ];
            }

            return view('xero', [
                'isConnected' => true,
                'invoices' => $invoices,
                'filters' => [
                    'statuses' => $statuses ?? [],
                    'start_date' => $start->toDateString(),
                    'page' => $page,
                ],
                'pagination' => $pagination,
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

    public function importLast12Months(Request $request): RedirectResponse
    {
        // Always import all statuses for last 12 months and replace the local snapshot
        $replace = true;

        try {
            $this->xeroService->ensureAccessToken();
            $accessToken = Session::get('xero.access_token');
            $tenantId = Session::get('xero.tenant_id');
            if (!$accessToken || !$tenantId) {
                return redirect()->route('home')->with('xero_error', 'Not connected to Xero.');
            }

            $api = $this->xeroService->buildAccountingApi($accessToken);

            $start = now()->subMonths(12)->startOfDay();
            $where = sprintf('Date >= DateTime(%d,%d,%d)', $start->year, $start->month, $start->day);

            if ($replace) {
                // Wipe local data in window before reimport
                XeroInvoice::where('invoice_date', '>=', $start->toDateString())->delete();
            }

            $page = 1;
            $totalImported = 0;

            do {
                $result = $api->getInvoices(
                    $tenantId,
                    null,
                    $where,
                    'Date DESC',
                    null,
                    null,
                    null,
                    null,
                    $page,
                    false,
                    null,
                    null
                );

                $invoices = $result->getInvoices();
                $count = is_array($invoices) ? count($invoices) : 0;
                if ($count === 0) {
                    break;
                }

                foreach ($invoices as $inv) {
                    $contact = $inv->getContact();
                    $contactId = (string) $contact->getContactId();
                    $contactName = (string) $contact->getName();
                    $client = Client::firstOrCreate(
                        ['xero_contact_id' => $contactId],
                        ['name' => $contactName]
                    );

                    XeroInvoice::updateOrCreate(
                        ['xero_invoice_id' => (string) $inv->getInvoiceId()],
                        [
                            'client_id' => $client->id,
                            'invoice_number' => $inv->getInvoiceNumber(),
                            'invoice_date' => optional($inv->getDateAsDate())?->format('Y-m-d'),
                            'subtotal' => (float) $inv->getSubTotal(),
                            'status' => $inv->getStatus(),
                            'currency_code' => $inv->getCurrencyCode(),
                        ]
                    );
                    $totalImported++;
                }

                $page++;
                // Safety cap to avoid unbounded loops
                if ($page > 200) {
                    break;
                }
            } while (true);

            $redirect = $request->input('redirect');
            if ($redirect === 'rfm') {
                return redirect()->route('rfm.index')
                    ->with('status', "Resynced local DB for the last 12 months (all statuses). Imported $totalImported invoices.");
            }
            return redirect()->route('xero.debug')
                ->with('status', "Resynced local DB for the last 12 months (all statuses). Imported $totalImported invoices.");
        } catch (\Throwable $e) {
            Log::error('Xero import 12m error: ' . $e->getMessage(), ['exception' => $e]);
            return redirect()->route('xero.debug')->with('xero_error', 'Import error: ' . $e->getMessage());
        }
    }
}

