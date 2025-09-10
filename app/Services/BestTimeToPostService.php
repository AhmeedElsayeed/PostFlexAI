<?php

namespace App\Services;

use App\Models\SocialAccount;
use App\Models\Post;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Collection;

class BestTimeToPostService
{
    /**
     * Calculate the best times to post for a given social account based on historical engagement.
     *
     * @param SocialAccount $socialAccount
     * @param int $limit The number of top time slots to return.
     * @return Collection
     */
    public function calculateBestTimes(SocialAccount $socialAccount, int $limit = 5): Collection
    {
        $dayOfWeekExpression = $this->getDayOfWeekExpression();

        $results = Post::query()
            ->join('post_insights', 'posts.id', '=', 'post_insights.post_id')
            ->where('posts.team_id', $socialAccount->team_id)
            ->where('posts.platform', $socialAccount->platform)
            ->where('posts.status', 'posted')
            ->whereNotNull('posts.published_at')
            ->select(
                DB::raw("{$dayOfWeekExpression} as day_of_week"),
                DB::raw('HOUR(posts.published_at) as hour_of_day'),
                DB::raw('AVG(post_insights.likes + post_insights.comments + post_insights.shares) as avg_engagement_score')
            )
            ->groupBy('day_of_week', 'hour_of_day')
            ->orderByDesc('avg_engagement_score')
            ->limit($limit)
            ->get();

        return $results->map(function ($result) {
            return [
                'day_of_week' => $this->mapDayOfWeekToString((int)$result->day_of_week),
                'hour_of_day' => (int)$result->hour_of_day,
                'formatted_time' => sprintf('%02d:00 - %02d:59', (int)$result->hour_of_day, (int)$result->hour_of_day),
                'engagement_score' => round($result->avg_engagement_score, 2),
            ];
        });
    }

    /**
     * Returns the database-specific expression for extracting the day of the week.
     * MySQL's DAYOFWEEK() is 1=Sun, 7=Sat.
     * SQLite's strftime('%w', ...) is 0=Sun, 6=Sat. We add 1 to normalize.
     *
     * @return string
     */
    protected function getDayOfWeekExpression(): string
    {
        $driver = DB::connection()->getDriverName();

        return match ($driver) {
            'mysql' => 'DAYOFWEEK(posts.published_at)',
            'sqlite' => "CAST(strftime('%w', posts.published_at) AS INTEGER) + 1",
            // Add other drivers like pgsql if needed
            default => 'DAYOFWEEK(posts.published_at)',
        };
    }

    /**
     * Maps the numeric day of the week from the database to a string representation.
     *
     * @param int $dayNumber (1=Sunday, 2=Monday, ...)
     * @return string
     */
    protected function mapDayOfWeekToString(int $dayNumber): string
    {
        return match ($dayNumber) {
            1 => 'Sunday',
            2 => 'Monday',
            3 => 'Tuesday',
            4 => 'Wednesday',
            5 => 'Thursday',
            6 => 'Friday',
            7 => 'Saturday',
            default => 'Unknown',
        };
    }
}
