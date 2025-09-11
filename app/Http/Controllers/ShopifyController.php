<?php

namespace App\Http\Controllers;

use App\Models\ShopifyIntegration;
use App\Services\ShopifyService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class ShopifyController extends Controller
{
    protected ShopifyService $shopifyService;

    public function __construct(ShopifyService $shopifyService)
    {
        $this->shopifyService = $shopifyService;
    }

    /**
     * Redirect the user to the Shopify authorization page.
     */
    public function connect(Request $request): RedirectResponse
    {
        $request->validate([
            'store_url' => 'required|string|url',
        ]);

        $storeUrl = $request->input('store_url');
        $scopes = ['read_products', 'read_orders', 'read_discounts'];

        // Generate a random state and store it in the session for security
        $state = Str::random(40);
        $request->session()->put('shopify_oauth_state', $state);
        $request->session()->put('shopify_store_url', $storeUrl);

        $authorizationUrl = $this->shopifyService->buildAuthorizationUrl($storeUrl, $scopes, $state);

        return redirect()->away($authorizationUrl);
    }

    /**
     * Handle the callback from Shopify after authorization.
     */
    public function callback(Request $request): RedirectResponse
    {
        // Validate the state to prevent CSRF attacks
        $state = $request->session()->pull('shopify_oauth_state');
        if (empty($state) || $state !== $request->input('state')) {
            return redirect('/dashboard/settings/integrations')->with('error', 'Invalid state. Shopify connection failed.');
        }

        // Check for an authorization code
        if (!$request->has('code')) {
            return redirect('/dashboard/settings/integrations')->with('error', 'Authorization code not found.');
        }

        $storeUrl = $request->session()->pull('shopify_store_url');
        $code = $request->input('code');

        $tokenData = $this->shopifyService->getAccessToken($storeUrl, $code);

        if (is_null($tokenData) || !isset($tokenData['access_token'])) {
            Log::error('Shopify Access Token exchange failed.', ['response' => $tokenData]);
            return redirect('/dashboard/settings/integrations')->with('error', 'Failed to get access token from Shopify.');
        }

        // Get the current user's team
        $team = $request->user()->currentTeam;

        // Save the integration details to the database
        ShopifyIntegration::updateOrCreate(
            [
                'team_id' => $team->id,
                'store_url' => $storeUrl,
            ],
            [
                'access_token' => $tokenData['access_token'],
                'scopes' => $tokenData['scope'],
            ]
        );

        return redirect('/dashboard/settings/integrations')->with('success', 'Shopify store connected successfully!');
    }
}
