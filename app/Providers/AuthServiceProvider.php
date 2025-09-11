<?php

namespace App\Providers;

use App\Models\MediaItem;
use App\Models\ShopifyIntegration;
use App\Policies\MediaItemPolicy;
use App\Models\ApiKey;
use App\Policies\ApiKeyPolicy;
use App\Policies\ShopifyIntegrationPolicy;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;

class AuthServiceProvider extends ServiceProvider
{
    protected $policies = [
        MediaItem::class => MediaItemPolicy::class,
        ApiKey::class => ApiKeyPolicy::class,
        ShopifyIntegration::class => ShopifyIntegrationPolicy::class,
    ];

    public function boot()
    {
        $this->registerPolicies();
    }
} 