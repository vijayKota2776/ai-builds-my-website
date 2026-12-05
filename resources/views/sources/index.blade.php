@extends('layouts.app')

@section('title', 'Sources - ' . $business->name)

@section('content')
<div class="mb-8 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
    <div>
        <a href="{{ route('businesses.show', $business) }}" class="text-sm text-indigo-600 hover:underline">&larr; Back to {{ $business->name }}</a>
        <h1 class="mt-2 text-2xl font-bold text-slate-900">Business Information Sources</h1>
        <p class="mt-1 text-sm text-slate-600">
            Add links, PDFs, price lists, photos, or manual notes. Every extracted fact links back to its source.
        </p>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-10" x-data="{ tab: 'url' }">
    <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-xs lg:col-span-2">
        <div class="flex flex-wrap gap-2 border-b border-slate-200 pb-4 mb-6">
            <button type="button" @click="tab = 'url'"
                    :class="tab === 'url' ? 'bg-indigo-600 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200'"
                    class="px-3.5 py-2 rounded-lg text-xs font-semibold cursor-pointer">
                Website / Social / Google Link
            </button>
            <button type="button" @click="tab = 'document'"
                    :class="tab === 'document' ? 'bg-indigo-600 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200'"
                    class="px-3.5 py-2 rounded-lg text-xs font-semibold cursor-pointer">
                PDF / Price List
            </button>
            <button type="button" @click="tab = 'image'"
                    :class="tab === 'image' ? 'bg-indigo-600 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200'"
                    class="px-3.5 py-2 rounded-lg text-xs font-semibold cursor-pointer">
                Gallery Photograph
            </button>
            <button type="button" @click="tab = 'manual'"
                    :class="tab === 'manual' ? 'bg-indigo-600 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200'"
                    class="px-3.5 py-2 rounded-lg text-xs font-semibold cursor-pointer">
                Manual Notes
            </button>
        </div>

        <form x-show="tab === 'url'" method="POST" action="{{ route('businesses.sources.url', $business) }}" class="space-y-4">
            @csrf
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label for="url_type" class="block text-sm font-medium text-slate-700">Source Type</label>
                    <select id="url_type" name="type" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <option value="website">Existing Website</option>
                        <option value="social">Social Media (Instagram / Facebook / LinkedIn)</option>
                        <option value="google_business">Google Business Listing</option>
                    </select>
                </div>
                <div class="sm:col-span-2">
                    <label for="url" class="block text-sm font-medium text-slate-700">Public URL *</label>
                    <input id="url" name="url" type="url" value="{{ old('url') }}" required placeholder="https://example.com"
                           class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>
            <div>
                <label for="url_label" class="block text-sm font-medium text-slate-700">Label (optional)</label>
                <input id="url_label" name="label" type="text" value="{{ old('label') }}" placeholder="e.g. Official Instagram"
                       class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <button type="submit" class="px-4 py-2 rounded-lg bg-indigo-600 text-white text-sm font-semibold hover:bg-indigo-700 cursor-pointer">
                Fetch &amp; Extract Link
            </button>
        </form>

        <form x-show="tab === 'document'" x-cloak method="POST" action="{{ route('businesses.sources.document', $business) }}" enctype="multipart/form-data" class="space-y-4">
            @csrf
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="doc_type" class="block text-sm font-medium text-slate-700">Document Type</label>
                    <select id="doc_type" name="type" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <option value="pdf">PDF Document / Menu / Brochure</option>
                        <option value="price_list">Price List / Catalogue (PDF, TXT, CSV)</option>
                    </select>
                </div>
                <div>
                    <label for="doc_label" class="block text-sm font-medium text-slate-700">Label (optional)</label>
                    <input id="doc_label" name="label" type="text" placeholder="e.g. Summer Menu 2026"
                           class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>
            <div>
                <label for="document" class="block text-sm font-medium text-slate-700">File (PDF, TXT, or CSV, max 10MB) *</label>
                <input id="document" name="document" type="file" accept=".pdf,.txt,.csv" required
                       class="mt-1 block w-full text-sm text-slate-600 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100">
            </div>
            <button type="submit" class="px-4 py-2 rounded-lg bg-indigo-600 text-white text-sm font-semibold hover:bg-indigo-700 cursor-pointer">
                Upload &amp; Extract Document
            </button>
        </form>

        <form x-show="tab === 'image'" x-cloak method="POST" action="{{ route('businesses.sources.image', $business) }}" enctype="multipart/form-data" class="space-y-4">
            @csrf
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="image" class="block text-sm font-medium text-slate-700">Photo (JPG, PNG, WEBP, max 5MB) *</label>
                    <input id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp" required
                           class="mt-1 block w-full text-sm text-slate-600 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100">
                </div>
                <div>
                    <label for="caption" class="block text-sm font-medium text-slate-700">Caption / Description (optional)</label>
                    <input id="caption" name="caption" type="text" placeholder="e.g. Dining Room Interior"
                           class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>
            <label class="inline-flex items-center gap-2 text-xs text-slate-700">
                <input type="checkbox" name="run_ocr" value="1" class="rounded border-slate-300 text-indigo-600">
                <span>Scan visible text/menu items from this photo using Gemini Vision OCR</span>
            </label>
            <div>
                <button type="submit" class="px-4 py-2 rounded-lg bg-indigo-600 text-white text-sm font-semibold hover:bg-indigo-700 cursor-pointer">
                    Upload Photo
                </button>
            </div>
        </form>

        <form x-show="tab === 'manual'" x-cloak method="POST" action="{{ route('businesses.sources.manual', $business) }}" class="space-y-4">
            @csrf
            <div>
                <label for="manual_label" class="block text-sm font-medium text-slate-700">Title *</label>
                <input id="manual_label" name="label" type="text" required placeholder="e.g. Hours, Phone & Services"
                       class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label for="manual_content" class="block text-sm font-medium text-slate-700">Business Details *</label>
                <textarea id="manual_content" name="content" rows="4" required placeholder="Paste phone numbers, opening hours, address, services, or menu items..."
                          class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>
            </div>
            <button type="submit" class="px-4 py-2 rounded-lg bg-indigo-600 text-white text-sm font-semibold hover:bg-indigo-700 cursor-pointer">
                Save Details
            </button>
        </form>
    </div>
</div>

<div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-xs">
    <h2 class="text-lg font-semibold text-slate-900">Collected Sources ({{ $sources->count() }})</h2>

    @if ($sources->isEmpty())
        <p class="mt-4 text-sm text-slate-500">No sources added yet. Use the tabs above to add links, PDFs, photos, or manual text.</p>
    @else
        <div class="mt-4 divide-y divide-slate-100">
            @foreach ($sources as $source)
                <div class="py-4 flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4">
                    <div class="space-y-1 flex-1">
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="rounded bg-slate-100 px-2 py-0.5 text-xs font-semibold uppercase text-slate-700">
                                {{ str_replace('_', ' ', $source->type) }}
                            </span>
                            <span class="font-semibold text-slate-900 text-sm">{{ $source->label }}</span>
                            <span class="rounded-full px-2.5 py-0.5 text-xs font-medium
                                {{ $source->extraction_status === 'extracted' ? 'bg-emerald-50 text-emerald-700' : ($source->extraction_status === 'restricted' ? 'bg-amber-50 text-amber-700' : 'bg-rose-50 text-rose-700') }}">
                                {{ ucfirst($source->extraction_status) }}
                            </span>
                            @if (!empty($source->metadata['ocr']))
                                <span class="rounded-full bg-indigo-50 px-2 py-0.5 text-[11px] font-semibold text-indigo-700">OCR</span>
                            @endif
                        </div>

                        @if ($source->url)
                            <div class="text-xs text-slate-500 break-all">{{ $source->url }}</div>
                        @endif

                        @if ($source->extraction_error)
                            <p class="text-xs text-amber-800 bg-amber-50 border border-amber-200 rounded-lg px-3 py-2 mt-2">
                                {{ $source->extraction_error }}
                            </p>
                        @endif

                        @if ($source->type === 'image')
                            <div class="mt-2 flex flex-col sm:flex-row gap-3 items-start">
                                <img src="{{ route('media.source', $source) }}" alt="{{ $source->label }}" class="h-24 w-36 object-cover rounded-lg border border-slate-200 shrink-0">
                                @if ($source->extracted_text)
                                    <p class="text-xs text-slate-600 bg-slate-50 rounded-lg p-3 max-h-24 overflow-y-auto whitespace-pre-line flex-1">{{ \Illuminate\Support\Str::limit($source->extracted_text, 600) }}</p>
                                @endif
                            </div>
                        @elseif ($source->extracted_text)
                            <p class="mt-2 text-xs text-slate-600 bg-slate-50 rounded-lg p-3 max-h-28 overflow-y-auto whitespace-pre-line">{{ \Illuminate\Support\Str::limit($source->extracted_text, 600) }}</p>
                        @endif
                    </div>

                    <div class="flex items-center gap-2 shrink-0">
                        @if ($source->type !== 'manual')
                            <form method="POST" action="{{ route('businesses.sources.extract', [$business, $source]) }}">
                                @csrf
                                <button type="submit" class="px-3 py-1.5 rounded-lg border border-slate-300 text-xs font-medium text-slate-700 hover:bg-slate-50 cursor-pointer">
                                    {{ $source->type === 'image' ? 'Scan Text (OCR)' : 'Re-extract' }}
                                </button>
                            </form>
                        @endif
                        <form method="POST" action="{{ route('businesses.sources.destroy', [$business, $source]) }}" onsubmit="return confirm('Remove this source?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="px-3 py-1.5 rounded-lg border border-rose-200 text-xs font-medium text-rose-700 hover:bg-rose-50 cursor-pointer">
                                Remove
                            </button>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
@endsection
