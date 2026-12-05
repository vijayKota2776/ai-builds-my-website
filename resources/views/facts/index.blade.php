@extends('layouts.app')

@section('title', 'Fact Verification - ' . $business->name)

@section('content')
<div class="mb-8 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
    <div>
        <a href="{{ route('businesses.show', $business) }}" class="text-sm text-indigo-600 hover:underline">&larr; Back to {{ $business->name }}</a>
        <h1 class="mt-2 text-2xl font-bold text-slate-900">Fact Verification &amp; Conflict Resolution</h1>
        <p class="mt-1 text-sm text-slate-600">
            Review extracted facts, resolve conflicting values across sources, and supply missing details. Only confirmed facts are used to generate your website.
        </p>
    </div>
    <div class="flex items-center gap-3 shrink-0">
        <a href="{{ route('businesses.sources.index', $business) }}"
           class="px-4 py-2 rounded-lg border border-slate-300 bg-white text-sm font-medium text-slate-700 hover:bg-slate-50">
            Manage Sources
        </a>
        <form method="POST" action="{{ route('businesses.facts.extract', $business) }}">
            @csrf
            <button type="submit" class="px-4 py-2 rounded-lg bg-indigo-600 text-white text-sm font-semibold hover:bg-indigo-700 cursor-pointer">
                Extract Facts with AI
            </button>
        </form>
    </div>
</div>

@if ($conflicts->isNotEmpty())
    <div class="mb-8 rounded-2xl border-2 border-amber-300 bg-amber-50 p-6">
        <h2 class="text-lg font-bold text-amber-900">Conflicting Information Found ({{ $conflicts->count() }})</h2>
        <p class="mt-1 text-sm text-amber-800">
            Multiple sources reported different values. Select and confirm the accurate value to resolve each conflict.
        </p>

        <div class="mt-5 space-y-5">
            @foreach ($conflicts as $key => $group)
                <div class="bg-white rounded-xl border border-amber-200 p-4">
                    <div class="text-sm font-bold text-slate-900 mb-3">
                        {{ $group->first()->fact_label }} <span class="text-xs font-normal text-slate-500">({{ $key }})</span>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                        @foreach ($group as $option)
                            <form method="POST" action="{{ route('businesses.facts.confirm', [$business, $option]) }}"
                                  class="border border-slate-200 rounded-lg p-3 flex flex-col justify-between gap-3">
                                @csrf
                                <div>
                                    <div class="text-xs font-semibold text-indigo-600">
                                        Source: {{ $option->source ? $option->source->label : 'Owner Profile' }}
                                    </div>
                                    <input type="text" name="fact_value" value="{{ $option->fact_value }}"
                                           class="mt-1.5 w-full rounded border border-slate-300 px-2.5 py-1.5 text-sm text-slate-900">
                                </div>
                                <button type="submit" class="px-3 py-1.5 rounded-lg bg-amber-600 text-white text-xs font-semibold hover:bg-amber-700 cursor-pointer self-start">
                                    Confirm This Value
                                </button>
                            </form>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>
    </div>
@endif

@if ($missingFacts->isNotEmpty())
    <div class="mb-8 bg-white rounded-2xl border border-slate-200 p-6 shadow-xs">
        <h2 class="text-lg font-semibold text-slate-900">Missing Essential Information</h2>
        <p class="mt-1 text-sm text-slate-600">
            These details were not found in your sources. Enter them directly instead of letting AI guess.
        </p>
        <div class="mt-4 grid grid-cols-1 md:grid-cols-2 gap-4">
            @foreach ($missingFacts as $missing)
                <form method="POST" action="{{ route('businesses.facts.confirm', [$business, $missing]) }}"
                      class="rounded-xl border border-slate-200 p-4 space-y-3">
                    @csrf
                    <label class="block text-sm font-semibold text-slate-800">{{ $missing->fact_label }}</label>
                    <input type="text" name="fact_value" placeholder="Enter {{ strtolower($missing->fact_label) }}..." required
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <button type="submit" class="px-3.5 py-1.5 rounded-lg bg-indigo-600 text-white text-xs font-semibold hover:bg-indigo-700 cursor-pointer">
                        Save &amp; Confirm
                    </button>
                </form>
            @endforeach
        </div>
    </div>
@endif

@if ($pendingFacts->isNotEmpty())
    <div class="mb-8 bg-white rounded-2xl border border-slate-200 p-6 shadow-xs">
        <h2 class="text-lg font-semibold text-slate-900">Pending Review ({{ $pendingFacts->count() }})</h2>
        <p class="mt-1 text-sm text-slate-600">Review extracted values before approving them for website generation.</p>
        <div class="mt-4 divide-y divide-slate-100">
            @foreach ($pendingFacts as $fact)
                <div class="py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <form method="POST" action="{{ route('businesses.facts.confirm', [$business, $fact]) }}" class="flex-1 flex flex-col sm:flex-row gap-3 sm:items-center">
                        @csrf
                        <div class="sm:w-44 shrink-0">
                            <div class="text-xs font-semibold uppercase text-slate-500">{{ $fact->fact_label }}</div>
                            <div class="text-xs text-slate-400">{{ $fact->source ? $fact->source->label : 'Manual' }}</div>
                        </div>
                        <input type="text" name="fact_value" value="{{ $fact->fact_value }}"
                               class="flex-1 rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
                        <button type="submit" class="px-3.5 py-1.5 rounded-lg bg-emerald-600 text-white text-xs font-semibold hover:bg-emerald-700 cursor-pointer shrink-0">
                            Confirm
                        </button>
                    </form>
                    <form method="POST" action="{{ route('businesses.facts.reject', [$business, $fact]) }}">
                        @csrf
                        <button type="submit" class="px-3 py-1.5 rounded-lg border border-rose-200 text-xs font-medium text-rose-700 hover:bg-rose-50 cursor-pointer">
                            Reject
                        </button>
                    </form>
                </div>
            @endforeach
        </div>
    </div>
@endif

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200 p-6 shadow-xs">
        <h2 class="text-lg font-semibold text-slate-900">Confirmed Facts ({{ $confirmedFacts->count() }})</h2>
        @if ($confirmedFacts->isEmpty())
            <p class="mt-3 text-sm text-slate-500">No confirmed facts yet.</p>
        @else
            <div class="mt-4 divide-y divide-slate-100">
                @foreach ($confirmedFacts as $fact)
                    <div class="py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="flex-1">
                            <div class="flex items-center gap-2">
                                <span class="text-xs font-semibold uppercase text-slate-500">{{ $fact->fact_label }}</span>
                                <span class="rounded-full bg-emerald-50 px-2 py-0.5 text-[11px] font-medium text-emerald-700">Confirmed</span>
                            </div>
                            <div class="mt-1 text-sm text-slate-900 whitespace-pre-line">{{ $fact->fact_value }}</div>
                            <div class="mt-0.5 text-xs text-slate-400">
                                Source: {{ $fact->source ? $fact->source->label : 'Owner Confirmed' }}
                            </div>
                        </div>
                        <form method="POST" action="{{ route('businesses.facts.reject', [$business, $fact]) }}">
                            @csrf
                            <button type="submit" class="px-2.5 py-1 rounded border border-slate-200 text-xs text-slate-600 hover:bg-slate-50 cursor-pointer">
                                Remove
                            </button>
                        </form>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-xs h-fit">
        <h2 class="text-lg font-semibold text-slate-900">Add Fact Manually</h2>
        <p class="mt-1 text-xs text-slate-600">Add or override any verified business detail.</p>

        <form method="POST" action="{{ route('businesses.facts.store', $business) }}" class="mt-4 space-y-3">
            @csrf
            <div>
                <label for="fact_key" class="block text-xs font-medium text-slate-700">Fact Key</label>
                <select id="fact_key" name="fact_key" onchange="document.getElementById('fact_label').value = this.options[this.selectedIndex].text"
                        class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="phone">Phone Number</option>
                    <option value="email">Email Address</option>
                    <option value="address">Street Address</option>
                    <option value="opening_hours">Opening Hours</option>
                    <option value="services">Services Offered</option>
                    <option value="menu_items">Menu / Product Items</option>
                    <option value="pricing">Pricing Details</option>
                    <option value="social_instagram">Instagram URL</option>
                    <option value="social_facebook">Facebook URL</option>
                    <option value="website_url">Website URL</option>
                    <option value="description">Business Description</option>
                </select>
            </div>
            <div>
                <label for="fact_label" class="block text-xs font-medium text-slate-700">Label</label>
                <input id="fact_label" name="fact_label" type="text" value="Phone Number" required
                       class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label for="fact_value" class="block text-xs font-medium text-slate-700">Confirmed Value *</label>
                <textarea id="fact_value" name="fact_value" rows="3" required
                          class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>
            </div>
            <button type="submit" class="w-full py-2 px-4 rounded-lg bg-indigo-600 text-white text-sm font-semibold hover:bg-indigo-700 cursor-pointer">
                Add &amp; Confirm Fact
            </button>
        </form>
    </div>
</div>
@endsection
