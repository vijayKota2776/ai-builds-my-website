<?php

namespace App\Services;

use App\Models\User;
use App\Models\Website;
use App\Models\WebsiteSection;
use App\Models\WebsiteVersion;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class WebsitePublishingService
{
    public function __construct(private readonly WebsiteGenerationService $generationService)
    {
    }

    public function publish(Website $website, User $user, ?string $requestedSlug = null, ?string $notes = null): WebsiteVersion
    {
        $business = $website->business;

        if ($this->generationService->hasUnresolvedConflicts($business)) {
            throw new InvalidArgumentException('Resolve all conflicting business facts before publishing.');
        }

        $verifiedFacts = $this->generationService->getVerifiedFacts($business);
        if ($verifiedFacts === []) {
            throw new InvalidArgumentException('Confirm at least one business fact before publishing.');
        }

        $visibleSections = $website->sections()
            ->where('is_visible', true)
            ->orderBy('sort_order')
            ->get();

        if ($visibleSections->isEmpty()) {
            throw new InvalidArgumentException('Your website needs at least one visible section before publishing.');
        }

        $slug = $this->resolveUniqueSlug($website, $requestedSlug ?: $website->slug);

        return DB::transaction(function () use ($website, $user, $slug, $notes, $visibleSections, $verifiedFacts): WebsiteVersion {
            $nextVersion = ((int) $website->versions()->max('version_number')) + 1;

            $snapshot = [
                'title' => $website->title,
                'slug' => $slug,
                'theme' => $website->theme,
                'language' => $website->language ?? 'en',
                'sections' => $visibleSections->map(fn (WebsiteSection $section) => [
                    'type' => $section->type,
                    'heading' => $section->heading,
                    'content' => $section->content,
                    'sort_order' => $section->sort_order,
                ])->values()->all(),
                'verified_facts' => $verifiedFacts,
            ];

            $version = WebsiteVersion::create([
                'website_id' => $website->id,
                'version_number' => $nextVersion,
                'snapshot' => $snapshot,
                'created_by_user_id' => $user->id,
                'notes' => $notes ? trim($notes) : null,
                'published_at' => now(),
            ]);

            $website->update([
                'slug' => $slug,
                'status' => Website::STATUS_PUBLISHED,
                'published_version_id' => $version->id,
                'published_at' => now(),
            ]);

            return $version;
        });
    }

    public function unpublish(Website $website): Website
    {
        $website->update([
            'status' => Website::STATUS_DRAFT,
        ]);

        return $website->fresh();
    }

    public function restoreVersion(Website $website, WebsiteVersion $version): Website
    {
        $sections = $version->snapshot['sections'] ?? [];
        if (! is_array($sections) || $sections === []) {
            throw new InvalidArgumentException('Selected version does not contain restorable sections.');
        }

        return DB::transaction(function () use ($website, $version, $sections): Website {
            if (! empty($version->snapshot['theme'])) {
                $website->update([
                    'theme' => $version->snapshot['theme'],
                    'language' => $version->snapshot['language'] ?? ($website->language ?? 'en'),
                ]);
            }

            $website->sections()->delete();

            $order = 1;
            foreach ($sections as $sectionData) {
                WebsiteSection::create([
                    'website_id' => $website->id,
                    'type' => $sectionData['type'],
                    'heading' => $sectionData['heading'] ?? '',
                    'content' => $sectionData['content'] ?? [],
                    'sort_order' => $sectionData['sort_order'] ?? $order,
                    'is_approved' => true,
                    'is_visible' => true,
                    'last_generated_at' => $version->published_at ?? $version->created_at,
                ]);
                $order++;
            }

            return $website->fresh(['sections']);
        });
    }

    private function resolveUniqueSlug(Website $website, string $candidate): string
    {
        $base = Str::slug($candidate) ?: 'site';
        $slug = $base;
        $counter = 2;

        while (Website::where('slug', $slug)->where('id', '!=', $website->id)->exists()) {
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        return $slug;
    }
}
