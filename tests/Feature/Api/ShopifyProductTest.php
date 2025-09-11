<?php

namespace Tests\Feature\Api;

use App\Models\ShopifyIntegration;
use App\Models\Team;
use App\Models\User;
use App\Services\ShopifyService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Mockery;
use Mockery\MockInterface;
use Tests\TestCase;

class ShopifyProductTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Team $team;
    private ShopifyIntegration $integration;

    protected function setUp(): void
    {
        parent::setUp();
        $this->team = Team::factory()->create();
        $this->user = User::factory()->create();
        $this->user->teams()->attach($this->team, ['role' => 'admin']);
        $this->user->switchTeam($this->team);

        $this->integration = ShopifyIntegration::factory()->create([
            'team_id' => $this->team->id,
            'store_url' => 'my-test-store.myshopify.com',
        ]);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    /** @test */
    public function it_returns_a_list_of_integrations_for_the_current_team()
    {
        // Arrange: create another integration for the same team
        ShopifyIntegration::factory()->create(['team_id' => $this->team->id]);

        // And one for another team
        ShopifyIntegration::factory()->create();

        // Act
        $response = $this->actingAs($this->user)->getJson(route('shopify.api.integrations.index'));

        // Assert
        $response->assertStatus(200)
            ->assertJsonCount(2, 'data') // Should only return the 2 integrations for the user's team
            ->assertJsonStructure(['data' => ['*' => ['id', 'store_url', 'scopes']]]);
    }

    /** @test */
    public function it_returns_a_list_of_products_for_a_valid_integration()
    {
        // Arrange
        $fakeProducts = new Collection([
            ['id' => 1, 'title' => 'Awesome T-Shirt', 'image_url' => 'http://example.com/image.jpg'],
            ['id' => 2, 'title' => 'Cool Hat', 'image_url' => 'http://example.com/image2.jpg'],
        ]);

        $this->mock(ShopifyService::class, function (MockInterface $mock) use ($fakeProducts) {
            $mock->shouldReceive('getProducts')->once()->with(Mockery::on(function ($arg) {
                return $arg->id === $this->integration->id;
            }))->andReturn($fakeProducts);
        });

        // Act
        $response = $this->actingAs($this->user)->getJson(
            "/api/shopify/integrations/{$this->integration->id}/products"
        );

        // Assert
        $response->assertStatus(200)
            ->assertJson([
                'data' => $fakeProducts->toArray(),
            ]);
    }

    /** @test */
    public function it_returns_a_403_for_an_integration_belonging_to_another_team()
    {
        // Arrange
        $anotherTeam = Team::factory()->create();
        $anotherUser = User::factory()->create();
        $anotherUser->teams()->attach($anotherTeam, ['role' => 'admin']);

        // Act
        $response = $this->actingAs($anotherUser)->getJson(
            "/api/shopify/integrations/{$this->integration->id}/products"
        );

        // Assert
        $response->assertStatus(403);
    }

    /** @test */
    public function it_returns_an_error_if_the_service_fails_to_fetch_products()
    {
        // Arrange
        $this->mock(ShopifyService::class, function (MockInterface $mock) {
            $mock->shouldReceive('getProducts')->once()->andReturn(null);
        });

        // Act
        $response = $this->actingAs($this->user)->getJson(
            "/api/shopify/integrations/{$this->integration->id}/products"
        );

        // Assert
        $response->assertStatus(502)
            ->assertJson(['message' => 'Failed to fetch products from Shopify.']);
    }

    /** @test */
    public function it_returns_a_401_for_unauthenticated_users()
    {
        // Act
        $response = $this->getJson("/api/shopify/integrations/{$this->integration->id}/products");

        // Assert
        $response->assertStatus(401);
    }
}
