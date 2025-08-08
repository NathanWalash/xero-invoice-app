<?php

namespace App\Services;

use GuzzleHttp\Client as GuzzleClient;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;
use XeroAPI\XeroPHP\Api\AccountingApi;
use XeroAPI\XeroPHP\Configuration;

class XeroService
{
    private function getScopes(): string
    {
        $scopes = (string) Config::get('services.xero.scopes', 'openid profile email accounting.transactions.read offline_access');
        // Ensure space-delimited (Xero expects space-delimited in OAuth URL)
        return trim(preg_replace('/\s+/', ' ', $scopes));
    }

    /**
     * Build the authorization URL for the Xero OAuth2 flow using PKCE.
     * Returns [authUrl, state, codeVerifier].
     */
    public function buildAuthorizationUrl(): array
    {
        $clientId = Config::get('services.xero.client_id');
        $redirectUri = Config::get('services.xero.redirect_uri');
        $scopes = $this->getScopes();

        // Xero authorization endpoint (global)
        $authorizeUrl = 'https://login.xero.com/identity/connect/authorize';

        // PKCE params
        $state = (string) Str::uuid();
        $codeVerifier = bin2hex(random_bytes(64));
        $codeChallenge = rtrim(strtr(base64_encode(hash('sha256', $codeVerifier, true)), '+/', '-_'), '=');

        $query = http_build_query([
            'response_type' => 'code',
            'client_id' => $clientId,
            'redirect_uri' => $redirectUri,
            'scope' => $scopes,
            'state' => $state,
            'code_challenge' => $codeChallenge,
            'code_challenge_method' => 'S256',
        ], '', '&', PHP_QUERY_RFC3986);

        return [$authorizeUrl . '?' . $query, $state, $codeVerifier];
    }

    private function http(): GuzzleClient
    {
        static $client = null;
        if ($client instanceof GuzzleClient) {
            return $client;
        }
        $client = new GuzzleClient([
            'timeout' => 20.0,
            'connect_timeout' => 10.0,
            'headers' => [
                'Accept' => 'application/json',
                'User-Agent' => 'xero-invoice-app-test/1.0 (+https://localhost)'
            ],
            // Work around potential IPv6/DNS quirks on some Windows setups
            'curl' => [\CURLOPT_IPRESOLVE => \CURL_IPRESOLVE_V4],
            'verify' => true,
        ]);
        return $client;
    }

    /**
     * Exchange authorization code for access/refresh tokens (PKCE).
     */
    public function exchangeCodeForTokens(string $code, string $codeVerifier): array
    {
        $clientId = Config::get('services.xero.client_id');
        $clientSecret = Config::get('services.xero.client_secret');
        $redirectUri = Config::get('services.xero.redirect_uri');

        $tokenUrl = 'https://identity.xero.com/connect/token';

        $response = $this->http()->post($tokenUrl, [
            'auth' => [$clientId, $clientSecret],
            'form_params' => [
                'grant_type' => 'authorization_code',
                'code' => $code,
                'redirect_uri' => $redirectUri,
                'code_verifier' => $codeVerifier,
            ],
            // Xero requires Basic Auth header with client_id:client_secret, and form params for grant
        ]);

        $data = json_decode((string) $response->getBody(), true);

        $expiresAt = time() + (int) ($data['expires_in'] ?? 0) - 60; // subtract 60s buffer

        return [
            'access_token' => $data['access_token'] ?? null,
            'refresh_token' => $data['refresh_token'] ?? null,
            'id_token' => $data['id_token'] ?? null,
            'expires_at' => $expiresAt,
        ];
    }

    /**
     * Fetch first tenant for the logged-in user.
     */
    public function getFirstTenant(string $accessToken): array
    {
        $response = $this->http()->get('https://api.xero.com/connections', [
            'headers' => [
                'Authorization' => 'Bearer ' . $accessToken,
            ],
        ]);
        $tenants = json_decode((string) $response->getBody(), true);

        if (!is_array($tenants) || empty($tenants)) {
            throw new \RuntimeException('No Xero tenants available for this user.');
        }

        return $tenants[0];
    }

    /**
     * Ensure a valid access token is in session; refresh if expired.
     */
    public function ensureAccessToken(): void
    {
        $accessToken = Session::get('xero.access_token');
        $expiresAt = (int) Session::get('xero.expires_at', 0);

        if ($accessToken && time() < $expiresAt) {
            return;
        }

        $refreshToken = Session::get('xero.refresh_token');
        if (!$refreshToken) {
            throw new \RuntimeException('Missing refresh token; please reconnect.');
        }

        $this->refreshTokens($refreshToken);
    }

    /**
     * Refresh access token using refresh token.
     */
    public function refreshTokens(string $refreshToken): void
    {
        $clientId = Config::get('services.xero.client_id');
        $clientSecret = Config::get('services.xero.client_secret');
        $tokenUrl = 'https://identity.xero.com/connect/token';

        $response = $this->http()->post($tokenUrl, [
            'auth' => [$clientId, $clientSecret],
            'form_params' => [
                'grant_type' => 'refresh_token',
                'refresh_token' => $refreshToken,
            ],
            // Note: older refresh tokens become invalid once a new one is issued
        ]);

        $data = json_decode((string) $response->getBody(), true);
        $expiresAt = time() + (int) ($data['expires_in'] ?? 0) - 60;

        Session::put('xero.access_token', $data['access_token'] ?? null);
        Session::put('xero.refresh_token', $data['refresh_token'] ?? null);
        Session::put('xero.expires_at', $expiresAt);
        if (!empty($data['id_token'])) {
            Session::put('xero.id_token', $data['id_token']);
        }
    }

    /**
     * Build Accounting API client using the SDK.
     */
    public function buildAccountingApi(string $accessToken): AccountingApi
    {
        $config = Configuration::getDefaultConfiguration()->setAccessToken($accessToken);
        return new AccountingApi(new GuzzleClient(), $config);
    }
}

