@extends('layouts.app')

@section('title', 'My Businesses - AI Builds My Website')

@section('content')
<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-8">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">My Businesses</h1>
        <p class="mt-1 text-sm text-slate-600">Select a business workspace or create a new one to start building.</p>
    </div>
    <a href="{{ route('businesses.create') }}"
       class="inline-flex items-center justify-center px-4 py-2.5 rounded-lg bg-indigo-600 text-white text-sm font-semibold hover:bg-indigo-700 shadow-xs">
        + New Business
    </a>
</div>

@if ($businesses->isEmpty())
    <div class="bg-white rounded-2xl border border-dashed border-slate-300 p-12 text-center">
        <h2 class="text-lg font-semibold text-slate-900">No businesses yet</h2>
        <p class="mt-2 text-sm text-slate-600 max-w-md mx-auto">
            Create your first business profile to upload PDFs, add social or website links, verify facts, and generate a website.
        </p>
        <a href="{{ route('businesses.create') }}"
           class="mt-6 inline-flex items-center px-5 py-2.5 rounded-lg bg-indigo-600 text-white text-sm font-semibold hover:bg-indigo-700">
            Create First Business
        </a>
    </div>
@else
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        @foreach ($businesses as $business)
            <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-xs flex flex-col justify-between">
                <div>
                    <div class="flex items-start justify-between gap-3">
                        <h2 class="text-lg font-semibold text-slate-900">
                            <a href="{{ route('businesses.show', $business) }}" class="hover:text-indigo-600">
                                {{ $business->name }}
                            </a>
                        </h2>
                        @if ($business->category)
                            <span class="shrink-0 rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-700">
                                {{ $business->category }}
                            </span>
                        @endif
                    </div>

                    @if ($business->city || $business->country)
                        <p class="mt-1 text-xs text-slate-500">
                            {{ collect([$business->city, $business->country])->filter()->implode(', ') }}
                        </p>
                    @endif

                    @if ($business->description)
                        <p class="mt-3 text-sm text-slate-600 line-clamp-2">{{ $business->description }}</p>
                    @endif
                </div>

                <div class="mt-6 pt-4 border-t border-slate-100">
                    <div class="flex items-center justify-between text-xs text-slate-500 mb-4">
                        <span>{{ $business->sources_count }} sources</span>
                        <span>{{ $business->facts_count }} facts</span>
                        <span>{{ $business->websites_count }} websites</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <a href="{{ route('businesses.show', $business) }}"
                           class="flex-1 text-center px-3 py-2 rounded-lg bg-indigo-600 text-white text-xs font-semibold hover:bg-indigo-700">
                            Open Workspace
                        </a>
                        <a href="{{ route('businesses.edit', $business) }}"
                           class="px-3 py-2 rounded-lg border border-slate-300 text-slate-700 text-xs font-medium hover:bg-slate-50">
                            Edit
                        </a>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
@endif
@endsection
