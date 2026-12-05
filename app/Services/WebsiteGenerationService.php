<?php

namespace App\Services;

use App\Models\Business;
use App\Models\BusinessFact;
use App\Models\Source;
use App\Models\Website;
use App\Models\WebsiteSection;
use App\Services\AI\GeminiService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class WebsiteGenerationService
{
    public const SUPPORTED_SECTION_TYPES = [
        'hero',
        'about',
        'services',
        'menu',
        'gallery',
        'contact',
        'location',
    ];

    public function __construct(private readonly GeminiService $geminiService)
    {
    }

    /**
     * Collect confirmed, non-conflicted facts for a business.
     *
     * @return array<int, array{key: string, label: string, value: string}>
     */
    public function getVerifiedFacts(Business $business): array
    {
        return $business->facts()
            ->where('verification_status', BusinessFact::VERIFICATION_CONFIRMED)
            ->where('conflict_status', '!=', BusinessFact::CONFLICT_FOUND)
            ->whereNotNull('fact_value')
            ->get()
            ->map(fn (BusinessFact $fact) => [
                'key' => $fact->fact_key,
                'label' => $fact->fact_label,
                'value' => trim((string) $fact->fact_value),
            ])
            ->filter(fn (array $item) => $item['value'] !== '')
            ->values()
            ->all();
    }

    /**
     * Collect uploaded gallery images for a business.
     *
     * @return array<int, array{id: int, label: string, url: string}>
     */
    public function getGalleryImages(Business $business): array
    {
        return $business->sources()
            ->where('type', Source::TYPE_IMAGE)
            ->whereNotNull('file_path')
            ->get()
            ->map(fn (Source $source) => [
                'id' => $source->id,
                'label' => (string) ($source->label ?: $business->name),
                'url' => route('media.source', $source),
            ])
            ->values()
            ->all();
    }

    public function hasUnresolvedConflicts(Business $business): bool
    {
        return $business->facts()
            ->where('conflict_status', BusinessFact::CONFLICT_FOUND)
            ->where('verification_status', '!=', BusinessFact::VERIFICATION_REJECTED)
            ->exists();
    }

    public function generateWebsite(Business $business, bool $useAi = true, string $theme = 'modern'): Website
    {
        if ($this->hasUnresolvedConflicts($business)) {
            throw new InvalidArgumentException('Please resolve conflicting business facts before generating the website.');
        }

        $verifiedFacts = $this->getVerifiedFacts($business);
        if ($verifiedFacts === []) {
            throw new InvalidArgumentException('Please confirm at least one business fact before generating a website.');
        }

        $galleryImages = $this->getGalleryImages($business);

        $rawSections = $useAi
            ? $this->geminiService->generateWebsiteSections($business, $verifiedFacts, $galleryImages)
            : $this->buildDeterministicSections($business, $verifiedFacts, $galleryImages);

        $validatedSections = $this->validateAndSanitizeSections($rawSections, $galleryImages);
        if ($validatedSections === []) {
            $validatedSections = $this->validateAndSanitizeSections(
                $this->buildDeterministicSections($business, $verifiedFacts, $galleryImages),
                $galleryImages
            );
        }

        return DB::transaction(function () use ($business, $theme, $validatedSections): Website {
            $website = $business->websites()->latest()->first();

            if (! $website) {
                $website = Website::create([
                    'business_id' => $business->id,
                    'title' => $business->name,
                    'slug' => $this->generateUniqueWebsiteSlug($business->name),
                    'status' => Website::STATUS_DRAFT,
                    'theme' => $theme,
                ]);
            } else {
                $website->update(['title' => $business->name, 'theme' => $theme]);
            }

            // Preserve any sections already explicitly approved by the owner
            $approvedByType = $website->sections()
                ->where('is_approved', true)
                ->get()
                ->keyBy('type');

            $website->sections()
                ->where('is_approved', false)
                ->delete();

            $order = 1;
            foreach ($validatedSections as $sectionData) {
                if ($approvedByType->has($sectionData['type'])) {
                    $approvedByType->get($sectionData['type'])->update(['sort_order' => $order++]);
                    continue;
                }

                WebsiteSection::create([
                    'website_id' => $website->id,
                    'type' => $sectionData['type'],
                    'heading' => $sectionData['heading'],
                    'content' => $sectionData['content'],
                    'sort_order' => $order++,
                    'is_approved' => false,
                    'is_visible' => true,
                    'last_generated_at' => now(),
                ]);
            }

            return $website->fresh(['sections']);
        });
    }

    public function regenerateSection(WebsiteSection $section, bool $useAi = true): WebsiteSection
    {
        $website = $section->website;
        $business = $website->business;

        if ($this->hasUnresolvedConflicts($business)) {
            throw new InvalidArgumentException('Please resolve conflicting business facts before regenerating sections.');
        }

        $verifiedFacts = $this->getVerifiedFacts($business);
        $galleryImages = $this->getGalleryImages($business);

        $rawSections = $useAi
            ? $this->geminiService->generateWebsiteSections($business, $verifiedFacts, $galleryImages, $section->type)
            : $this->buildDeterministicSections($business, $verifiedFacts, $galleryImages);

        $validated = $this->validateAndSanitizeSections($rawSections, $galleryImages);
        $matching = collect($validated)->firstWhere('type', $section->type);

        if (! $matching) {
            $fallback = $this->validateAndSanitizeSections(
                $this->buildDeterministicSections($business, $verifiedFacts, $galleryImages),
                $galleryImages
            );
            $matching = collect($fallback)->firstWhere('type', $section->type);
        }

        if (! $matching) {
            throw new InvalidArgumentException("No verified facts are available to populate the {$section->type} section.");
        }

        $section->update([
            'heading' => $matching['heading'],
            'content' => $matching['content'],
            'is_approved' => false,
            'last_generated_at' => now(),
        ]);

        return $section->fresh();
    }

    /**
     * Build structured sections purely from verified facts without inventing anything.
     *
     * @param  array<int, array{key: string, label: string, value: string}>  $verifiedFacts
     * @param  array<int, array{id: int, label: string, url: string}>  $galleryImages
     * @return array<int, array{type: string, heading: string, content: array<string, mixed>}>
     */
    public function buildDeterministicSections(Business $business, array $verifiedFacts, array $galleryImages): array
    {
        $map = [];
        foreach ($verifiedFacts as $fact) {
            $map[$fact['key']][] = $fact['value'];
        }

        $first = fn (string $key): ?string => $map[$key][0] ?? null;
        $sections = [];

        $locationLine = collect([$first('city'), $first('country')])->filter()->implode(', ');
        $heroDescription = $first('description') ?: ($locationLine !== '' ? "Serving {$locationLine}." : '');
        $highlights = array_values(array_filter([
            $locationLine !== '' ? $locationLine : null,
            $first('opening_hours'),
            $first('phone'),
        ]));

        $sections[] = [
            'type' => 'hero',
            'heading' => $first('business_name') ?: $business->name,
            'content' => array_filter([
                'tagline' => $first('category') ?: $locationLine,
                'description' => $heroDescription,
                'cta_label' => 'Contact Us',
                'highlights' => $highlights,
            ], fn ($v) => $v !== null && $v !== '' && $v !== []),
        ];

        if ($first('description')) {
            $sections[] = [
                'type' => 'about',
                'heading' => 'About Us',
                'content' => [
                    'description' => $first('description'),
                ],
            ];
        }

        if (! empty($map['services'])) {
            $items = $this->splitListItems($map['services']);
            if ($items !== []) {
                $sections[] = [
                    'type' => 'services',
                    'heading' => 'Our Services',
                    'content' => ['items' => $items],
                ];
            }
        }

        if (! empty($map['menu_items']) || ! empty($map['pricing'])) {
            $items = $this->splitListItems(array_merge($map['menu_items'] ?? [], $map['pricing'] ?? []));
            $sections[] = [
                'type' => 'menu',
                'heading' => 'Menu & Pricing',
                'content' => [
                    'summary' => $first('pricing') ?? '',
                    'items' => $items,
                ],
            ];
        }

        if ($galleryImages !== []) {
            $sections[] = [
                'type' => 'gallery',
                'heading' => 'Gallery',
                'content' => [
                    'images' => array_map(fn (array $img) => [
                        'id' => $img['id'],
                        'url' => $img['url'],
                        'caption' => $img['label'],
                    ], $galleryImages),
                ],
            ];
        }

        $socialLinks = array_values(array_filter([
            $first('social_instagram'),
            $first('social_facebook'),
            $first('website_url'),
        ]));

        if ($first('phone') || $first('email') || $first('opening_hours') || $socialLinks !== []) {
            $sections[] = [
                'type' => 'contact',
                'heading' => 'Contact Us',
                'content' => array_filter([
                    'phone' => $first('phone'),
                    'email' => $first('email'),
                    'opening_hours' => $first('opening_hours'),
                    'social_links' => $socialLinks,
                ], fn ($v) => $v !== null && $v !== '' && $v !== []),
            ];
        }

        if ($first('address') || $first('city') || $first('country')) {
            $sections[] = [
                'type' => 'location',
                'heading' => 'Location',
                'content' => array_filter([
                    'address' => $first('address'),
                    'city' => $first('city'),
                    'country' => $first('country'),
                ], fn ($v) => $v !== null && $v !== ''),
            ];
        }

        return $sections;
    }

    /**
     * Validate section structure and strip any raw HTML tags.
     *
     * @param  array<int, mixed>  $sections
     * @param  array<int, array{id: int, label: string, url: string}>  $galleryImages
     * @return array<int, array{type: string, heading: string, content: array<string, mixed>}>
     */
    public function validateAndSanitizeSections(array $sections, array $galleryImages): array
    {
        $validImageUrls = collect($galleryImages)->pluck('url')->all();
        $clean = [];

        foreach ($sections as $section) {
            if (! is_array($section)) {
                continue;
            }

            $type = strtolower(trim((string) ($section['type'] ?? '')));
            if (! in_array($type, self::SUPPORTED_SECTION_TYPES, true)) {
                continue;
            }

            $heading = $this->sanitizeText((string) ($section['heading'] ?? Str::headline($type)));
            $rawContent = is_array($section['content'] ?? null) ? $section['content'] : [];
            $content = $this->sanitizeContentArray($rawContent);

            if ($type === 'gallery') {
                $images = [];
                foreach (($content['images'] ?? []) as $img) {
                    if (is_array($img) && ! empty($img['url']) && in_array($img['url'], $validImageUrls, true)) {
                        $images[] = [
                            'id' => (int) ($img['id'] ?? 0),
                            'url' => $img['url'],
                            'caption' => (string) ($img['caption'] ?? ''),
                        ];
                    }
                }
                if ($images === [] && $galleryImages !== []) {
                    $images = array_map(fn (array $img) => [
                        'id' => $img['id'],
                        'url' => $img['url'],
                        'caption' => $img['label'],
                    ], $galleryImages);
                }
                if ($images === []) {
                    continue;
                }
                $content = ['images' => $images];
            }

            $clean[] = [
                'type' => $type,
                'heading' => $heading,
                'content' => $content,
            ];
        }

        return $clean;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function sanitizeContentArray(array $data): array
    {
        $result = [];
        foreach ($data as $key => $value) {
            $cleanKey = preg_replace('/[^a-z0-9_]/i', '', (string) $key) ?? '';
            if ($cleanKey === '') {
                continue;
            }

            if (is_string($value)) {
                $result[$cleanKey] = $this->sanitizeText($value);
            } elseif (is_array($value)) {
                $result[$cleanKey] = array_values(array_map(function ($item) {
                    if (is_array($item)) {
                        return $this->sanitizeContentArray($item);
                    }

                    return is_string($item) ? $this->sanitizeText($item) : $item;
                }, $value));
            } elseif (is_int($value) || is_float($value) || is_bool($value)) {
                $result[$cleanKey] = $value;
            }
        }

        return $result;
    }

    private function sanitizeText(string $text): string
    {
        return trim(strip_tags($text));
    }

    /**
     * @param  array<int, string>  $rawValues
     * @return array<int, string>
     */
    private function splitListItems(array $rawValues): array
    {
        $items = [];
        foreach ($rawValues as $value) {
            $parts = preg_split('/[\r\n,;]+/', $value) ?: [];
            foreach ($parts as $part) {
                $trimmed = $this->sanitizeText($part);
                if ($trimmed !== '') {
                    $items[] = $trimmed;
                }
            }
        }

        return array_values(array_unique($items));
    }

    private function generateUniqueWebsiteSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'site';
        $slug = $base;
        $counter = 2;

        while (Website::where('slug', $slug)->exists()) {
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        return $slug;
    }

    public function moveSection(WebsiteSection $section, string $direction): void
    {
        $sections = $section->website->sections()->orderBy('sort_order')->orderBy('id')->get()->values();
        $index = $sections->search(fn (WebsiteSection $item) => $item->id === $section->id);

        if ($index === false) {
            return;
        }

        $swapIndex = $direction === 'up' ? $index - 1 : $index + 1;
        if ($swapIndex < 0 || $swapIndex >= $sections->count()) {
            return;
        }

        $ordered = $sections->all();
        [$ordered[$index], $ordered[$swapIndex]] = [$ordered[$swapIndex], $ordered[$index]];

        DB::transaction(function () use ($ordered): void {
            foreach ($ordered as $position => $item) {
                $item->update(['sort_order' => $position + 1]);
            }
        });
    }

    public function addSection(Website $website, string $type): WebsiteSection
    {
        if (! in_array($type, self::SUPPORTED_SECTION_TYPES, true)) {
            throw new InvalidArgumentException("Unsupported section type: {$type}");
        }

        $business = $website->business;
        $verifiedFacts = $this->getVerifiedFacts($business);
        $galleryImages = $this->getGalleryImages($business);

        $deterministic = $this->validateAndSanitizeSections(
            $this->buildDeterministicSections($business, $verifiedFacts, $galleryImages),
            $galleryImages
        );

        $match = collect($deterministic)->firstWhere('type', $type);

        $defaultByType = [
            'hero' => ['heading' => $business->name, 'content' => ['tagline' => $business->category ?? '', 'description' => $business->description ?? '', 'cta_label' => 'Contact Us']],
            'about' => ['heading' => 'About Us', 'content' => ['description' => $business->description ?? '']],
            'services' => ['heading' => 'Our Services', 'content' => ['summary' => '', 'items' => []]],
            'menu' => ['heading' => 'Menu & Pricing', 'content' => ['summary' => '', 'items' => []]],
            'gallery' => ['heading' => 'Gallery', 'content' => ['images' => array_map(fn (array $img) => ['id' => $img['id'], 'url' => $img['url'], 'caption' => $img['label']], $galleryImages)]],
            'contact' => ['heading' => 'Contact Us', 'content' => []],
            'location' => ['heading' => 'Location', 'content' => array_filter(['city' => $business->city, 'country' => $business->country])],
        ];

        $payload = $match ?? $defaultByType[$type];
        $nextOrder = ((int) $website->sections()->max('sort_order')) + 1;

        return WebsiteSection::create([
            'website_id' => $website->id,
            'type' => $type,
            'heading' => $payload['heading'],
            'content' => $payload['content'],
            'sort_order' => $nextOrder,
            'is_approved' => false,
            'is_visible' => true,
            'last_generated_at' => now(),
        ]);
    }

    public function deleteSection(WebsiteSection $section): void
    {
        $website = $section->website;
        $section->delete();

        $remaining = $website->sections()->orderBy('sort_order')->orderBy('id')->get();
        foreach ($remaining as $index => $item) {
            $item->update(['sort_order' => $index + 1]);
        }
    }
}
