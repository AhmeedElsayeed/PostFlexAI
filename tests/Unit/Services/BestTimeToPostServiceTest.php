<?php

namespace Tests\Unit\Services;

use App\Models\Post;
use App\Models\SocialAccount;
use App\Services\BestTimeToPostService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Mockery;
use Tests\TestCase;

class BestTimeToPostServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    /**
     * @test
     */
    public function it_calculates_the_best_time_to_post_correctly()
    {
        // 1. Arrange
        $socialAccount = new SocialAccount(['team_id' => 1, 'platform' => 'facebook']);

        // Mocking the data that the DB query would return
        $mockData = new Collection([
            (object)[
                'day_of_week' => 2, // Monday
                'hour_of_day' => 9,
                'avg_engagement_score' => 150.0,
            ],
            (object)[
                'day_of_week' => 3, // Tuesday
                'hour_of_day' => 14,
                'avg_engagement_score' => 250.0, // Highest engagement
            ],
            (object)[
                'day_of_week' => 4, // Wednesday
                'hour_of_day' => 9,
                'avg_engagement_score' => 100.0,
            ],
        ]);

        // Mock the query builder chain
        $queryMock = Mockery::mock('Illuminate\Database\Eloquent\Builder');
        $queryMock->shouldReceive('join')->with('post_insights', 'posts.id', '=', 'post_insights.post_id')->andReturnSelf();
        $queryMock->shouldReceive('where')->with('posts.team_id', $socialAccount->team_id)->andReturnSelf();
        $queryMock->shouldReceive('where')->with('posts.platform', $socialAccount->platform)->andReturnSelf();
        $queryMock->shouldReceive('where')->with('posts.status', 'posted')->andReturnSelf();
        $queryMock->shouldReceive('whereNotNull')->with('posts.published_at')->andReturnSelf();
        $queryMock->shouldReceive('select')->andReturnSelf();
        $queryMock->shouldReceive('groupBy')->with('day_of_week', 'hour_of_day')->andReturnSelf();
        $queryMock->shouldReceive('orderByDesc')->with('avg_engagement_score')->andReturnSelf();
        $queryMock->shouldReceive('limit')->with(5)->andReturnSelf();
        $queryMock->shouldReceive('get')->andReturn($mockData);

        // When Post::query() is called, return our mock
        Post::shouldReceive('query')->andReturn($queryMock);

        // 2. Act
        $service = new BestTimeToPostService();
        $bestTimes = $service->calculateBestTimes($socialAccount);

        // 3. Assert
        $this->assertInstanceOf(Collection::class, $bestTimes);
        $this->assertCount(3, $bestTimes);

        $topTime = $bestTimes->first();
        $this->assertEquals('Tuesday', $topTime['day_of_week']);
        $this->assertEquals(14, $topTime['hour_of_day']);
        $this->assertEquals(250.0, $topTime['engagement_score']);
    }

    /**
     * @test
     */
    public function it_returns_an_empty_collection_when_no_data_is_available()
    {
        // 1. Arrange
        $socialAccount = new SocialAccount(['team_id' => 1, 'platform' => 'instagram']);

        $mockData = new Collection([]);

        $queryMock = Mockery::mock('Illuminate\Database\Eloquent\Builder');
        $queryMock->shouldReceive('join')->andReturnSelf();
        $queryMock->shouldReceive('where')->andReturnSelf();
        $queryMock->shouldReceive('whereNotNull')->andReturnSelf();
        $queryMock->shouldReceive('select')->andReturnSelf();
        $queryMock->shouldReceive('groupBy')->andReturnSelf();
        $queryMock->shouldReceive('orderByDesc')->andReturnSelf();
        $queryMock->shouldReceive('limit')->andReturnSelf();
        $queryMock->shouldReceive('get')->andReturn($mockData);

        Post::shouldReceive('query')->andReturn($queryMock);

        // 2. Act
        $service = new BestTimeToPostService();
        $bestTimes = $service->calculateBestTimes($socialAccount);

        // 3. Assert
        $this->assertInstanceOf(Collection::class, $bestTimes);
        $this->assertTrue($bestTimes->isEmpty());
    }
}
