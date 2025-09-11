<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ShopifyIntegration;
use App\Services\ShopifyService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class ShopifyController extends Controller
{
    protected ShopifyService $shopifyService;

    public function __construct(ShopifyService $shopifyService)
    {
        $this->shopifyService = $shopifyService;
    }

    /**
     * Get all Shopify integrations for the current team.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function getIntegrations(Request $request): JsonResponse
    {
        $integrations = $request->user()->currentTeam->shopifyIntegrations;

        return response()->json(['data' => $integrations]);
    }

    /**
     * Get a list of products for a given Shopify integration.
     *
     * @param ShopifyIntegration $integration
     * @return JsonResponse
     */
    public function getProducts(ShopifyIntegration $integration): JsonResponse
    {
        // Authorize that the user can view this integration.
        // This uses the ShopifyIntegrationPolicy we created.
        $this->authorize('view', $integration);

        $products = $this->shopifyService->getProducts($integration);

        if (is_null($products)) {
            return response()->json(['message' => 'Failed to fetch products from Shopify.'], 502); // 502 Bad Gateway is appropriate here
        }

        return response()->json(['data' => $products]);
    }
}
