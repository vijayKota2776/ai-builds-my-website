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

    public const SUPPORTED_LANGUAGES = [
        'en' => 'English',
        'hi' => 'Hindi',
        'mr' => 'Marathi',
        'es' => 'Spanish',
        'fr' => 'French',
        'de' => 'German',
        'ar' => 'Arabic',
    ];

    /**
     * Localized static UI chrome labels for rendered websites.
     *
     * @return array<string, string>
     */
    public static function localizedLabels(string $language): array
    {
        $translations = [
            'hi' => [
                'get_in_touch' => 'संपर्क करें',
                'hours' => 'समय',
                'call_us' => 'कॉल करें',
                'location' => 'स्थान',
                'our_story' => 'हमारी कहानी',
                'what_we_offer' => 'हमारी सेवाएँ',
                'offerings_pricing' => 'मेनू और मूल्य',
                'photos' => 'फ़ोटो गैलरी',
                'reach_out' => 'संपर्क सूत्र',
                'phone' => 'फ़ोन',
                'email' => 'ईमेल',
                'opening_hours' => 'खुलने का समय',
                'tap_to_call' => 'कॉल करने के लिए टैप करें',
                'send_message' => 'संदेश भेजें',
                'visit_us' => 'हमसे मिलें',
                'open_maps' => 'Google Maps में खोलें',
                'send_us_message' => 'हमें संदेश भेजें',
                'send_inquiry' => 'पूछताछ भेजें',
                'your_name' => 'आपका नाम',
                'message' => 'संदेश',
            ],
            'mr' => [
                'get_in_touch' => 'संपर्क साधा',
                'hours' => 'वेळ',
                'call_us' => 'कॉल करा',
                'location' => 'ठिकाण',
                'our_story' => 'आमची ओळख',
                'what_we_offer' => 'आमच्या सेवा',
                'offerings_pricing' => 'मेनू आणि दर',
                'photos' => 'गॅलरी',
                'reach_out' => 'संपर्क',
                'phone' => 'फोन',
                'email' => 'ईमेल',
                'opening_hours' => 'वेळापत्रक',
                'tap_to_call' => 'कॉल करण्यासाठी टॅप करा',
                'send_message' => 'संदेश पाठवा',
                'visit_us' => 'भेट द्या',
                'open_maps' => 'Google Maps वर पहा',
                'send_us_message' => 'आम्हाला संदेश पाठवा',
                'send_inquiry' => 'चौकशी पाठवा',
                'your_name' => 'तुमचे नाव',
                'message' => 'संदेश',
            ],
            'es' => [
                'get_in_touch' => 'Contáctanos',
                'hours' => 'Horario',
                'call_us' => 'Llámanos',
                'location' => 'Ubicación',
                'our_story' => 'Nuestra Historia',
                'what_we_offer' => 'Lo Que Ofrecemos',
                'offerings_pricing' => 'Menú y Precios',
                'photos' => 'Galería',
                'reach_out' => 'Contacto',
                'phone' => 'Teléfono',
                'email' => 'Correo',
                'opening_hours' => 'Horario de Atención',
                'tap_to_call' => 'Toca para llamar',
                'send_message' => 'Enviar un mensaje',
                'visit_us' => 'Visítanos',
                'open_maps' => 'Abrir en Google Maps',
                'send_us_message' => 'Envíanos un Mensaje',
                'send_inquiry' => 'Enviar Consulta',
                'your_name' => 'Tu Nombre',
                'message' => 'Mensaje',
            ],
            'fr' => [
                'get_in_touch' => 'Nous Contacter',
                'hours' => 'Horaires',
                'call_us' => 'Appelez-nous',
                'location' => 'Adresse',
                'our_story' => 'Notre Histoire',
                'what_we_offer' => 'Nos Services',
                'offerings_pricing' => 'Menu et Tarifs',
                'photos' => 'Galerie',
                'reach_out' => 'Contact',
                'phone' => 'Téléphone',
                'email' => 'E-mail',
                'opening_hours' => 'Heures d’ouverture',
                'tap_to_call' => 'Appuyer pour appeler',
                'send_message' => 'Envoyer un message',
                'visit_us' => 'Nous Rendre Visite',
                'open_maps' => 'Ouvrir dans Google Maps',
                'send_us_message' => 'Envoyez-nous un Message',
                'send_inquiry' => 'Envoyer la Demande',
                'your_name' => 'Votre Nom',
                'message' => 'Message',
            ],
            'de' => [
                'get_in_touch' => 'Kontakt',
                'hours' => 'Öffnungszeiten',
                'call_us' => 'Anrufen',
                'location' => 'Standort',
                'our_story' => 'Über Uns',
                'what_we_offer' => 'Unsere Leistungen',
                'offerings_pricing' => 'Menü & Preise',
                'photos' => 'Galerie',
                'reach_out' => 'Kontaktieren Sie uns',
                'phone' => 'Telefon',
                'email' => 'E-Mail',
                'opening_hours' => 'Öffnungszeiten',
                'tap_to_call' => 'Zum Anrufen tippen',
                'send_message' => 'Nachricht senden',
                'visit_us' => 'Besuchen Sie uns',
                'open_maps' => 'In Google Maps öffnen',
                'send_us_message' => 'Nachricht Senden',
                'send_inquiry' => 'Anfrage Senden',
                'your_name' => 'Ihr Name',
                'message' => 'Nachricht',
            ],
            'ar' => [
                'get_in_touch' => 'تواصل معنا',
                'hours' => 'ساعات العمل',
                'call_us' => 'اتصل بنا',
                'location' => 'الموقع',
                'our_story' => 'قصتنا',
                'what_we_offer' => 'خدماتنا',
                'offerings_pricing' => 'القائمة والأسعار',
                'photos' => 'معرض الصور',
                'reach_out' => 'تواصل معنا',
                'phone' => 'الهاتف',
                'email' => 'البريد الإلكتروني',
                'opening_hours' => 'ساعات العمل',
                'tap_to_call' => 'انقر للاتصال',
                'send_message' => 'إرسال رسالة',
                'visit_us' => 'زورونا',
                'open_maps' => 'افتح في خرائط جوجل',
                'send_us_message' => 'أرسل لنا رسالة',
                'send_inquiry' => 'إرسال استفسار',
                'your_name' => 'الاسم',
                'message' => 'الرسالة',
            ],
        ];

        $defaults = [
            'get_in_touch' => 'Get in Touch',
            'hours' => 'Hours',
            'call_us' => 'Call Us',
            'location' => 'Location',
            'our_story' => 'Our Story',
            'what_we_offer' => 'What We Offer',
            'offerings_pricing' => 'Offerings & Pricing',
            'photos' => 'Photos',
            'reach_out' => 'Reach Out',
            'phone' => 'Phone',
            'email' => 'Email',
            'opening_hours' => 'Opening Hours',
            'tap_to_call' => 'Tap to call',
            'send_message' => 'Send a message',
            'visit_us' => 'Visit Us',
            'open_maps' => 'Open in Google Maps',
            'send_us_message' => 'Send Us a Message',
            'send_inquiry' => 'Send Inquiry',
            'your_name' => 'Your Name',
            'message' => 'Message',
        ];

        return array_merge($defaults, $translations[$language] ?? []);
    }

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

    public function generateWebsite(
        Business $business,
        bool $useAi = true,
        string $theme = 'modern',
        string $language = 'en'
    ): Website {
        if ($this->hasUnresolvedConflicts($business)) {
            throw new InvalidArgumentException('Please resolve conflicting business facts before generating the website.');
        }

        $verifiedFacts = $this->getVerifiedFacts($business);
        if ($verifiedFacts === []) {
            throw new InvalidArgumentException('Please confirm at least one business fact before generating a website.');
        }

        $language = array_key_exists($language, self::SUPPORTED_LANGUAGES) ? $language : 'en';
        $languageName = self::SUPPORTED_LANGUAGES[$language];
        $galleryImages = $this->getGalleryImages($business);

        $rawSections = $useAi
            ? $this->geminiService->generateWebsiteSections($business, $verifiedFacts, $galleryImages, null, $languageName)
            : $this->buildDeterministicSections($business, $verifiedFacts, $galleryImages);

        $validatedSections = $this->validateAndSanitizeSections($rawSections, $galleryImages);
        if ($validatedSections === []) {
            $validatedSections = $this->validateAndSanitizeSections(
                $this->buildDeterministicSections($business, $verifiedFacts, $galleryImages),
                $galleryImages
            );
        }

        return DB::transaction(function () use ($business, $theme, $language, $validatedSections): Website {
            $website = $business->websites()->latest()->first();

            if (! $website) {
                $website = Website::create([
                    'business_id' => $business->id,
                    'title' => $business->name,
                    'slug' => $this->generateUniqueWebsiteSlug($business->name),
                    'status' => Website::STATUS_DRAFT,
                    'theme' => $theme,
                    'language' => $language,
                ]);
            } else {
                $website->update([
                    'title' => $business->name,
                    'theme' => $theme,
                    'language' => $language,
                ]);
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

        $languageName = self::SUPPORTED_LANGUAGES[$website->language ?? 'en'] ?? 'English';

        $rawSections = $useAi
            ? $this->geminiService->generateWebsiteSections($business, $verifiedFacts, $galleryImages, $section->type, $languageName)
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

    public function translateWebsite(Website $website, string $language): Website
    {
        if (! array_key_exists($language, self::SUPPORTED_LANGUAGES)) {
            throw new InvalidArgumentException("Unsupported language: {$language}");
        }

        $business = $website->business;
        $galleryImages = $this->getGalleryImages($business);
        $existingSections = $website->sections()->orderBy('sort_order')->get();

        $payload = $existingSections->map(fn (WebsiteSection $section) => [
            'type' => $section->type,
            'heading' => $section->heading,
            'content' => $section->content,
        ])->values()->all();

        $translatedRaw = $this->geminiService->translateWebsiteSections(
            $business,
            $payload,
            self::SUPPORTED_LANGUAGES[$language]
        );

        $validated = $this->validateAndSanitizeSections($translatedRaw, $galleryImages);

        return DB::transaction(function () use ($website, $language, $existingSections, $validated): Website {
            $website->update(['language' => $language]);

            $byType = collect($validated)->keyBy('type');
            foreach ($existingSections as $section) {
                if ($byType->has($section->type)) {
                    $translated = $byType->get($section->type);
                    $section->update([
                        'heading' => $translated['heading'],
                        'content' => $translated['content'],
                        'last_generated_at' => now(),
                    ]);
                }
            }

            return $website->fresh(['sections']);
        });
    }
}
