<?php

namespace App\Http\Controllers;

use App\Models\Business;
use App\Models\BusinessFact;
use App\Services\FactVerificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class FactController extends Controller
{
    public function __construct(private readonly FactVerificationService $factService)
    {
    }

    public function index(Business $business): View
    {
        Gate::authorize('view', $business);

        $this->factService->ensureRequiredFactPlaceholders($business);

        $facts = $business->facts()->with('source')->orderBy('fact_key')->latest()->get();

        $conflicts = $facts
            ->where('conflict_status', BusinessFact::CONFLICT_FOUND)
            ->where('verification_status', '!=', BusinessFact::VERIFICATION_REJECTED)
            ->groupBy('fact_key');

        $missingFacts = $facts
            ->where('extraction_status', BusinessFact::EXTRACTION_MISSING);

        $confirmedFacts = $facts
            ->where('verification_status', BusinessFact::VERIFICATION_CONFIRMED)
            ->where('conflict_status', '!=', BusinessFact::CONFLICT_FOUND);

        $pendingFacts = $facts
            ->where('verification_status', BusinessFact::VERIFICATION_UNVERIFIED)
            ->where('extraction_status', '!=', BusinessFact::EXTRACTION_MISSING)
            ->where('conflict_status', '!=', BusinessFact::CONFLICT_FOUND);

        $rejectedFacts = $facts
            ->where('verification_status', BusinessFact::VERIFICATION_REJECTED);

        return view('facts.index', compact(
            'business',
            'conflicts',
            'missingFacts',
            'confirmedFacts',
            'pendingFacts',
            'rejectedFacts'
        ));
    }

    public function extract(Business $business): RedirectResponse
    {
        Gate::authorize('update', $business);

        $result = $this->factService->extractFactsForBusiness($business);

        if (! empty($result['errors'])) {
            return redirect()
                ->route('businesses.facts.index', $business)
                ->with('error', implode(' | ', $result['errors']));
        }

        $message = "Extracted {$result['extracted_count']} fact(s).";
        if ($result['conflicts_count'] > 0) {
            $message .= " Found {$result['conflicts_count']} conflicting field(s) requiring your confirmation.";
        }

        return redirect()
            ->route('businesses.facts.index', $business)
            ->with('status', $message);
    }

    public function store(Request $request, Business $business): RedirectResponse
    {
        Gate::authorize('update', $business);

        $validated = $request->validate([
            'fact_key' => ['required', 'string', 'max:64', 'regex:/^[a-z0-9_]+$/'],
            'fact_label' => ['required', 'string', 'max:120'],
            'fact_value' => ['required', 'string', 'max:4000'],
        ]);

        $this->factService->addManualFact($business, $request->user(), $validated);

        return redirect()
            ->route('businesses.facts.index', $business)
            ->with('status', "Confirmed \"{$validated['fact_label']}\".");
    }

    public function confirm(Request $request, Business $business, BusinessFact $fact): RedirectResponse
    {
        Gate::authorize('update', $business);
        abort_unless($fact->business_id === $business->id, 404);

        $validated = $request->validate([
            'fact_value' => ['nullable', 'string', 'max:4000'],
        ]);

        $editedValue = array_key_exists('fact_value', $validated) && $validated['fact_value'] !== null
            ? $validated['fact_value']
            : $fact->fact_value;

        if (blank($editedValue)) {
            return back()->withErrors(['fact_value' => 'Please enter a value before confirming this fact.']);
        }

        $this->factService->confirmFact($fact, $request->user(), $editedValue);

        return redirect()
            ->route('businesses.facts.index', $business)
            ->with('status', "Confirmed \"{$fact->fact_label}\".");
    }

    public function reject(Business $business, BusinessFact $fact): RedirectResponse
    {
        Gate::authorize('update', $business);
        abort_unless($fact->business_id === $business->id, 404);

        $this->factService->rejectFact($fact);

        return redirect()
            ->route('businesses.facts.index', $business)
            ->with('status', "Rejected \"{$fact->fact_label}\".");
    }
}
