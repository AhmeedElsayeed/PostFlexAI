<?php

namespace Database\Factories;

use App\Models\ShopifyIntegration;
use App\Models\Team;
use Illuminate\Database\Eloquent\Factories\Factory;

class ShopifyIntegrationFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = ShopifyIntegration::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        return [
            'team_id' => Team::factory(),
            'store_url' => $this->faker->domainWord . '.myshopify.com',
            'access_token' => 'shpua_' . $this->faker->sha256,
            'scopes' => 'read_products,read_orders,read_discounts',
        ];
    }
}
