<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $website->title }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
@php
    $theme = $website->theme ?? 'modern';
    $heroClasses = match ($theme) {
        'warm' => 'bg-gradient-to-br from-amber-700 to-orange-600 text-white',
        'minimal' => 'bg-slate-900 text-white',
        default => 'bg-gradient-to-br from-indigo-700 to-slate-900 text-white',
    };
    $accentText = match ($theme) {
        'warm' => 'text-amber-700',
        'minimal' => 'text-slate-900',
        default => 'text-indigo-700',
    };
@endphp
<body class="min-h-screen bg-white text-slate-900 antialiased flex flex-col">
    @if (!empty($isPreview))
        <div class="bg-amber-100 border-b border-amber-300 px-4 py-2 text-center text-xs font-semibold text-amber-900">
            Draft Preview Mode &middot; Only visible to the business owner until published.
        </div>
    @endif

    <header class="border-b border-slate-200 bg-white/95 sticky top-0 z-20 backdrop-blur">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between">
            <span class="font-bold text-lg text-slate-900">{{ $website->title }}</span>
            <nav class="hidden sm:flex items-center gap-5 text-sm font-medium text-slate-600">
                @foreach ($sections as $navSection)
                    @if ($navSection['type'] !== 'hero')
                        <a href="#section-{{ $navSection['type'] }}" class="hover:text-slate-900">{{ $navSection['heading'] }}</a>
                    @endif
                @endforeach
            </nav>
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
                <section id="section-hero" class="{{ $heroClasses }} py-20 px-4 sm:px-6">
                    <div class="max-w-4xl mx-auto text-center">
                        @if (!empty($content['tagline']))
                            <p class="text-xs sm:text-sm uppercase tracking-widest font-semibold opacity-85">{{ $content['tagline'] }}</p>
                        @endif
                        <h1 class="mt-3 text-4xl sm:text-5xl font-extrabold tracking-tight">{{ $heading }}</h1>
                        @if (!empty($content['description']))
                            <p class="mt-5 text-lg opacity-90 max-w-2xl mx-auto">{{ $content['description'] }}</p>
                        @endif
                        @if (!empty($content['cta_label']))
                            <div class="mt-8">
                                <a href="#section-contact" class="inline-block px-6 py-3 rounded-xl bg-white text-slate-900 font-semibold text-sm hover:bg-slate-100">
                                    {{ $content['cta_label'] }}
                                </a>
                            </div>
                        @endif
                    </div>
                </section>
            @elseif ($type === 'about')
                <section id="section-about" class="py-14 px-4 sm:px-6 border-b border-slate-100">
                    <div class="max-w-4xl mx-auto">
                        <h2 class="text-2xl font-bold {{ $accentText }}">{{ $heading }}</h2>
                        @if (!empty($content['description']))
                            <p class="mt-4 text-slate-700 leading-relaxed whitespace-pre-line">{{ $content['description'] }}</p>
                        @endif
                    </div>
                </section>
            @elseif (in_array($type, ['services', 'menu'], true))
                <section id="section-{{ $type }}" class="py-14 px-4 sm:px-6 bg-slate-50 border-b border-slate-100">
                    <div class="max-w-4xl mx-auto">
                        <h2 class="text-2xl font-bold {{ $accentText }}">{{ $heading }}</h2>
                        @if (!empty($content['summary']))
                            <p class="mt-3 text-sm text-slate-600">{{ $content['summary'] }}</p>
                        @endif
                        @if (!empty($content['items']))
                            <ul class="mt-6 grid grid-cols-1 sm:grid-cols-2 gap-3">
                                @foreach ($content['items'] as $item)
                                    <li class="bg-white rounded-xl border border-slate-200 px-4 py-3 text-sm font-medium text-slate-800">
                                        {{ $item }}
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                </section>
            @elseif ($type === 'gallery' && !empty($content['images']))
                <section id="section-gallery" class="py-14 px-4 sm:px-6 border-b border-slate-100">
                    <div class="max-w-5xl mx-auto">
                        <h2 class="text-2xl font-bold {{ $accentText }}">{{ $heading }}</h2>
                        <div class="mt-6 grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-4">
                            @foreach ($content['images'] as $image)
                                <figure class="rounded-xl overflow-hidden border border-slate-200 bg-white">
                                    <img src="{{ $image['url'] }}" alt="{{ $image['caption'] ?? $website->title }}" class="h-56 w-full object-cover">
                                    @if (!empty($image['caption']))
                                        <figcaption class="px-3 py-2 text-xs text-slate-600">{{ $image['caption'] }}</figcaption>
                                    @endif
                                </figure>
                            @endforeach
                        </div>
                    </div>
                </section>
            @elseif ($type === 'contact')
                <section id="section-contact" class="py-14 px-4 sm:px-6 border-b border-slate-100">
                    <div class="max-w-4xl mx-auto">
                        <h2 class="text-2xl font-bold {{ $accentText }}">{{ $heading }}</h2>
                        <div class="mt-6 grid grid-cols-1 sm:grid-cols-3 gap-4">
                            @if (!empty($content['phone']))
                                <div class="rounded-xl border border-slate-200 p-4">
                                    <div class="text-xs font-semibold uppercase text-slate-500">Phone</div>
                                    <div class="mt-1 text-sm font-semibold text-slate-900">{{ $content['phone'] }}</div>
                                </div>
                            @endif
                            @if (!empty($content['email']))
                                <div class="rounded-xl border border-slate-200 p-4">
                                    <div class="text-xs font-semibold uppercase text-slate-500">Email</div>
                                    <div class="mt-1 text-sm font-semibold text-slate-900">{{ $content['email'] }}</div>
                                </div>
                            @endif
                            @if (!empty($content['opening_hours']))
                                <div class="rounded-xl border border-slate-200 p-4">
                                    <div class="text-xs font-semibold uppercase text-slate-500">Opening Hours</div>
                                    <div class="mt-1 text-sm font-semibold text-slate-900">{{ $content['opening_hours'] }}</div>
                                </div>
                            @endif
                        </div>

                        @if (!empty($content['social_links']))
                            <div class="mt-5 flex flex-wrap gap-3">
                                @foreach ($content['social_links'] as $link)
                                    @if (str_starts_with($link, 'http://') || str_starts_with($link, 'https://'))
                                        <a href="{{ $link }}" target="_blank" rel="noopener noreferrer"
                                           class="text-xs font-semibold text-indigo-600 hover:underline">{{ $link }}</a>
                                    @endif
                                @endforeach
                            </div>
                        @endif
                    </div>
                </section>
            @elseif ($type === 'location')
                <section id="section-location" class="py-14 px-4 sm:px-6 bg-slate-50">
                    <div class="max-w-4xl mx-auto">
                        <h2 class="text-2xl font-bold {{ $accentText }}">{{ $heading }}</h2>
                        <p class="mt-3 text-sm text-slate-700">
                            {{ collect([$content['address'] ?? null, $content['city'] ?? null, $content['country'] ?? null])->filter()->implode(', ') }}
                        </p>
                    </div>
                </section>
            @endif
        @endforeach
    </main>

    <footer class="border-t border-slate-200 py-6 text-center text-xs text-slate-500">
        &copy; {{ date('Y') }} {{ $website->title }} &middot; Built with AI Builds My Website
    </footer>
</body>
</html>
