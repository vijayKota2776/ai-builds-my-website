<!DOCTYPE html>
@php
    $siteLang = $website->language ?? 'en';
    $siteDir = $siteLang === 'ar' ? 'rtl' : 'ltr';
    $ui = $ui ?? \App\Services\WebsiteGenerationService::localizedLabels($siteLang);
@endphp
<html lang="{{ $siteLang }}" dir="{{ $siteDir }}" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @php
        $sectionsCollection = collect($sections);
        $heroSection = $sectionsCollection->firstWhere('type', 'hero');
        $aboutSection = $sectionsCollection->firstWhere('type', 'about');
        $contactSection = $sectionsCollection->firstWhere('type', 'contact');
        $locationSection = $sectionsCollection->firstWhere('type', 'location');
        $gallerySection = $sectionsCollection->firstWhere('type', 'gallery');
        $menuOrServicesSection = $sectionsCollection->firstWhere('type', 'menu')
            ?? $sectionsCollection->firstWhere('type', 'services');

        $metaDescription = $heroSection['content']['description']
            ?? $aboutSection['content']['description']
            ?? ($business->description ?: $website->title);

        $theme = $website->theme ?? 'modern';
        $palette = match ($theme) {
            'warm' => [
                'heroBg' => 'bg-gradient-to-br from-stone-950 via-amber-950 to-orange-900 text-white',
                'heroBadge' => 'bg-amber-400/15 text-amber-200 ring-amber-400/30',
                'primaryBtn' => 'bg-amber-500 text-stone-950 hover:bg-amber-400',
                'secondaryBtn' => 'border-white/25 text-white hover:bg-white/10',
                'accentText' => 'text-amber-700',
                'accentBg' => 'bg-amber-600',
                'softBg' => 'bg-amber-50/50',
                'pill' => 'bg-amber-100 text-amber-900',
                'headerCta' => 'bg-amber-700 text-white hover:bg-amber-800',
            ],
            'minimal' => [
                'heroBg' => 'bg-zinc-950 text-white',
                'heroBadge' => 'bg-white/10 text-zinc-200 ring-white/20',
                'primaryBtn' => 'bg-white text-zinc-950 hover:bg-zinc-200',
                'secondaryBtn' => 'border-zinc-700 text-white hover:bg-zinc-800',
                'accentText' => 'text-zinc-900',
                'accentBg' => 'bg-zinc-900',
                'softBg' => 'bg-zinc-50',
                'pill' => 'bg-zinc-200 text-zinc-900',
                'headerCta' => 'bg-zinc-900 text-white hover:bg-zinc-800',
            ],
            'emerald' => [
                'heroBg' => 'bg-gradient-to-br from-emerald-950 via-teal-950 to-emerald-900 text-white',
                'heroBadge' => 'bg-emerald-400/15 text-emerald-200 ring-emerald-400/30',
                'primaryBtn' => 'bg-emerald-400 text-emerald-950 hover:bg-emerald-300',
                'secondaryBtn' => 'border-white/25 text-white hover:bg-white/10',
                'accentText' => 'text-emerald-700',
                'accentBg' => 'bg-emerald-700',
                'softBg' => 'bg-emerald-50/40',
                'pill' => 'bg-emerald-100 text-emerald-900',
                'headerCta' => 'bg-emerald-700 text-white hover:bg-emerald-800',
            ],
            default => [
                'heroBg' => 'bg-gradient-to-br from-slate-950 via-indigo-950 to-indigo-900 text-white',
                'heroBadge' => 'bg-indigo-400/15 text-indigo-200 ring-indigo-400/30',
                'primaryBtn' => 'bg-indigo-500 text-white hover:bg-indigo-400',
                'secondaryBtn' => 'border-white/25 text-white hover:bg-white/10',
                'accentText' => 'text-indigo-700',
                'accentBg' => 'bg-indigo-600',
                'softBg' => 'bg-slate-50',
                'pill' => 'bg-indigo-50 text-indigo-800',
                'headerCta' => 'bg-indigo-600 text-white hover:bg-indigo-700',
            ],
        };

        $initials = collect(preg_split('/\s+/', trim($website->title)) ?: [])
            ->filter()
            ->take(2)
            ->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))
            ->implode('') ?: 'B';

        $heroImage = $gallerySection['content']['images'][0] ?? null;
        $quickPhone = $contactSection['content']['phone'] ?? null;
        $quickHours = $contactSection['content']['opening_hours'] ?? null;
        $quickLocation = collect([
            $locationSection['content']['city'] ?? null,
            $locationSection['content']['country'] ?? null,
        ])->filter()->implode(', ');
    @endphp
    <title>{{ $website->title }}</title>
    <meta name="description" content="{{ \Illuminate\Support\Str::limit($metaDescription, 160) }}">
    <meta property="og:title" content="{{ $website->title }}">
    <meta property="og:description" content="{{ \Illuminate\Support\Str::limit($metaDescription, 160) }}">
    @if (!empty($isExport) && !empty($inlineCss))
        <style>{!! $inlineCss !!}</style>
    @else
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
</head>
<body class="min-h-screen bg-white text-slate-900 antialiased flex flex-col" x-data="{ mobileNav: false, lightboxUrl: null, lightboxCaption: '' }">
    @if (!empty($isPreview))
        <div class="bg-amber-100 border-b border-amber-300 px-4 py-2 text-center text-xs font-semibold text-amber-950">
            Draft Preview Mode &middot; Only visible to you until published.
        </div>
    @endif

    <header class="border-b border-slate-200/80 bg-white/90 sticky top-0 z-30 backdrop-blur-md">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-4">
            <a href="#section-hero" class="flex items-center gap-2.5 font-bold text-base sm:text-lg text-slate-900">
                <span class="inline-flex h-9 w-9 items-center justify-center rounded-xl {{ $palette['accentBg'] }} text-white text-xs font-bold tracking-wider shadow-xs">
                    {{ $initials }}
                </span>
                <span class="truncate">{{ $website->title }}</span>
            </a>

            <nav class="hidden md:flex items-center gap-6 text-sm font-medium text-slate-600">
                @foreach ($sections as $navSection)
                    @if ($navSection['type'] !== 'hero')
                        <a href="#section-{{ $navSection['type'] }}" class="hover:text-slate-950 transition-colors">
                            {{ $navSection['heading'] }}
                        </a>
                    @endif
                @endforeach
                @if ($contactSection)
                    <a href="#section-contact" class="px-4 py-2 rounded-lg text-xs font-semibold {{ $palette['headerCta'] }} transition-colors shadow-xs">
                        {{ $ui['get_in_touch'] }}
                    </a>
                @endif
            </nav>

            <button type="button" @click="mobileNav = !mobileNav" aria-label="Toggle Menu"
                    class="md:hidden inline-flex items-center justify-center p-2 rounded-lg text-slate-600 hover:bg-slate-100 cursor-pointer">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
                </svg>
            </button>
        </div>

        <div x-show="mobileNav" x-cloak class="md:hidden border-t border-slate-200 bg-white px-4 py-3 space-y-2">
            @foreach ($sections as $navSection)
                @if ($navSection['type'] !== 'hero')
                    <a href="#section-{{ $navSection['type'] }}" @click="mobileNav = false"
                       class="block py-1.5 text-sm font-medium text-slate-700 hover:text-slate-950">
                        {{ $navSection['heading'] }}
                    </a>
                @endif
            @endforeach
        </div>
    </header>

    <main class="flex-1">
        @foreach ($sections as $section)
            @php
                $type = $section['type'];
                $heading = $section['heading'] ?? '';
                $content = $section['content'] ?? [];
            @endphp

            @if ($type === 'hero')
                <section id="section-hero" class="{{ $palette['heroBg'] }} relative overflow-hidden py-16 sm:py-24 px-4 sm:px-6 lg:px-8">
                    <div class="absolute inset-0 opacity-15 pointer-events-none"
                         style="background-image: radial-gradient(circle at 20% 20%, rgba(255,255,255,0.35), transparent 45%), radial-gradient(circle at 80% 80%, rgba(255,255,255,0.2), transparent 45%);">
                    </div>

                    <div class="relative max-w-6xl mx-auto grid grid-cols-1 lg:grid-cols-12 gap-10 items-center">
                        <div class="lg:col-span-7">
                            @if (!empty($content['tagline']))
                                <span class="inline-flex items-center rounded-full px-3.5 py-1 text-xs font-semibold uppercase tracking-wider ring-1 ring-inset {{ $palette['heroBadge'] }}">
                                    {{ $content['tagline'] }}
                                </span>
                            @endif

                            <h1 class="mt-4 text-4xl sm:text-5xl lg:text-6xl font-extrabold tracking-tight leading-[1.1]">
                                {{ $heading }}
                            </h1>

                            @if (!empty($content['description']))
                                <p class="mt-5 text-base sm:text-lg text-white/85 leading-relaxed max-w-2xl">
                                    {{ $content['description'] }}
                                </p>
                            @endif

                            <div class="mt-8 flex flex-wrap items-center gap-3.5">
                                @if (!empty($content['cta_label']) && $contactSection)
                                    <a href="#section-contact"
                                       class="px-6 py-3.5 rounded-xl font-semibold text-sm shadow-lg transition-all {{ $palette['primaryBtn'] }}">
                                        {{ $content['cta_label'] }}
                                    </a>
                                @endif
                                @if ($menuOrServicesSection)
                                    <a href="#section-{{ $menuOrServicesSection['type'] }}"
                                       class="px-6 py-3.5 rounded-xl font-semibold text-sm border transition-all {{ $palette['secondaryBtn'] }}">
                                        {{ $menuOrServicesSection['heading'] }}
                                    </a>
                                @endif
                            </div>

                            @if ($quickPhone || $quickHours || $quickLocation)
                                <div class="mt-10 pt-6 border-t border-white/15 grid grid-cols-1 sm:grid-cols-3 gap-4 text-xs">
                                    @if ($quickHours)
                                        <div>
                                            <div class="uppercase tracking-wider text-white/60 font-semibold">{{ $ui['hours'] }}</div>
                                            <div class="mt-1 text-sm font-medium text-white">{{ $quickHours }}</div>
                                        </div>
                                    @endif
                                    @if ($quickPhone)
                                        <div>
                                            <div class="uppercase tracking-wider text-white/60 font-semibold">{{ $ui['call_us'] }}</div>
                                            <a href="tel:{{ preg_replace('/[^\d+]/', '', $quickPhone) }}" class="mt-1 inline-block text-sm font-medium text-white hover:underline">
                                                {{ $quickPhone }}
                                            </a>
                                        </div>
                                    @endif
                                    @if ($quickLocation)
                                        <div>
                                            <div class="uppercase tracking-wider text-white/60 font-semibold">{{ $ui['location'] }}</div>
                                            <div class="mt-1 text-sm font-medium text-white">{{ $quickLocation }}</div>
                                        </div>
                                    @endif
                                </div>
                            @endif
                        </div>

                        <div class="lg:col-span-5">
                            @if ($heroImage)
                                <div class="rounded-2xl overflow-hidden border border-white/20 shadow-2xl bg-white/5 p-2 backdrop-blur-xs">
                                    <img src="{{ $heroImage['url'] }}" alt="{{ $heroImage['caption'] ?? $website->title }}"
                                         class="w-full h-72 sm:h-88 object-cover rounded-xl">
                                    @if (!empty($heroImage['caption']))
                                        <p class="px-2 pt-2.5 pb-1 text-xs text-white/80">{{ $heroImage['caption'] }}</p>
                                    @endif
                                </div>
                            @else
                                <div class="rounded-2xl border border-white/15 bg-white/10 backdrop-blur-md p-6 sm:p-8 shadow-2xl space-y-5">
                                    <div class="flex items-center justify-between">
                                        <span class="text-xs font-semibold uppercase tracking-widest text-white/70">Business Snapshot</span>
                                        <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-400/20 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-200">
                                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-300"></span> Verified Info
                                        </span>
                                    </div>
                                    <div class="space-y-3 text-sm">
                                        @if ($business->category)
                                            <div class="flex justify-between gap-4 border-b border-white/10 pb-2.5">
                                                <span class="text-white/65">Category</span>
                                                <span class="font-semibold text-white text-right">{{ $business->category }}</span>
                                            </div>
                                        @endif
                                        @if ($quickLocation)
                                            <div class="flex justify-between gap-4 border-b border-white/10 pb-2.5">
                                                <span class="text-white/65">City</span>
                                                <span class="font-semibold text-white text-right">{{ $quickLocation }}</span>
                                            </div>
                                        @endif
                                        @if ($quickHours)
                                            <div class="flex justify-between gap-4 border-b border-white/10 pb-2.5">
                                                <span class="text-white/65">Hours</span>
                                                <span class="font-semibold text-white text-right">{{ $quickHours }}</span>
                                            </div>
                                        @endif
                                        @if ($quickPhone)
                                            <div class="flex justify-between gap-4">
                                                <span class="text-white/65">Phone</span>
                                                <span class="font-semibold text-white text-right">{{ $quickPhone }}</span>
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>
                </section>
            @elseif ($type === 'about')
                <section id="section-about" class="py-16 sm:py-20 px-4 sm:px-6 lg:px-8 border-b border-slate-100">
                    <div class="max-w-6xl mx-auto grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
                        <div class="lg:col-span-4">
                            <span class="text-xs font-bold uppercase tracking-widest {{ $palette['accentText'] }}">{{ $ui['our_story'] }}</span>
                            <h2 class="mt-2 text-3xl font-extrabold tracking-tight text-slate-900">{{ $heading }}</h2>
                            <div class="mt-4 h-1 w-12 rounded-full {{ $palette['accentBg'] }}"></div>
                        </div>
                        <div class="lg:col-span-8">
                            @if (!empty($content['description']))
                                <p class="text-base sm:text-lg text-slate-600 leading-relaxed whitespace-pre-line">{{ $content['description'] }}</p>
                            @endif
                        </div>
                    </div>
                </section>
            @elseif (in_array($type, ['services', 'menu'], true))
                <section id="section-{{ $type }}" class="py-16 sm:py-20 px-4 sm:px-6 lg:px-8 {{ $palette['softBg'] }} border-b border-slate-100">
                    <div class="max-w-6xl mx-auto">
                        <div class="max-w-2xl">
                            <span class="text-xs font-bold uppercase tracking-widest {{ $palette['accentText'] }}">
                                {{ $type === 'menu' ? $ui['offerings_pricing'] : $ui['what_we_offer'] }}
                            </span>
                            <h2 class="mt-2 text-3xl font-extrabold tracking-tight text-slate-900">{{ $heading }}</h2>
                            @if (!empty($content['summary']))
                                <p class="mt-3 text-base text-slate-600">{{ $content['summary'] }}</p>
                            @endif
                        </div>

                        @if (!empty($content['items']))
                            <div class="mt-8 grid grid-cols-1 md:grid-cols-2 gap-4">
                                @foreach ($content['items'] as $item)
                                    @php
                                        $itemStr = is_string($item) ? $item : '';
                                        $hasSplit = preg_match('/^(.+?)\s*(?:-|:|\|)\s*((?:Rs\.?|INR|\$|€|£|₹)?\s*\d[\d,.]*(?:\/[a-zA-Z]+)?.*)$/u', $itemStr, $m);
                                    @endphp
                                    <div class="bg-white rounded-2xl border border-slate-200/90 p-5 shadow-xs hover:shadow-md transition-shadow flex items-center justify-between gap-4">
                                        @if ($hasSplit)
                                            <span class="font-semibold text-slate-900 text-sm sm:text-base">{{ trim($m[1]) }}</span>
                                            <span class="shrink-0 rounded-full px-3 py-1 text-xs font-bold {{ $palette['pill'] }}">
                                                {{ trim($m[2]) }}
                                            </span>
                                        @else
                                            <div class="flex items-start gap-3">
                                                <span class="mt-1 h-2 w-2 rounded-full shrink-0 {{ $palette['accentBg'] }}"></span>
                                                <span class="font-medium text-slate-800 text-sm sm:text-base">{{ $itemStr }}</span>
                                            </div>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </section>
            @elseif ($type === 'gallery' && !empty($content['images']))
                <section id="section-gallery" class="py-16 sm:py-20 px-4 sm:px-6 lg:px-8 border-b border-slate-100">
                    <div class="max-w-6xl mx-auto">
                        <div class="flex items-end justify-between gap-4">
                            <div>
                                <span class="text-xs font-bold uppercase tracking-widest {{ $palette['accentText'] }}">{{ $ui['photos'] }}</span>
                                <h2 class="mt-2 text-3xl font-extrabold tracking-tight text-slate-900">{{ $heading }}</h2>
                            </div>
                        </div>
                        <div class="mt-8 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
                            @foreach ($content['images'] as $image)
                                <figure class="group rounded-2xl overflow-hidden border border-slate-200 bg-white shadow-xs cursor-pointer"
                                        @click="lightboxUrl = @js($image['url']); lightboxCaption = @js($image['caption'] ?? $website->title)">
                                    <div class="overflow-hidden">
                                        <img src="{{ $image['url'] }}" alt="{{ $image['caption'] ?? $website->title }}"
                                             class="h-64 w-full object-cover group-hover:scale-105 transition-transform duration-500">
                                    </div>
                                    @if (!empty($image['caption']))
                                        <figcaption class="px-4 py-3 text-xs font-medium text-slate-600">{{ $image['caption'] }}</figcaption>
                                    @endif
                                </figure>
                            @endforeach
                        </div>
                    </div>
                </section>
            @elseif ($type === 'contact')
                <section id="section-contact" class="py-16 sm:py-20 px-4 sm:px-6 lg:px-8 border-b border-slate-100">
                    <div class="max-w-6xl mx-auto">
                        <span class="text-xs font-bold uppercase tracking-widest {{ $palette['accentText'] }}">{{ $ui['reach_out'] }}</span>
                        <h2 class="mt-2 text-3xl font-extrabold tracking-tight text-slate-900">{{ $heading }}</h2>

                        <div class="mt-8 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
                            @if (!empty($content['phone']))
                                <a href="tel:{{ preg_replace('/[^\d+]/', '', $content['phone']) }}"
                                   class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs hover:border-slate-300 hover:shadow-md transition-all block">
                                    <div class="text-xs font-bold uppercase tracking-wider {{ $palette['accentText'] }}">{{ $ui['phone'] }}</div>
                                    <div class="mt-2 text-lg font-bold text-slate-900">{{ $content['phone'] }}</div>
                                    <div class="mt-1 text-xs text-slate-500">{{ $ui['tap_to_call'] }}</div>
                                </a>
                            @endif

                            @if (!empty($content['email']))
                                <a href="mailto:{{ $content['email'] }}"
                                   class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs hover:border-slate-300 hover:shadow-md transition-all block">
                                    <div class="text-xs font-bold uppercase tracking-wider {{ $palette['accentText'] }}">{{ $ui['email'] }}</div>
                                    <div class="mt-2 text-lg font-bold text-slate-900 break-all">{{ $content['email'] }}</div>
                                    <div class="mt-1 text-xs text-slate-500">{{ $ui['send_message'] }}</div>
                                </a>
                            @endif

                            @if (!empty($content['opening_hours']))
                                <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
                                    <div class="text-xs font-bold uppercase tracking-wider {{ $palette['accentText'] }}">{{ $ui['opening_hours'] }}</div>
                                    <div class="mt-2 text-lg font-bold text-slate-900">{{ $content['opening_hours'] }}</div>
                                    <div class="mt-1 text-xs text-slate-500">{{ $ui['hours'] }}</div>
                                </div>
                            @endif
                        </div>

                        @if (!empty($content['social_links']))
                            <div class="mt-6 flex flex-wrap gap-3">
                                @foreach ($content['social_links'] as $link)
                                    @if (str_starts_with($link, 'http://') || str_starts_with($link, 'https://'))
                                        <a href="{{ $link }}" target="_blank" rel="noopener noreferrer"
                                           class="inline-flex items-center gap-2 rounded-full border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                                            <span>{{ parse_url($link, PHP_URL_HOST) ?: $link }}</span>
                                            <span>&nearr;</span>
                                        </a>
                                    @endif
                                @endforeach
                            </div>
                        @endif

                        <div class="mt-10 rounded-3xl border border-slate-200 bg-slate-50/80 p-6 sm:p-8">
                            <h3 class="text-lg font-bold text-slate-900">{{ $ui['send_us_message'] }}</h3>
                            <p class="mt-1 text-xs text-slate-600">Have a question or booking request? Leave your details and we will get back to you.</p>

                            @if (session('inquiry_sent'))
                                <div class="mt-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
                                    {{ session('inquiry_sent') }}
                                </div>
                            @endif

                            @if ($errors->any())
                                <div class="mt-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs text-rose-800">
                                    <ul class="list-disc list-inside space-y-0.5">
                                        @foreach ($errors->all() as $error)
                                            <li>{{ $error }}</li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif

                            @if (!empty($isPreview))
                                <p class="mt-4 text-xs font-medium text-amber-800 bg-amber-50 border border-amber-200 rounded-lg px-3 py-2">
                                    Visitor inquiry submission is enabled automatically once this website is published.
                                </p>
                            @elseif (!empty($isExport))
                                <div class="mt-4 flex flex-wrap items-center gap-3">
                                    @if (!empty($content['email']))
                                        <a href="mailto:{{ $content['email'] }}" class="px-5 py-2.5 rounded-xl text-sm font-semibold {{ $palette['headerCta'] }}">
                                            Email Us
                                        </a>
                                    @endif
                                    @if (!empty($content['phone']))
                                        <a href="tel:{{ preg_replace('/[^\d+]/', '', $content['phone']) }}" class="px-5 py-2.5 rounded-xl border border-slate-300 bg-white text-sm font-semibold text-slate-800">
                                            Call {{ $content['phone'] }}
                                        </a>
                                    @endif
                                </div>
                            @else
                                <form method="POST" action="{{ route('sites.inquire', $website->slug) }}" class="mt-5 grid grid-cols-1 sm:grid-cols-3 gap-4">
                                    @csrf
                                    <div>
                                        <label for="visitor_name" class="block text-xs font-semibold text-slate-700">{{ $ui['your_name'] }} *</label>
                                        <input id="visitor_name" name="visitor_name" type="text" value="{{ old('visitor_name') }}" required
                                               class="mt-1 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm">
                                    </div>
                                    <div>
                                        <label for="visitor_email" class="block text-xs font-semibold text-slate-700">{{ $ui['email'] }}</label>
                                        <input id="visitor_email" name="visitor_email" type="email" value="{{ old('visitor_email') }}"
                                               class="mt-1 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm">
                                    </div>
                                    <div>
                                        <label for="visitor_phone" class="block text-xs font-semibold text-slate-700">{{ $ui['phone'] }}</label>
                                        <input id="visitor_phone" name="visitor_phone" type="text" value="{{ old('visitor_phone') }}"
                                               class="mt-1 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm">
                                    </div>
                                    <div class="sm:col-span-3">
                                        <label for="visitor_message" class="block text-xs font-semibold text-slate-700">{{ $ui['message'] }} *</label>
                                        <textarea id="visitor_message" name="message" rows="3" required placeholder="..."
                                                  class="mt-1 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm">{{ old('message') }}</textarea>
                                    </div>
                                    <div class="sm:col-span-3">
                                        <button type="submit" class="px-6 py-2.5 rounded-xl text-sm font-semibold {{ $palette['headerCta'] }} shadow-xs cursor-pointer">
                                            {{ $ui['send_inquiry'] }}
                                        </button>
                                    </div>
                                </form>
                            @endif
                        </div>
                    </div>
                </section>
            @elseif ($type === 'location')
                @php
                    $fullAddress = collect([
                        $content['address'] ?? null,
                        $content['city'] ?? null,
                        $content['country'] ?? null,
                    ])->filter()->implode(', ');
                @endphp
                @if ($fullAddress !== '')
                    <section id="section-location" class="py-16 sm:py-20 px-4 sm:px-6 lg:px-8 {{ $palette['softBg'] }}">
                        <div class="max-w-6xl mx-auto">
                            <div class="rounded-3xl bg-white border border-slate-200 p-8 sm:p-10 shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-6">
                                <div>
                                    <span class="text-xs font-bold uppercase tracking-widest {{ $palette['accentText'] }}">{{ $ui['visit_us'] }}</span>
                                    <h2 class="mt-2 text-2xl sm:text-3xl font-extrabold tracking-tight text-slate-900">{{ $heading }}</h2>
                                    <p class="mt-3 text-base text-slate-700">{{ $fullAddress }}</p>
                                </div>
                                <a href="https://www.google.com/maps/search/?api=1&query={{ urlencode($website->title . ', ' . $fullAddress) }}"
                                   target="_blank" rel="noopener noreferrer"
                                   class="shrink-0 inline-flex items-center justify-center px-5 py-3 rounded-xl text-sm font-semibold {{ $palette['headerCta'] }} shadow-xs">
                                    {{ $ui['open_maps'] }} &rarr;
                                </a>
                            </div>
                        </div>
                    </section>
                @endif
            @endif
        @endforeach
    </main>

    <div x-show="lightboxUrl" x-cloak @click.self="lightboxUrl = null" @keydown.escape.window="lightboxUrl = null"
         class="fixed inset-0 z-50 bg-slate-950/85 backdrop-blur-xs flex items-center justify-center p-4">
        <div class="max-w-3xl w-full bg-white rounded-2xl overflow-hidden shadow-2xl">
            <img :src="lightboxUrl" :alt="lightboxCaption" class="w-full max-h-[75vh] object-contain bg-slate-950">
            <div class="px-5 py-3 flex items-center justify-between gap-4">
                <p class="text-sm font-medium text-slate-700" x-text="lightboxCaption"></p>
                <button type="button" @click="lightboxUrl = null"
                        class="px-3 py-1.5 rounded-lg bg-slate-900 text-white text-xs font-semibold cursor-pointer">
                    Close
                </button>
            </div>
        </div>
    </div>

    <footer class="border-t border-slate-200 bg-white py-8 px-4 text-center text-xs text-slate-500">
        <p class="font-semibold text-slate-700">{{ $website->title }}</p>
        <p class="mt-1">&copy; {{ date('Y') }} &middot; Built with verified business facts on AI Builds My Website</p>
    </footer>
</body>
</html>
