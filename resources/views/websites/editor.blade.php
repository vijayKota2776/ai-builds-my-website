@extends('layouts.app')

@section('title', 'Website Editor - ' . $business->name)

@section('content')
<div class="mb-8 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
    <div>
        <a href="{{ route('businesses.show', $business) }}" class="text-sm text-indigo-600 hover:underline">&larr; Back to {{ $business->name }}</a>
        <h1 class="mt-2 text-2xl font-bold text-slate-900">Website Generator &amp; Section Editor</h1>
        <p class="mt-1 text-sm text-slate-600">
            Generate structured sections from your {{ $verifiedFactsCount }} confirmed fact(s), edit individual sections, or regenerate one section without changing others.
        </p>
    </div>

    <div class="flex items-center gap-2 flex-wrap">
        <a href="{{ route('businesses.facts.index', $business) }}"
           class="px-4 py-2 rounded-lg border border-slate-300 bg-white text-sm font-medium text-slate-700 hover:bg-slate-50">
            Review Facts
        </a>
        @if ($website)
            <a href="{{ route('businesses.websites.preview', [$business, $website]) }}" target="_blank"
               class="px-4 py-2 rounded-lg border border-indigo-200 bg-indigo-50 text-sm font-semibold text-indigo-700 hover:bg-indigo-100">
                Preview Website
            </a>
            <a href="{{ route('businesses.websites.export', [$business, $website]) }}"
               class="px-4 py-2 rounded-lg border border-slate-300 bg-white text-sm font-medium text-slate-700 hover:bg-slate-50">
                Export HTML
            </a>
            @if ($website->status === 'published')
                <a href="{{ route('sites.public', $website->slug) }}" target="_blank"
                   class="px-4 py-2 rounded-lg bg-emerald-600 text-white text-sm font-semibold hover:bg-emerald-700">
                    View Live Site
                </a>
            @endif
        @endif
    </div>
</div>

@if ($hasConflicts)
    <div class="mb-6 rounded-2xl border-2 border-amber-300 bg-amber-50 p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h2 class="text-sm font-bold text-amber-900">Unresolved Conflicts Detected</h2>
            <p class="text-xs text-amber-800 mt-1">Resolve conflicting facts before generating or regenerating website content.</p>
        </div>
        <a href="{{ route('businesses.facts.index', $business) }}"
           class="px-4 py-2 rounded-lg bg-amber-600 text-white text-xs font-semibold hover:bg-amber-700 shrink-0">
            Resolve Conflicts
        </a>
    </div>
@endif

<div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-xs mb-8">
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div>
            <h2 class="text-lg font-semibold text-slate-900">
                {{ $website ? 'Generate / Update Draft Sections' : 'Generate Your First Website Draft' }}
            </h2>
            <p class="text-xs text-slate-600 mt-1">
                Approved sections are preserved when regenerating unapproved sections.
                @if (! $geminiConfigured)
                    <span class="text-amber-700 font-medium">GEMINI_API_KEY is not set — use "Build from Verified Facts" or configure your key in .env.</span>
                @endif
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-3">
            <form method="POST" action="{{ route('businesses.websites.generate', $business) }}" class="flex flex-wrap items-center gap-2">
                @csrf
                <input type="hidden" name="mode" value="ai">
                <select name="theme" class="rounded-lg border border-slate-300 px-3 py-2 text-xs font-medium">
                    <option value="modern" @selected(($website->theme ?? 'modern') === 'modern')>Theme: Modern Indigo</option>
                    <option value="warm" @selected(($website->theme ?? '') === 'warm')>Theme: Warm Bistro</option>
                    <option value="minimal" @selected(($website->theme ?? '') === 'minimal')>Theme: Minimal Studio</option>
                    <option value="emerald" @selected(($website->theme ?? '') === 'emerald')>Theme: Botanical Emerald</option>
                </select>
                <select name="language" class="rounded-lg border border-slate-300 px-3 py-2 text-xs font-medium">
                    @foreach ($languages as $code => $langName)
                        <option value="{{ $code }}" @selected(($website->language ?? 'en') === $code)>Language: {{ $langName }}</option>
                    @endforeach
                </select>
                <button type="submit" @disabled($hasConflicts)
                        class="px-4 py-2 rounded-lg bg-indigo-600 text-white text-xs font-semibold hover:bg-indigo-700 disabled:opacity-50 cursor-pointer">
                    Generate with Gemini AI
                </button>
            </form>

            <form method="POST" action="{{ route('businesses.websites.generate', $business) }}">
                @csrf
                <input type="hidden" name="mode" value="deterministic">
                <input type="hidden" name="theme" value="{{ $website->theme ?? 'modern' }}">
                <button type="submit" @disabled($hasConflicts)
                        class="px-4 py-2 rounded-lg border border-slate-300 bg-white text-slate-700 text-xs font-semibold hover:bg-slate-50 disabled:opacity-50 cursor-pointer">
                    Build from Verified Facts
                </button>
            </form>
        </div>
    </div>

    @if ($website)
        <div class="mt-4 pt-4 border-t border-slate-100 flex flex-wrap items-center justify-between gap-3">
            <form method="POST" action="{{ route('businesses.websites.sections.store', [$business, $website]) }}" class="flex items-center gap-2">
                @csrf
                <select name="type" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium">
                    <option value="about">About Us</option>
                    <option value="services">Services</option>
                    <option value="menu">Menu &amp; Pricing</option>
                    <option value="gallery">Gallery</option>
                    <option value="contact">Contact Us</option>
                    <option value="location">Location</option>
                    <option value="hero">Hero Banner</option>
                </select>
                <button type="submit" class="px-3 py-1.5 rounded-lg bg-slate-900 text-white text-xs font-semibold hover:bg-slate-800 cursor-pointer">
                    + Add Section
                </button>
            </form>

            <div class="flex flex-wrap items-center gap-3">
                <form method="POST" action="{{ route('businesses.websites.translate', [$business, $website]) }}" class="flex items-center gap-2">
                    @csrf
                    <select name="language" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium">
                        @foreach ($languages as $code => $langName)
                            <option value="{{ $code }}" @selected(($website->language ?? 'en') === $code)>{{ $langName }}</option>
                        @endforeach
                    </select>
                    <button type="submit" @disabled($hasConflicts)
                            class="px-3 py-1.5 rounded-lg border border-indigo-200 bg-indigo-50 text-xs font-semibold text-indigo-700 hover:bg-indigo-100 disabled:opacity-50 cursor-pointer">
                        Translate with AI
                    </button>
                </form>

                <form method="POST" action="{{ route('businesses.websites.theme.update', [$business, $website]) }}" class="flex items-center gap-2">
                    @csrf
                    @method('PATCH')
                    <select name="theme" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium">
                        <option value="modern" @selected($website->theme === 'modern')>Modern Indigo</option>
                        <option value="warm" @selected($website->theme === 'warm')>Warm Bistro</option>
                        <option value="minimal" @selected($website->theme === 'minimal')>Minimal Studio</option>
                        <option value="emerald" @selected($website->theme === 'emerald')>Botanical Emerald</option>
                    </select>
                    <button type="submit" class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white text-xs font-semibold text-slate-700 hover:bg-slate-50 cursor-pointer">
                        Apply Theme
                    </button>
                </form>
            </div>
        </div>
    @endif
</div>

@if ($website && $website->sections->isNotEmpty())
    <div class="space-y-6">
        @foreach ($website->sections as $section)
            <div class="bg-white rounded-2xl border {{ $section->is_approved ? 'border-emerald-300' : 'border-slate-200' }} p-6 shadow-xs">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-slate-100">
                    <div class="flex items-center gap-2 flex-wrap">
                        <span class="rounded bg-slate-100 px-2.5 py-0.5 text-xs font-bold uppercase text-slate-700">
                            {{ $section->type }}
                        </span>
                        <h3 class="text-base font-bold text-slate-900">{{ $section->heading }}</h3>
                        @if ($section->is_approved)
                            <span class="rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-700">Approved</span>
                        @endif
                        @if (! $section->is_visible)
                            <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-500">Hidden</span>
                        @endif
                    </div>

                    <div class="flex items-center gap-2">
                        @if (!$loop->first)
                            <form method="POST" action="{{ route('businesses.websites.sections.move', [$business, $website, $section]) }}">
                                @csrf
                                <input type="hidden" name="direction" value="up">
                                <button type="submit" title="Move section up"
                                        class="px-2.5 py-1.5 rounded-lg border border-slate-300 text-xs font-medium text-slate-600 hover:bg-slate-50 cursor-pointer">
                                    &uarr;
                                </button>
                            </form>
                        @endif
                        @if (!$loop->last)
                            <form method="POST" action="{{ route('businesses.websites.sections.move', [$business, $website, $section]) }}">
                                @csrf
                                <input type="hidden" name="direction" value="down">
                                <button type="submit" title="Move section down"
                                        class="px-2.5 py-1.5 rounded-lg border border-slate-300 text-xs font-medium text-slate-600 hover:bg-slate-50 cursor-pointer">
                                    &darr;
                                </button>
                            </form>
                        @endif
                        <form method="POST" action="{{ route('businesses.websites.sections.regenerate', [$business, $website, $section]) }}">
                            @csrf
                            <input type="hidden" name="mode" value="{{ $geminiConfigured ? 'ai' : 'deterministic' }}">
                            <button type="submit" @disabled($hasConflicts)
                                    class="px-3 py-1.5 rounded-lg border border-indigo-200 text-xs font-semibold text-indigo-700 hover:bg-indigo-50 disabled:opacity-50 cursor-pointer">
                                Regenerate Section
                            </button>
                        </form>
                        <form method="POST" action="{{ route('businesses.websites.sections.destroy', [$business, $website, $section]) }}" onsubmit="return confirm('Remove this section from your draft?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="px-3 py-1.5 rounded-lg border border-rose-200 text-xs font-medium text-rose-700 hover:bg-rose-50 cursor-pointer">
                                Delete
                            </button>
                        </form>
                    </div>
                </div>

                <form method="POST" action="{{ route('businesses.websites.sections.update', [$business, $website, $section]) }}" class="mt-4 space-y-4">
                    @csrf
                    @method('PATCH')

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-medium text-slate-700">Section Heading *</label>
                            <input type="text" name="heading" value="{{ $section->heading }}" required
                                   class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>

                        @if ($section->type === 'hero')
                            <div>
                                <label class="block text-xs font-medium text-slate-700">Tagline</label>
                                <input type="text" name="tagline" value="{{ $section->content['tagline'] ?? '' }}"
                                       class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            </div>
                        @endif
                    </div>

                    @if (in_array($section->type, ['hero', 'about'], true))
                        <div>
                            <label class="block text-xs font-medium text-slate-700">Description</label>
                            <textarea name="description" rows="3"
                                      class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ $section->content['description'] ?? '' }}</textarea>
                        </div>
                    @endif

                    @if ($section->type === 'hero')
                        <div>
                            <label class="block text-xs font-medium text-slate-700">Call to Action Label</label>
                            <input type="text" name="cta_label" value="{{ $section->content['cta_label'] ?? 'Contact Us' }}"
                                   class="mt-1 block w-full sm:w-64 rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                    @endif

                    @if (in_array($section->type, ['services', 'menu'], true))
                        @if ($section->type === 'menu')
                            <div>
                                <label class="block text-xs font-medium text-slate-700">Summary</label>
                                <input type="text" name="summary" value="{{ $section->content['summary'] ?? '' }}"
                                       class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            </div>
                        @endif
                        <div>
                            <label class="block text-xs font-medium text-slate-700">Items (one per line)</label>
                            <textarea name="items_text" rows="4"
                                      class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ implode("\n", $section->content['items'] ?? []) }}</textarea>
                        </div>
                    @endif

                    @if ($section->type === 'gallery')
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                            @foreach (($section->content['images'] ?? []) as $img)
                                <div class="rounded-lg border border-slate-200 p-2">
                                    <img src="{{ $img['url'] }}" alt="{{ $img['caption'] ?? $business->name }}" class="h-24 w-full object-cover rounded">
                                    <p class="mt-1 text-xs text-slate-600 truncate">{{ $img['caption'] ?? '' }}</p>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    @if ($section->type === 'contact')
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                            <div>
                                <label class="block text-xs font-medium text-slate-700">Phone</label>
                                <input type="text" name="phone" value="{{ $section->content['phone'] ?? '' }}"
                                       class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-slate-700">Email</label>
                                <input type="text" name="email" value="{{ $section->content['email'] ?? '' }}"
                                       class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-slate-700">Opening Hours</label>
                                <input type="text" name="opening_hours" value="{{ $section->content['opening_hours'] ?? '' }}"
                                       class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700">Social / Website Links (one per line)</label>
                            <textarea name="social_links_text" rows="2"
                                      class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ implode("\n", $section->content['social_links'] ?? []) }}</textarea>
                        </div>
                    @endif

                    @if ($section->type === 'location')
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                            <div>
                                <label class="block text-xs font-medium text-slate-700">Address</label>
                                <input type="text" name="address" value="{{ $section->content['address'] ?? '' }}"
                                       class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-slate-700">City</label>
                                <input type="text" name="city" value="{{ $section->content['city'] ?? '' }}"
                                       class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-slate-700">Country</label>
                                <input type="text" name="country" value="{{ $section->content['country'] ?? '' }}"
                                       class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            </div>
                        </div>
                    @endif

                    <div class="flex flex-wrap items-center justify-between gap-4 pt-2">
                        <div class="flex items-center gap-5 text-xs text-slate-700">
                            <label class="inline-flex items-center gap-2">
                                <input type="checkbox" name="is_visible" value="1" @checked($section->is_visible) class="rounded border-slate-300 text-indigo-600">
                                <span>Visible on website</span>
                            </label>
                            <label class="inline-flex items-center gap-2">
                                <input type="checkbox" name="is_approved" value="1" @checked($section->is_approved) class="rounded border-slate-300 text-emerald-600">
                                <span>Mark approved (lock against full regeneration)</span>
                            </label>
                        </div>

                        <button type="submit" class="px-4 py-2 rounded-lg bg-slate-900 text-white text-xs font-semibold hover:bg-slate-800 cursor-pointer">
                            Save Section
                        </button>
                    </div>
                </form>
            </div>
        @endforeach
    </div>
@else
    <div class="bg-white rounded-2xl border border-dashed border-slate-300 p-12 text-center text-sm text-slate-600">
        No website draft generated yet. Click <strong>Generate with Gemini AI</strong> or <strong>Build from Verified Facts</strong> above.
    </div>
@endif

@if ($website)
    <div class="mt-10 grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-xs">
            <div class="flex items-center justify-between gap-2">
                <h2 class="text-lg font-semibold text-slate-900">Publish Website</h2>
                <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold
                    {{ $website->status === 'published' ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-700' }}">
                    {{ ucfirst($website->status) }}
                </span>
            </div>
            <p class="mt-1 text-xs text-slate-600">
                Publishing validates your verified facts and saves a snapshot version. Draft edits remain private until published.
            </p>

            @if ($website->status === 'published')
                <div class="mt-4 rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-2 text-xs text-emerald-900 flex items-center justify-between gap-2">
                    <span class="truncate">Live URL: <a href="{{ route('sites.public', $website->slug) }}" target="_blank" class="font-semibold underline">{{ url('/sites/' . $website->slug) }}</a></span>
                    <form method="POST" action="{{ route('businesses.websites.unpublish', [$business, $website]) }}">
                        @csrf
                        <button type="submit" class="px-2.5 py-1 rounded border border-emerald-300 bg-white text-emerald-800 font-semibold hover:bg-emerald-100 cursor-pointer">
                            Unpublish
                        </button>
                    </form>
                </div>
            @endif

            <form method="POST" action="{{ route('businesses.websites.publish', [$business, $website]) }}" class="mt-4 space-y-3">
                @csrf
                <div>
                    <label for="publish_slug" class="block text-xs font-medium text-slate-700">Public URL Slug</label>
                    <div class="mt-1 flex rounded-lg border border-slate-300 overflow-hidden text-sm">
                        <span class="bg-slate-50 px-3 py-2 text-slate-500 border-r border-slate-300 text-xs flex items-center">/sites/</span>
                        <input id="publish_slug" name="slug" type="text" value="{{ old('slug', $website->slug) }}"
                               class="flex-1 px-3 py-2 text-sm focus:outline-none">
                    </div>
                </div>
                <div>
                    <label for="publish_notes" class="block text-xs font-medium text-slate-700">Version Notes (optional)</label>
                    <input id="publish_notes" name="notes" type="text" placeholder="e.g. Updated summer menu and hours"
                           class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <button type="submit" @disabled($hasConflicts)
                        class="w-full py-2.5 px-4 rounded-lg bg-emerald-600 text-white text-sm font-semibold hover:bg-emerald-700 disabled:opacity-50 cursor-pointer">
                    {{ $website->status === 'published' ? 'Publish New Version' : 'Publish Website' }}
                </button>
            </form>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-xs">
            <h2 class="text-lg font-semibold text-slate-900">Version History ({{ $website->versions->count() }})</h2>
            <p class="mt-1 text-xs text-slate-600">Restore any previous snapshot to your draft editor.</p>

            @if ($website->versions->isEmpty())
                <p class="mt-4 text-sm text-slate-500">No published versions yet.</p>
            @else
                <div class="mt-4 divide-y divide-slate-100 max-h-72 overflow-y-auto">
                    @foreach ($website->versions as $version)
                        <div class="py-3 flex items-center justify-between gap-3">
                            <div>
                                <div class="flex items-center gap-2">
                                    <span class="text-sm font-bold text-slate-900">v{{ $version->version_number }}</span>
                                    @if ($website->published_version_id === $version->id && $website->status === 'published')
                                        <span class="rounded-full bg-emerald-50 px-2 py-0.5 text-[11px] font-semibold text-emerald-700">Live</span>
                                    @endif
                                </div>
                                <div class="text-xs text-slate-500">
                                    {{ $version->published_at?->diffForHumans() ?? $version->created_at->diffForHumans() }}
                                    @if ($version->notes)
                                        &middot; {{ $version->notes }}
                                    @endif
                                </div>
                            </div>
                            <form method="POST" action="{{ route('businesses.websites.versions.restore', [$business, $website, $version]) }}">
                                @csrf
                                <button type="submit" class="px-3 py-1.5 rounded-lg border border-slate-300 text-xs font-medium text-slate-700 hover:bg-slate-50 cursor-pointer">
                                    Restore Draft
                                </button>
                            </form>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
@endif
@endsection
