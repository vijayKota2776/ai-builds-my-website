<?php

namespace App\Http\Controllers;

use App\Models\Business;
use App\Models\Website;
use App\Models\WebsiteSection;
use App\Services\AI\GeminiException;
use App\Services\WebsiteGenerationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use InvalidArgumentException;

class WebsiteController extends Controller
{
    public function __construct(private readonly WebsiteGenerationService $generationService)
    {
    }

    public function show(Business $business): View
    {
        Gate::authorize('view', $business);

        $website = $business->websites()->with(['sections', 'versions'])->latest()->first();
        $hasConflicts = $this->generationService->hasUnresolvedConflicts($business);
        $verifiedFactsCount = count($this->generationService->getVerifiedFacts($business));
        $geminiConfigured = filled(config('services.gemini.api_key'));
        $languages = WebsiteGenerationService::SUPPORTED_LANGUAGES;

        return view('websites.editor', compact(
            'business',
            'website',
            'hasConflicts',
            'verifiedFactsCount',
            'geminiConfigured',
            'languages'
        ));
    }

    public function generate(Request $request, Business $business): RedirectResponse
    {
        Gate::authorize('update', $business);

        $validated = $request->validate([
            'mode' => ['nullable', 'in:ai,deterministic'],
            'theme' => ['nullable', 'in:modern,warm,minimal,emerald'],
            'language' => ['nullable', Rule::in(array_keys(WebsiteGenerationService::SUPPORTED_LANGUAGES))],
        ]);

        $useAi = ($validated['mode'] ?? 'ai') === 'ai';
        $theme = $validated['theme'] ?? 'modern';
        $language = $validated['language'] ?? 'en';

        try {
            $this->generationService->generateWebsite($business, $useAi, $theme, $language);
        } catch (GeminiException|InvalidArgumentException $e) {
            return redirect()
                ->route('businesses.websites.show', $business)
                ->with('error', $e->getMessage());
        }

        return redirect()
            ->route('businesses.websites.show', $business)
            ->with('status', 'Website draft generated from verified business facts.');
    }

    public function updateSection(
        Request $request,
        Business $business,
        Website $website,
        WebsiteSection $section
    ): RedirectResponse {
        Gate::authorize('update', $business);
        abort_unless($website->business_id === $business->id && $section->website_id === $website->id, 404);

        $validated = $request->validate([
            'heading' => ['required', 'string', 'max:255'],
            'tagline' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'cta_label' => ['nullable', 'string', 'max:100'],
            'summary' => ['nullable', 'string', 'max:2000'],
            'items_text' => ['nullable', 'string', 'max:5000'],
            'phone' => ['nullable', 'string', 'max:100'],
            'email' => ['nullable', 'string', 'max:255'],
            'opening_hours' => ['nullable', 'string', 'max:500'],
            'social_links_text' => ['nullable', 'string', 'max:2000'],
            'address' => ['nullable', 'string', 'max:500'],
            'city' => ['nullable', 'string', 'max:120'],
            'country' => ['nullable', 'string', 'max:120'],
            'is_visible' => ['nullable', 'boolean'],
            'is_approved' => ['nullable', 'boolean'],
        ]);

        $content = $section->content ?? [];

        foreach (['tagline', 'description', 'cta_label', 'summary', 'phone', 'email', 'opening_hours', 'address', 'city', 'country'] as $field) {
            if ($request->has($field)) {
                $val = trim(strip_tags((string) ($validated[$field] ?? '')));
                if ($val !== '') {
                    $content[$field] = $val;
                } else {
                    unset($content[$field]);
                }
            }
        }

        if ($request->has('items_text')) {
            $lines = array_values(array_filter(array_map(
                fn (string $line) => trim(strip_tags($line)),
                preg_split('/\r\n|\r|\n/', (string) ($validated['items_text'] ?? '')) ?: []
            )));
            $content['items'] = $lines;
        }

        if ($request->has('social_links_text')) {
            $links = array_values(array_filter(array_map(
                fn (string $line) => trim(strip_tags($line)),
                preg_split('/\r\n|\r|\n/', (string) ($validated['social_links_text'] ?? '')) ?: []
            )));
            $content['social_links'] = $links;
        }

        $section->update([
            'heading' => trim(strip_tags($validated['heading'])),
            'content' => $content,
            'is_visible' => $request->boolean('is_visible'),
            'is_approved' => $request->boolean('is_approved'),
        ]);

        return redirect()
            ->route('businesses.websites.show', $business)
            ->with('status', "Updated \"{$section->heading}\" section.");
    }

    public function regenerateSection(
        Request $request,
        Business $business,
        Website $website,
        WebsiteSection $section
    ): RedirectResponse {
        Gate::authorize('update', $business);
        abort_unless($website->business_id === $business->id && $section->website_id === $website->id, 404);

        $useAi = $request->input('mode', 'ai') === 'ai';

        try {
            $this->generationService->regenerateSection($section, $useAi);
        } catch (GeminiException|InvalidArgumentException $e) {
            return redirect()
                ->route('businesses.websites.show', $business)
                ->with('error', $e->getMessage());
        }

        return redirect()
            ->route('businesses.websites.show', $business)
            ->with('status', "Regenerated \"{$section->heading}\" section without altering other sections.");
    }

    public function preview(Business $business, Website $website): View
    {
        Gate::authorize('view', $business);
        abort_unless($website->business_id === $business->id, 404);

        $website->load('sections');
        $sections = $website->sections->where('is_visible', true)->values();
        $isPreview = true;
        $ui = WebsiteGenerationService::localizedLabels($website->language ?? 'en');

        return view('websites.public', compact('business', 'website', 'sections', 'isPreview', 'ui'));
    }

    public function translate(Request $request, Business $business, Website $website): RedirectResponse
    {
        Gate::authorize('update', $business);
        abort_unless($website->business_id === $business->id, 404);

        $validated = $request->validate([
            'language' => ['required', Rule::in(array_keys(WebsiteGenerationService::SUPPORTED_LANGUAGES))],
        ]);

        try {
            $this->generationService->translateWebsite($website, $validated['language']);
        } catch (GeminiException|InvalidArgumentException $e) {
            return redirect()
                ->route('businesses.websites.show', $business)
                ->with('error', $e->getMessage());
        }

        $languageName = WebsiteGenerationService::SUPPORTED_LANGUAGES[$validated['language']];

        return redirect()
            ->route('businesses.websites.show', $business)
            ->with('status', "Translated website sections into {$languageName}.");
    }

    public function updateTheme(Request $request, Business $business, Website $website): RedirectResponse
    {
        Gate::authorize('update', $business);
        abort_unless($website->business_id === $business->id, 404);

        $validated = $request->validate([
            'theme' => ['required', 'in:modern,warm,minimal,emerald'],
        ]);

        $website->update(['theme' => $validated['theme']]);

        return redirect()
            ->route('businesses.websites.show', $business)
            ->with('status', 'Website theme updated.');
    }

    public function moveSection(
        Request $request,
        Business $business,
        Website $website,
        WebsiteSection $section
    ): RedirectResponse {
        Gate::authorize('update', $business);
        abort_unless($website->business_id === $business->id && $section->website_id === $website->id, 404);

        $validated = $request->validate([
            'direction' => ['required', 'in:up,down'],
        ]);

        $this->generationService->moveSection($section, $validated['direction']);

        return redirect()
            ->route('businesses.websites.show', $business)
            ->with('status', 'Updated section order.');
    }

    public function addSection(Request $request, Business $business, Website $website): RedirectResponse
    {
        Gate::authorize('update', $business);
        abort_unless($website->business_id === $business->id, 404);

        $validated = $request->validate([
            'type' => ['required', Rule::in(WebsiteGenerationService::SUPPORTED_SECTION_TYPES)],
        ]);

        $section = $this->generationService->addSection($website, $validated['type']);

        return redirect()
            ->route('businesses.websites.show', $business)
            ->with('status', "Added \"{$section->heading}\" section.");
    }

    public function destroySection(Business $business, Website $website, WebsiteSection $section): RedirectResponse
    {
        Gate::authorize('update', $business);
        abort_unless($website->business_id === $business->id && $section->website_id === $website->id, 404);

        $heading = $section->heading;
        $this->generationService->deleteSection($section);

        return redirect()
            ->route('businesses.websites.show', $business)
            ->with('status', "Removed \"{$heading}\" section.");
    }

    public function exportHtml(Business $business, Website $website): Response
    {
        Gate::authorize('view', $business);
        abort_unless($website->business_id === $business->id, 404);

        $website->load('sections');
        $sections = $website->sections->where('is_visible', true)->values();
        $isPreview = false;
        $isExport = true;
        $inlineCss = $this->loadCompiledCss();
        $ui = WebsiteGenerationService::localizedLabels($website->language ?? 'en');

        $html = view('websites.public', compact('business', 'website', 'sections', 'isPreview', 'isExport', 'inlineCss', 'ui'))->render();

        return response($html, 200, [
            'Content-Type' => 'text/html; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $website->slug . '.html"',
        ]);
    }

    private function loadCompiledCss(): string
    {
        $manifestPath = public_path('build/manifest.json');
        if (! is_file($manifestPath)) {
            return '';
        }

        $manifest = json_decode((string) file_get_contents($manifestPath), true);
        $cssFile = $manifest['resources/css/app.css']['file'] ?? null;
        if (! $cssFile) {
            return '';
        }

        $fullCssPath = public_path('build/' . ltrim($cssFile, '/'));

        return is_file($fullCssPath) ? (string) file_get_contents($fullCssPath) : '';
    }
}
