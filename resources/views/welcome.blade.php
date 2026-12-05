@extends('layouts.app')

@section('title', 'AI Builds My Website')

@section('content')
<div class="py-10 lg:py-16">
    <div class="max-w-3xl mx-auto text-center">
        <span class="inline-flex items-center rounded-full bg-indigo-50 px-3 py-1 text-xs font-semibold text-indigo-700 ring-1 ring-inset ring-indigo-600/20">
            Zero-Hallucination Business Website Builder
        </span>
        <h1 class="mt-4 text-4xl sm:text-5xl font-extrabold tracking-tight text-slate-900">
            Turn your business information into a ready-to-publish website.
        </h1>
        <p class="mt-5 text-lg text-slate-600">
            Upload PDFs, menus, price lists, photos, and links. We extract verifiable business facts, flag conflicts for your confirmation, and generate a clean editable website with a public URL.
        </p>

        <div class="mt-8 flex flex-wrap justify-center gap-4">
            @auth
                <a href="{{ route('businesses.index') }}" class="px-6 py-3 rounded-xl bg-indigo-600 text-white font-semibold hover:bg-indigo-700 shadow-sm">
                    Go to My Businesses
                </a>
            @else
                <a href="{{ route('register') }}" class="px-6 py-3 rounded-xl bg-indigo-600 text-white font-semibold hover:bg-indigo-700 shadow-sm">
                    Create Free Account
                </a>
                <a href="{{ route('login') }}" class="px-6 py-3 rounded-xl bg-white text-slate-800 font-semibold border border-slate-300 hover:bg-slate-50">
                    Sign In
                </a>
            @endauth
        </div>
    </div>

    <div class="mt-14 grid grid-cols-1 md:grid-cols-3 gap-6">
        <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-xs">
            <div class="text-xs font-bold uppercase tracking-wider text-indigo-600">01 &middot; Collect Sources</div>
            <h2 class="mt-2 text-lg font-semibold text-slate-900">PDFs, Links &amp; Photos</h2>
            <p class="mt-2 text-sm text-slate-600">Provide your existing website, social links, Google Business URL, menu PDFs, price lists, and gallery images.</p>
        </div>
        <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-xs">
            <div class="text-xs font-bold uppercase tracking-wider text-indigo-600">02 &middot; Verify Facts</div>
            <h2 class="mt-2 text-lg font-semibold text-slate-900">Never Invent Facts</h2>
            <p class="mt-2 text-sm text-slate-600">Every fact links back to its source. Conflicting phone numbers or missing opening hours are flagged for your approval.</p>
        </div>
        <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-xs">
            <div class="text-xs font-bold uppercase tracking-wider text-indigo-600">03 &middot; Edit &amp; Publish</div>
            <h2 class="mt-2 text-lg font-semibold text-slate-900">Section-Level Control</h2>
            <p class="mt-2 text-sm text-slate-600">Edit or regenerate individual sections without losing approved content, then publish to a unique public URL.</p>
        </div>
    </div>
</div>
@endsection
