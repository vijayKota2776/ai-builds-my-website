<?php

namespace App\Http\Controllers;

use App\Models\Business;
use App\Models\Website;
use App\Models\WebsiteInquiry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class InquiryController extends Controller
{
    public function index(Business $business): View
    {
        Gate::authorize('view', $business);

        $inquiries = $business->inquiries()->with('website')->latest()->get();

        return view('inquiries.index', compact('business', 'inquiries'));
    }

    public function storePublic(Request $request, string $slug): RedirectResponse
    {
        $website = Website::query()
            ->where('slug', $slug)
            ->where('status', Website::STATUS_PUBLISHED)
            ->firstOrFail();

        $validated = $request->validate([
            'visitor_name' => ['required', 'string', 'max:120'],
            'visitor_email' => ['nullable', 'required_without:visitor_phone', 'email', 'max:255'],
            'visitor_phone' => ['nullable', 'required_without:visitor_email', 'string', 'max:40'],
            'message' => ['required', 'string', 'max:2000'],
        ]);

        WebsiteInquiry::create([
            'business_id' => $website->business_id,
            'website_id' => $website->id,
            'visitor_name' => trim(strip_tags($validated['visitor_name'])),
            'visitor_email' => ! empty($validated['visitor_email']) ? trim(strip_tags($validated['visitor_email'])) : null,
            'visitor_phone' => ! empty($validated['visitor_phone']) ? trim(strip_tags($validated['visitor_phone'])) : null,
            'message' => trim(strip_tags($validated['message'])),
            'status' => WebsiteInquiry::STATUS_NEW,
        ]);

        return redirect(route('sites.public', $website->slug) . '#section-contact')
            ->with('inquiry_sent', 'Thank you! Your message has been sent to ' . $website->title . '.');
    }

    public function updateStatus(Request $request, Business $business, WebsiteInquiry $inquiry): RedirectResponse
    {
        Gate::authorize('update', $business);
        abort_unless($inquiry->business_id === $business->id, 404);

        $validated = $request->validate([
            'status' => ['required', 'in:new,read,archived'],
        ]);

        $inquiry->update(['status' => $validated['status']]);

        return redirect()
            ->route('businesses.inquiries.index', $business)
            ->with('status', 'Inquiry status updated.');
    }

    public function destroy(Business $business, WebsiteInquiry $inquiry): RedirectResponse
    {
        Gate::authorize('update', $business);
        abort_unless($inquiry->business_id === $business->id, 404);

        $inquiry->delete();

        return redirect()
            ->route('businesses.inquiries.index', $business)
            ->with('status', 'Inquiry deleted.');
    }
}
