<?php

namespace App\Services;

use App\Models\Business;
use App\Models\Website;
use App\Models\WebsiteVisit;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class WebsiteAnalyticsService
{
    public function recordVisit(Website $website, ?string $userAgent = null): bool
    {
        if ($this->isBotUserAgent($userAgent)) {
            return false;
        }

        $today = Carbon::today()->toDateString();

        DB::transaction(function () use ($website, $today): void {
            $visit = WebsiteVisit::firstOrCreate(
                [
                    'website_id' => $website->id,
                    'visited_date' => $today,
                ],
                ['views_count' => 0]
            );

            $visit->increment('views_count');
        });

        return true;
    }

    /**
     * Build a 7-day analytics summary for a business across its websites.
     *
     * @return array{
     *     total_views: int,
     *     last_7_days_views: int,
     *     total_inquiries: int,
     *     conversion_rate: float,
     *     daily: array<int, array{date: string, label: string, views: int}>
     * }
     */
    public function getBusinessSummary(Business $business): array
    {
        $websiteIds = $business->websites()->pluck('id');

        $totalViews = $websiteIds->isEmpty()
            ? 0
            : (int) WebsiteVisit::whereIn('website_id', $websiteIds)->sum('views_count');

        $startDate = Carbon::today()->subDays(6);
        $endDate = Carbon::today();

        $rowsByDate = $websiteIds->isEmpty()
            ? collect()
            : WebsiteVisit::whereIn('website_id', $websiteIds)
                ->whereBetween('visited_date', [$startDate->toDateString(), $endDate->toDateString()])
                ->get()
                ->groupBy(fn (WebsiteVisit $visit) => Carbon::parse($visit->visited_date)->toDateString())
                ->map(fn ($group) => (int) $group->sum('views_count'));

        $daily = [];
        $last7DaysViews = 0;

        for ($i = 0; $i < 7; $i++) {
            $day = $startDate->copy()->addDays($i);
            $dateStr = $day->toDateString();
            $views = (int) ($rowsByDate->get($dateStr, 0));
            $last7DaysViews += $views;

            $daily[] = [
                'date' => $dateStr,
                'label' => $day->format('M j'),
                'views' => $views,
            ];
        }

        $totalInquiries = (int) $business->inquiries()->count();
        $conversionRate = $totalViews > 0
            ? round(($totalInquiries / $totalViews) * 100, 1)
            : 0.0;

        return [
            'total_views' => $totalViews,
            'last_7_days_views' => $last7DaysViews,
            'total_inquiries' => $totalInquiries,
            'conversion_rate' => $conversionRate,
            'daily' => $daily,
        ];
    }

    private function isBotUserAgent(?string $userAgent): bool
    {
        if (! $userAgent) {
            return false;
        }

        return (bool) preg_match('/bot|crawl|spider|slurp|headless|lighthouse|pingdom|uptime/i', $userAgent);
    }
}
