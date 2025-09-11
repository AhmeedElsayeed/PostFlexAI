<?php

namespace Tests\Feature\Integrations;

use App\Models\ShopifyIntegration;
use App\Models\Team;
use App\Models\User;
use App\Services\ShopifyService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Mockery;
use Mockery\MockInterface;
use Tests\TestCase;

class ShopifyConnectionTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $team = Team::factory()->create();
        $this->user = User::factory()->create();
        $this->user->teams()->attach($team, ['role' => 'admin']);
        $this->user->switchTeam($team);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    /** @test */
    public function it_redirects_the_user_to_the_shopify_authorization_url()
    {
        // Arrange
        $storeUrl = 'my-test-store.myshopify.com';
        $fakeAuthorizationUrl = 'https://fake.shopify.url/authorize';

        $this->mock(ShopifyService::class, function (MockInterface $mock) use ($fakeAuthorizationUrl) {
            $mock->shouldReceive('buildAuthorizationUrl')->once()->andReturn($fakeAuthorizationUrl);
        });

        // Act
        $response = $this->actingAs($this->user)->get(route('shopify.connect', ['store_url' => $storeUrl]));

        // Assert
        $response->assertStatus(302);
        $response->assertRedirect($fakeAuthorizationUrl);
        $this->assertNotNull(session('shopify_oauth_state'));
        $this->assertEquals($storeUrl, session('shopify_store_url'));
    }

    /** @test */
    public function it_handles_the_shopify_callback_successfully_and_creates_an_integration()
    {
        // Arrange
        $state = Str::random(40);
        $storeUrl = 'my-test-store.myshopify.com';
        $code = 'fake_authorization_code';
        $tokenData = ['access_token' => 'fake_access_token_12345', 'scope' => 'read_products'];

        $this->mock(ShopifyService::class, function (MockInterface $mock) use ($tokenData) {
            $mock->shouldReceive('getAccessToken')->once()->andReturn($tokenData);
        });

        // Act
        $response = $this->actingAs($this->user)
            ->withSession(['shopify_oauth_state' => $state, 'shopify_store_url' => $storeUrl])
            ->get(route('shopify.callback', ['code' => $code, 'state' => $state]));

        // Assert
        $response->assertRedirect('/dashboard/settings/integrations');
        $response->assertSessionHas('success', 'Shopify store connected successfully!');

        $this->assertDatabaseHas('shopify_integrations', [
            'team_id' => $this->user->currentTeam->id,
            'store_url' => $storeUrl,
            'scopes' => 'read_products',
        ]);

        // Verify token is encrypted
        $integration = ShopifyIntegration::first();
        $this->assertNotEquals('fake_access_token_12345', $integration->getRawOriginal('access_token'));
        $this->assertEquals('fake_access_token_12345', $integration->access_token);
    }

    /** @test */
    public function it_fails_if_the_state_is_invalid()
    {
        // Act
        $response = $this->actingAs($this->user)
            ->withSession(['shopify_oauth_state' => 'some_real_state'])
            ->get(route('shopify.callback', ['code' => 'some_code', 'state' => 'a_different_state']));

        // Assert
        $response->assertRedirect('/dashboard/settings/integrations');
        $response->assertSessionHas('error', 'Invalid state. Shopify connection failed.');
        $this->assertDatabaseMissing('shopify_integrations', []);
    }

    /** @test */
    public function it_fails_if_the_access_token_cannot_be_retrieved()
    {
        // Arrange
        $state = Str::random(40);
        $storeUrl = 'my-test-store.myshopify.com';
        $code = 'fake_authorization_code';

        $this->mock(ShopifyService::class, function (MockInterface $mock) {
            $mock->shouldReceive('getAccessToken')->once()->andReturn(null);
        });

        // Act
        $response = $this->actingAs($this->user)
            ->withSession(['shopify_oauth_state' => $state, 'shopify_store_url' => $storeUrl])
            ->get(route('shopify.callback', ['code' => $code, 'state' => $state]));

        // Assert
        $response->assertRedirect('/dashboard/settings/integrations');
        $response->assertSessionHas('error', 'Failed to get access token from Shopify.');
        $this->assertDatabaseMissing('shopify_integrations', []);
    }
}
