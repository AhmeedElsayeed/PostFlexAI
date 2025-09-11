<?php

namespace App\Policies;

use App\Models\ShopifyIntegration;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class ShopifyIntegrationPolicy
{
    use HandlesAuthorization;

    /**
     * Determine whether the user can view the shopify integration.
     *
     * @param  \App\Models\User  $user
     * @param  \App\Models\ShopifyIntegration  $shopifyIntegration
     * @return \Illuminate\Auth\Access\Response|bool
     */
    public function view(User $user, ShopifyIntegration $shopifyIntegration)
    {
        // A user can view a Shopify integration if they belong to the same team.
        return $user->currentTeam->id === $shopifyIntegration->team_id;
    }

    /**
     * Determine whether the user can create shopify integrations.
     *
     * @param  \App\Models\User  $user
     * @return \Illuminate\Auth\Access\Response|bool
     */
    public function create(User $user)
    {
        // Any authenticated user can attempt to create an integration for their team.
        return true;
    }

    /**
     * Determine whether the user can delete the shopify integration.
     *
     * @param  \App\Models\User  $user
     * @param  \App\Models\ShopifyIntegration  $shopifyIntegration
     * @return \Illuminate\Auth\Access\Response|bool
     */
    public function delete(User $user, ShopifyIntegration $shopifyIntegration)
    {
        // A user can delete a Shopify integration if they belong to the same team.
        return $user->currentTeam->id === $shopifyIntegration->team_id;
    }
}
