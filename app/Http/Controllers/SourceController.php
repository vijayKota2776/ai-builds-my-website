<?php

namespace App\Http\Controllers;

use App\Models\Business;
use App\Models\Source;
use App\Services\Extraction\UrlSafetyGuard;
use App\Services\SourceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class SourceController extends Controller
{
    public function __construct(
        private readonly SourceService $sourceService,
        private readonly UrlSafetyGuard $urlSafetyGuard,
    ) {
    }

    public function index(Business $business): View
    {
        Gate::authorize('view', $business);

        $sources = $business->sources()->latest()->get();

        return view('sources.index', compact('business', 'sources'));
    }

    public function storeUrl(Request $request, Business $business): RedirectResponse
    {
        Gate::authorize('update', $business);

        $validated = $request->validate([
            'type' => ['required', Rule::in([Source::TYPE_WEBSITE, Source::TYPE_SOCIAL, Source::TYPE_GOOGLE_BUSINESS])],
            'url' => ['required', 'url', 'max:2000'],
            'label' => ['nullable', 'string', 'max:255'],
        ]);

        $safety = $this->urlSafetyGuard->validate($validated['url']);
        if (! $safety['safe']) {
            return back()
                ->withErrors(['url' => $safety['reason']])
                ->withInput();
        }

        $source = $this->sourceService->createUrlSource($business, $validated);

        if ($source->extraction_status === Source::STATUS_EXTRACTED) {
            return redirect()
                ->route('businesses.sources.index', $business)
                ->with('status', "Extracted content from \"{$source->label}\".");
        }

        return redirect()
            ->route('businesses.sources.index', $business)
            ->with('error', $source->extraction_error ?? 'Could not extract content from that URL.');
    }

    public function storeDocument(Request $request, Business $business): RedirectResponse
    {
        Gate::authorize('update', $business);

        $validated = $request->validate([
            'type' => ['required', Rule::in([Source::TYPE_PDF, Source::TYPE_PRICE_LIST])],
            'document' => ['required', 'file', 'mimes:pdf,txt,csv', 'max:10240'],
            'label' => ['nullable', 'string', 'max:255'],
        ]);

        $source = $this->sourceService->createDocumentSource(
            $business,
            $request->file('document'),
            $validated['type'],
            $validated['label'] ?? null
        );

        if ($source->extraction_status === Source::STATUS_EXTRACTED) {
            return redirect()
                ->route('businesses.sources.index', $business)
                ->with('status', "Uploaded and extracted \"{$source->label}\".");
        }

        return redirect()
            ->route('businesses.sources.index', $business)
            ->with('error', $source->extraction_error ?? 'Document uploaded, but text extraction did not succeed.');
    }

    public function storeImage(Request $request, Business $business): RedirectResponse
    {
        Gate::authorize('update', $business);

        $validated = $request->validate([
            'image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'caption' => ['nullable', 'string', 'max:255'],
            'run_ocr' => ['nullable', 'boolean'],
        ]);

        $source = $this->sourceService->createImageSource(
            $business,
            $request->file('image'),
            $validated['caption'] ?? null,
            $request->boolean('run_ocr')
        );

        return redirect()
            ->route('businesses.sources.index', $business)
            ->with('status', "Uploaded photo \"{$source->label}\".");
    }

    public function storeManual(Request $request, Business $business): RedirectResponse
    {
        Gate::authorize('update', $business);

        $validated = $request->validate([
            'label' => ['required', 'string', 'max:255'],
            'content' => ['required', 'string', 'max:20000'],
        ]);

        $source = $this->sourceService->createManualNoteSource(
            $business,
            $validated['label'],
            $validated['content']
        );

        return redirect()
            ->route('businesses.sources.index', $business)
            ->with('status', "Saved manual business details \"{$source->label}\".");
    }

    public function reextract(Business $business, Source $source): RedirectResponse
    {
        Gate::authorize('update', $business);
        abort_unless($source->business_id === $business->id, 404);

        $updated = $this->sourceService->extractSource($source);

        if ($updated->extraction_status === Source::STATUS_EXTRACTED && empty($updated->extraction_error)) {
            return redirect()
                ->route('businesses.sources.index', $business)
                ->with('status', "Extracted \"{$updated->label}\" successfully.");
        }

        return redirect()
            ->route('businesses.sources.index', $business)
            ->with('error', $updated->extraction_error ?? 'Extraction failed.');
    }

    public function destroy(Business $business, Source $source): RedirectResponse
    {
        Gate::authorize('update', $business);
        abort_unless($source->business_id === $business->id, 404);

        $this->sourceService->deleteSource($source);

        return redirect()
            ->route('businesses.sources.index', $business)
            ->with('status', 'Source removed.');
    }

    public function media(Source $source): BinaryFileResponse
    {
        abort_unless(
            $source->type === Source::TYPE_IMAGE
                && $source->file_path
                && Storage::disk('public')->exists($source->file_path),
            404
        );

        return response()->file(Storage::disk('public')->path($source->file_path));
    }
}
