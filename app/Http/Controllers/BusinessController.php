<?php

namespace App\Http\Controllers;

use App\Models\Business;
use App\Services\BusinessService;
use App\Services\WebsiteAnalyticsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class BusinessController extends Controller
{
    public function __construct(
        private readonly BusinessService $businessService,
        private readonly WebsiteAnalyticsService $analyticsService,
    ) {
    }

    public function index(Request $request): View
    {
        $businesses = $request->user()
            ->businesses()
            ->withCount(['sources', 'facts', 'websites'])
            ->latest()
            ->get();

        return view('businesses.index', compact('businesses'));
    }

    public function create(): View
    {
        return view('businesses.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:120'],
            'city' => ['nullable', 'string', 'max:120'],
            'country' => ['nullable', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);

        $business = $this->businessService->createBusiness($request->user(), $validated);

        return redirect()
            ->route('businesses.show', $business)
            ->with('status', 'Business profile created. Add sources next to extract verified facts.');
    }

    public function show(Business $business): View
    {
        Gate::authorize('view', $business);

        $business->load([
            'sources' => fn ($q) => $q->latest(),
            'facts' => fn ($q) => $q->with('source')->latest(),
            'websites' => fn ($q) => $q->latest(),
        ]);

        $stats = [
            'sources_count' => $business->sources->count(),
            'extracted_sources_count' => $business->sources->where('extraction_status', 'extracted')->count(),
            'confirmed_facts_count' => $business->facts->where('verification_status', 'confirmed')->count(),
            'conflicts_count' => $business->facts->where('conflict_status', 'conflict')->count(),
            'websites_count' => $business->websites->count(),
            'new_inquiries_count' => $business->inquiries()->where('status', 'new')->count(),
        ];

        $analytics = $this->analyticsService->getBusinessSummary($business);

        return view('businesses.show', compact('business', 'stats', 'analytics'));
    }

    public function edit(Business $business): View
    {
        Gate::authorize('update', $business);

        return view('businesses.edit', compact('business'));
    }

    public function update(Request $request, Business $business): RedirectResponse
    {
        Gate::authorize('update', $business);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:120'],
            'city' => ['nullable', 'string', 'max:120'],
            'country' => ['nullable', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);

        $this->businessService->updateBusiness($business, $request->user(), $validated);

        return redirect()
            ->route('businesses.show', $business)
            ->with('status', 'Business profile updated.');
    }

    public function destroy(Business $business): RedirectResponse
    {
        Gate::authorize('delete', $business);

        $business->delete();

        return redirect()
            ->route('businesses.index')
            ->with('status', 'Business deleted.');
    }
}
