<?php

namespace Tests\Feature\PredictiveAnalytics;

use App\Models\Post;
use App\Models\PostInsight;
use App\Models\SocialAccount;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class BestTimeToPostTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Team $team;
    private SocialAccount $socialAccount;

    protected function setUp(): void
    {
        parent::setUp();

        // Create a team and a user who belongs to that team
        $this->team = Team::factory()->create();
        $this->user = User::factory()->create();
        $this->team->users()->attach($this->user, ['role' => 'admin']);

        // Create a social account associated with that team
        $this->socialAccount = SocialAccount::factory()->create([
            'team_id' => $this->team->id,
            'platform' => 'testing_platform',
        ]);
    }

    /** @test */
    public function it_returns_the_best_time_to_post_for_an_authenticated_user()
    {
        // Arrange: Create posts with varying engagement at different times

        // High engagement post: Tuesday at 14:00
        Post::factory()->create([
            'team_id' => $this->team->id,
            'platform' => $this->socialAccount->platform,
            'status' => 'posted',
            'published_at' => Carbon::parse('next tuesday 14:00'),
        ])->each(function ($post) {
            PostInsight::factory()->create([
                'post_id' => $post->id,
                'likes' => 100,
                'comments' => 50,
                'shares' => 20, // Total: 170
            ]);
        });

        // Low engagement post: Wednesday at 10:00
        Post::factory()->create([
            'team_id' => $this->team->id,
            'platform' => $this->socialAccount->platform,
            'status' => 'posted',
            'published_at' => Carbon::parse('next wednesday 10:00'),
        ])->each(function ($post) {
            PostInsight::factory()->create([
                'post_id' => $post->id,
                'likes' => 10,
                'comments' => 5,
                'shares' => 2, // Total: 17
            ]);
        });

        // Act: Make an API call to the endpoint
        $response = $this->actingAs($this->user)->getJson(
            route('predictive.best-time-to-post', ['socialAccount' => $this->socialAccount->id])
        );

        // Assert: Check the response
        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    '*' => ['day_of_week', 'hour_of_day', 'formatted_time', 'engagement_score']
                ]
            ]);

        $data = $response->json('data');
        $this->assertCount(2, $data);
        $this->assertEquals('Tuesday', $data[0]['day_of_week']);
        $this->assertEquals(14, $data[0]['hour_of_day']);
        $this->assertEquals(170.0, $data[0]['engagement_score']);
    }

    /** @test */
    public function it_returns_a_404_when_there_is_no_data_to_analyze()
    {
        $response = $this->actingAs($this->user)->getJson(
            route('predictive.best-time-to-post', ['socialAccount' => $this->socialAccount->id])
        );

        $response->assertStatus(404)
            ->assertJson([
                'message' => 'Not enough data to calculate the best time to post. Please try again after more posts have been published and analyzed.'
            ]);
    }

    /** @test */
    public function it_returns_a_401_for_unauthenticated_users()
    {
        $response = $this->getJson(
            route('predictive.best-time-to-post', ['socialAccount' => $this->socialAccount->id])
        );

        $response->assertStatus(401);
    }

    /** @test */
    public function it_returns_a_403_for_users_from_a_different_team()
    {
        // Arrange: Create a second team and user
        $anotherTeam = Team::factory()->create();
        $anotherUser = User::factory()->create();
        $anotherTeam->users()->attach($anotherUser, ['role' => 'admin']);

        // Act: User from another team tries to access the social account of the first team
        $response = $this->actingAs($anotherUser)->getJson(
            route('predictive.best-time-to-post', ['socialAccount' => $this->socialAccount->id])
        );

        // Assert: Expect a 403 Forbidden response
        $response->assertStatus(403);
    }

    /** @test */
    public function it_does_not_include_posts_from_other_teams_or_platforms()
    {
        // Arrange: Create a post for the correct team/platform
        Post::factory()->create([
            'team_id' => $this->team->id,
            'platform' => $this->socialAccount->platform,
            'status' => 'posted',
            'published_at' => now(),
        ])->each(function ($post) {
            PostInsight::factory()->create(['post_id' => $post->id, 'likes' => 100]);
        });

        // Arrange: Create a post for another team
        $anotherTeam = Team::factory()->create();
        Post::factory()->create([
            'team_id' => $anotherTeam->id,
            'platform' => $this->socialAccount->platform,
            'status' => 'posted',
            'published_at' => now(),
        ])->each(function ($post) {
            PostInsight::factory()->create(['post_id' => $post->id, 'likes' => 999]); // High engagement
        });

        // Act
        $response = $this->actingAs($this->user)->getJson(
            route('predictive.best-time-to-post', ['socialAccount' => $this->socialAccount->id])
        );

        // Assert
        $response->assertStatus(200);
        $data = $response->json('data');
        $this->assertCount(1, $data);
        $this->assertEquals(100, $data[0]['engagement_score']); // Should only see the 100 score, not 999
    }
}
