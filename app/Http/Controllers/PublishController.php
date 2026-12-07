<?php

namespace App\Http\Controllers;

use App\Models\Business;
use App\Models\Website;
use App\Models\WebsiteVersion;
use App\Services\WebsiteAnalyticsService;
use App\Services\WebsitePublishingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use InvalidArgumentException;

class PublishController extends Controller
{
    public function __construct(
        private readonly WebsitePublishingService $publishingService,
        private readonly WebsiteAnalyticsService $analyticsService,
    ) {
    }

    public function publish(Request $request, Business $business, Website $website): RedirectResponse
    {
        Gate::authorize('update', $business);
        abort_unless($website->business_id === $business->id, 404);

        $validated = $request->validate([
            'slug' => ['nullable', 'string', 'max:120', 'regex:/^[a-z0-9-]+$/i'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $version = $this->publishingService->publish(
                $website,
                $request->user(),
                $validated['slug'] ?? null,
                $validated['notes'] ?? null
            );
        } catch (InvalidArgumentException $e) {
            return redirect()
                ->route('businesses.websites.show', $business)
                ->with('error', $e->getMessage());
        }

        return redirect()
            ->route('businesses.websites.show', $business)
            ->with('status', "Published version v{$version->version_number} at /sites/{$website->fresh()->slug}.");
    }

    public function unpublish(Business $business, Website $website): RedirectResponse
    {
        Gate::authorize('update', $business);
        abort_unless($website->business_id === $business->id, 404);

        $this->publishingService->unpublish($website);

        return redirect()
            ->route('businesses.websites.show', $business)
            ->with('status', 'Website unpublished. It is no longer publicly accessible.');
    }

    public function restore(Business $business, Website $website, WebsiteVersion $version): RedirectResponse
    {
        Gate::authorize('update', $business);
        abort_unless($website->business_id === $business->id && $version->website_id === $website->id, 404);

        try {
            $this->publishingService->restoreVersion($website, $version);
        } catch (InvalidArgumentException $e) {
            return redirect()
                ->route('businesses.websites.show', $business)
                ->with('error', $e->getMessage());
        }

        return redirect()
            ->route('businesses.websites.show', $business)
            ->with('status', "Restored draft sections from version v{$version->version_number}. Review and publish when ready.");
    }

    public function showPublic(Request $request, string $slug): View
    {
        $website = Website::query()
            ->where('slug', $slug)
            ->where('status', Website::STATUS_PUBLISHED)
            ->with(['business', 'publishedVersion'])
            ->firstOrFail();

        $this->analyticsService->recordVisit($website, $request->userAgent());

        $snapshot = $website->publishedVersion?->snapshot ?? [];
        $sections = collect($snapshot['sections'] ?? []);
        $business = $website->business;
        $isPreview = false;

        if (! empty($snapshot['theme'])) {
            $website->theme = $snapshot['theme'];
        }
        if (! empty($snapshot['title'])) {
            $website->title = $snapshot['title'];
        }
        if (! empty($snapshot['language'])) {
            $website->language = $snapshot['language'];
        }

        $ui = \App\Services\WebsiteGenerationService::localizedLabels($website->language ?? 'en');

        return view('websites.public', compact('business', 'website', 'sections', 'isPreview', 'ui'));
    }
}
