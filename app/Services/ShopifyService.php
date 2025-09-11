<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class ShopifyService
{
    protected string $apiKey;
    protected string $apiSecret;
    protected string $redirectUri;

    public function __construct()
    {
        $this->apiKey = config('services.shopify.client_id');
        $this->apiSecret = config('services.shopify.client_secret');
        $this->redirectUri = config('services.shopify.redirect');
    }

    /**
     * Build the Shopify authorization URL.
     *
     * @param string $storeUrl The user's Shopify store URL (e.g., my-store.myshopify.com)
     * @param array $scopes The permissions our app is requesting.
     * @param string $state A unique, unguessable string to prevent CSRF attacks.
     * @return string
     */
    public function buildAuthorizationUrl(string $storeUrl, array $scopes, string $state): string
    {
        $storeUrl = $this->normalizeStoreUrl($storeUrl);
        $scopesString = implode(',', $scopes);

        $query = http_build_query([
            'client_id' => $this->apiKey,
            'scope' => $scopesString,
            'redirect_uri' => $this->redirectUri,
            'state' => $state,
            'grant_options[]' => 'per-user',
        ]);

        return "https://{$storeUrl}/admin/oauth/authorize?{$query}";
    }

    /**
     * Exchange the authorization code for a permanent access token.
     *
     * @param string $storeUrl
     * @param string $code
     * @return array|null The response containing the access token and scope, or null on failure.
     */
    public function getAccessToken(string $storeUrl, string $code): ?array
    {
        $storeUrl = $this->normalizeStoreUrl($storeUrl);

        $response = Http::post("https://{$storeUrl}/admin/oauth/access_token", [
            'client_id' => $this->apiKey,
            'client_secret' => $this->apiSecret,
            'code' => $code,
        ]);

        if ($response->successful()) {
            return $response->json();
        }

        // You should log the error here in a real application
        // Log::error('Shopify token exchange failed: ' . $response->body());
        return null;
    }

    /**
     * Ensures the store URL is in the correct format (e.g., my-store.myshopify.com)
     *
     * @param string $storeUrl
     * @return string
     */
    protected function normalizeStoreUrl(string $storeUrl): string
    {
        // Remove https:// and http://
        $storeUrl = Str::after($storeUrl, '://');
        // Remove trailing slashes
        $storeUrl = rtrim($storeUrl, '/');

        // Ensure it has the .myshopify.com domain if not present
        if (!Str::contains($storeUrl, '.myshopify.com')) {
            $storeUrl .= '.myshopify.com';
        }

        return $storeUrl;
    }
}
