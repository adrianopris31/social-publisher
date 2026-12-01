<?php

namespace App\Publishing;

use App\Enums\Platform;
use App\Enums\PublicationStatus;
use App\Models\Publication;
use App\Models\SocialAccount;
use Carbon\CarbonInterface;

class PublishingLimits
{
    public function dailyLimit(SocialAccount $account): int
    {
        return (int) config("publishing.daily_limits.{$account->platform->value}", PHP_INT_MAX);
    }

    /**
     * How many more publications the account can take around the given time.
     *
     * Counts non-failed publications whose publish time (scheduled time, else creation time) falls
     * within 24 hours either side, which keeps every rolling 24 hour window under the limit.
     */
    public function remaining(SocialAccount $account, CarbonInterface $at, ?int $ignoredPostId = null): int
    {
        $used = Publication::query()
            ->join('posts', 'posts.id', '=', 'publications.post_id')
            ->where('publications.social_account_id', $account->id)
            ->where('publications.status', '!=', PublicationStatus::Failed)
            ->when($ignoredPostId, fn ($query) => $query->where('publications.post_id', '!=', $ignoredPostId))
            ->whereRaw('coalesce(posts.publish_at, publications.created_at) > ?', [$at->copy()->subDay()])
            ->whereRaw('coalesce(posts.publish_at, publications.created_at) < ?', [$at->copy()->addDay()])
            ->count();

        return max(0, $this->dailyLimit($account) - $used);
    }

    /**
     * Publications every user together may make on the platform per quota day, or null when there is no such limit.
     */
    public function projectDailyLimit(Platform $platform): ?int
    {
        $limit = config("publishing.project_daily_limits.{$platform->value}");

        return $limit === null ? null : (int) $limit;
    }

    /**
     * How many more publications every user together can make on the platform on the quota day of the given time.
     */
    public function remainingForProject(Platform $platform, CarbonInterface $at, ?int $ignoredPostId = null): int
    {
        $limit = $this->projectDailyLimit($platform);

        if ($limit === null) {
            return PHP_INT_MAX;
        }

        [$dayStart, $dayEnd] = $this->quotaDay($at);

        $used = Publication::query()
            ->join('posts', 'posts.id', '=', 'publications.post_id')
            ->where('publications.platform', $platform)
            ->where('publications.status', '!=', PublicationStatus::Failed)
            ->when($ignoredPostId, fn ($query) => $query->where('publications.post_id', '!=', $ignoredPostId))
            ->whereRaw('coalesce(posts.publish_at, publications.created_at) >= ?', [$dayStart])
            ->whereRaw('coalesce(posts.publish_at, publications.created_at) < ?', [$dayEnd])
            ->count();

        return max(0, $limit - $used);
    }

    /**
     * When the quota day after the given time starts, in UTC.
     */
    public function nextQuotaReset(CarbonInterface $after): CarbonInterface
    {
        return $this->quotaDay($after)[1];
    }

    /**
     * The start and end, in UTC, of the quota day that contains the given time.
     *
     * @return array{0: CarbonInterface, 1: CarbonInterface}
     */
    private function quotaDay(CarbonInterface $at): array
    {
        $local = $at->copy()->setTimezone((string) config('publishing.quota_timezone'));

        return [
            $local->copy()->startOfDay()->utc(),
            $local->copy()->addDay()->startOfDay()->utc(),
        ];
    }
}
