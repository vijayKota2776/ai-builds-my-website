@extends('layouts.app')

@section('title', $business->name . ' - Workspace')

@section('content')
<div class="mb-8 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
    <div>
        <a href="{{ route('businesses.index') }}" class="text-sm text-indigo-600 hover:underline">&larr; All Businesses</a>
        <div class="mt-2 flex items-center gap-3 flex-wrap">
            <h1 class="text-2xl sm:text-3xl font-bold text-slate-900">{{ $business->name }}</h1>
            @if ($business->category)
                <span class="rounded-full bg-indigo-50 px-3 py-1 text-xs font-semibold text-indigo-700">
                    {{ $business->category }}
                </span>
            @endif
        </div>
        @if ($business->city || $business->country)
            <p class="mt-1 text-sm text-slate-600">
                {{ collect([$business->city, $business->country])->filter()->implode(', ') }}
            </p>
        @endif
    </div>

    <div class="flex items-center gap-2 flex-wrap">
        <a href="{{ route('businesses.sources.index', $business) }}"
           class="px-4 py-2 rounded-lg border border-slate-300 bg-white text-sm font-medium text-slate-700 hover:bg-slate-50">
            1. Sources
        </a>
        <a href="{{ route('businesses.facts.index', $business) }}"
           class="px-4 py-2 rounded-lg border border-slate-300 bg-white text-sm font-medium text-slate-700 hover:bg-slate-50">
            2. Verify Facts
        </a>
        <a href="{{ route('businesses.websites.show', $business) }}"
           class="px-4 py-2 rounded-lg bg-indigo-600 text-white text-sm font-semibold hover:bg-indigo-700">
            3. Website Editor
        </a>
        <a href="{{ route('businesses.inquiries.index', $business) }}"
           class="px-4 py-2 rounded-lg border border-slate-300 bg-white text-sm font-medium text-slate-700 hover:bg-slate-50 inline-flex items-center gap-2">
            <span>Inquiries</span>
            @if ($stats['new_inquiries_count'] > 0)
                <span class="rounded-full bg-indigo-600 px-2 py-0.5 text-[11px] font-bold text-white">{{ $stats['new_inquiries_count'] }}</span>
            @endif
        </a>
        <a href="{{ route('businesses.edit', $business) }}"
           class="px-4 py-2 rounded-lg border border-slate-300 bg-white text-sm font-medium text-slate-700 hover:bg-slate-50">
            Edit Profile
        </a>
    </div>
</div>

@if ($business->description)
    <div class="mb-8 bg-white rounded-2xl border border-slate-200 p-5 text-sm text-slate-700 shadow-xs">
        {{ $business->description }}
    </div>
@endif

<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
    <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-xs">
        <div class="text-xs font-medium text-slate-500">Sources Added</div>
        <div class="mt-1 text-2xl font-bold text-slate-900">{{ $stats['sources_count'] }}</div>
        <div class="mt-1 text-xs text-slate-500">{{ $stats['extracted_sources_count'] }} extracted</div>
    </div>
    <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-xs">
        <div class="text-xs font-medium text-slate-500">Confirmed Facts</div>
        <div class="mt-1 text-2xl font-bold text-emerald-700">{{ $stats['confirmed_facts_count'] }}</div>
        <div class="mt-1 text-xs text-slate-500">Verified for AI generation</div>
    </div>
    <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-xs">
        <div class="text-xs font-medium text-slate-500">Conflicts Found</div>
        <div class="mt-1 text-2xl font-bold {{ $stats['conflicts_count'] > 0 ? 'text-amber-600' : 'text-slate-900' }}">
            {{ $stats['conflicts_count'] }}
        </div>
        <div class="mt-1 text-xs text-slate-500">Needs owner review</div>
    </div>
    <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-xs">
        <div class="text-xs font-medium text-slate-500">Websites</div>
        <div class="mt-1 text-2xl font-bold text-indigo-600">{{ $stats['websites_count'] }}</div>
        @php $publishedSite = $business->websites->firstWhere('status', 'published'); @endphp
        @if ($publishedSite)
            <div class="mt-1 text-xs">
                <a href="{{ route('sites.public', $publishedSite->slug) }}" target="_blank" class="text-emerald-700 font-semibold hover:underline">
                    Live: /sites/{{ $publishedSite->slug }}
                </a>
            </div>
        @else
            <div class="mt-1 text-xs text-slate-500">Draft only</div>
        @endif
    </div>
</div>

<div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-xs mb-8">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <div>
            <h2 class="text-lg font-semibold text-slate-900">Visitor Analytics (Last 7 Days)</h2>
            <p class="text-xs text-slate-600 mt-0.5">Tracks public page views on your live site (excluding bots and private previews).</p>
        </div>
        <div class="flex items-center gap-6 text-sm">
            <div>
                <div class="text-xs text-slate-500">Total Views</div>
                <div class="text-xl font-bold text-slate-900">{{ number_format($analytics['total_views']) }}</div>
            </div>
            <div>
                <div class="text-xs text-slate-500">7-Day Views</div>
                <div class="text-xl font-bold text-indigo-600">{{ number_format($analytics['last_7_days_views']) }}</div>
            </div>
            <div>
                <div class="text-xs text-slate-500">Inquiries</div>
                <div class="text-xl font-bold text-emerald-700">{{ number_format($analytics['total_inquiries']) }}</div>
            </div>
            <div>
                <div class="text-xs text-slate-500">Conversion</div>
                <div class="text-xl font-bold text-slate-900">{{ $analytics['conversion_rate'] }}%</div>
            </div>
        </div>
    </div>

    @php
        $maxViews = max(1, collect($analytics['daily'])->max('views'));
    @endphp
    <div class="grid grid-cols-7 gap-3 items-end h-28 pt-2">
        @foreach ($analytics['daily'] as $day)
            @php
                $heightPct = (int) round(($day['views'] / $maxViews) * 100);
                $barHeight = $day['views'] > 0 ? max(12, $heightPct) : 4;
            @endphp
            <div class="flex flex-col items-center justify-end h-full gap-1.5">
                <span class="text-[11px] font-semibold text-slate-600">{{ $day['views'] }}</span>
                <div class="w-full max-w-[40px] rounded-t-md {{ $day['views'] > 0 ? 'bg-indigo-600' : 'bg-slate-200' }}"
                     style="height: {{ $barHeight }}%"></div>
                <span class="text-[11px] text-slate-400">{{ $day['label'] }}</span>
            </div>
        @endforeach
    </div>
</div>

<div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-xs">
    <h2 class="text-lg font-semibold text-slate-900">Confirmed Profile Facts</h2>
    <p class="mt-1 text-sm text-slate-600">Facts confirmed from your business profile and sources.</p>

    @if ($business->facts->isEmpty())
        <p class="mt-4 text-sm text-slate-500">No facts recorded yet.</p>
    @else
        <div class="mt-4 divide-y divide-slate-100">
            @foreach ($business->facts as $fact)
                <div class="py-3 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                    <div>
                        <span class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ $fact->fact_label }}</span>
                        <div class="text-sm text-slate-900 mt-0.5">{{ $fact->fact_value ?? 'Missing' }}</div>
                    </div>
                    <div class="flex items-center gap-2 text-xs">
                        <span class="rounded-full px-2.5 py-0.5 font-medium
                            {{ $fact->verification_status === 'confirmed' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' }}">
                            {{ ucfirst($fact->verification_status) }}
                        </span>
                        <span class="text-slate-400">
                            {{ $fact->source ? $fact->source->label : 'Owner Profile' }}
                        </span>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
@endsection
