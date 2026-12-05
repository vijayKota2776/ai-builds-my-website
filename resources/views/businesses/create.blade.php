@extends('layouts.app')

@section('title', 'New Business - AI Builds My Website')

@section('content')
<div class="max-w-2xl mx-auto">
    <div class="mb-6">
        <a href="{{ route('businesses.index') }}" class="text-sm text-indigo-600 hover:underline">&larr; Back to My Businesses</a>
        <h1 class="mt-2 text-2xl font-bold text-slate-900">Create Business Profile</h1>
        <p class="mt-1 text-sm text-slate-600">Provide basic details about your business. All entries become verified starting facts.</p>
    </div>

    <form method="POST" action="{{ route('businesses.store') }}" class="bg-white rounded-2xl border border-slate-200 p-6 sm:p-8 space-y-5 shadow-xs">
        @csrf

        <div>
            <label for="name" class="block text-sm font-medium text-slate-700">Business name *</label>
            <input id="name" name="name" type="text" value="{{ old('name') }}" required placeholder="e.g. Spice Garden Kitchen"
                   class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500">
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label for="category" class="block text-sm font-medium text-slate-700">Category</label>
                <input id="category" name="category" type="text" value="{{ old('category') }}" placeholder="e.g. Restaurant, Salon, Clinic"
                       class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500">
            </div>

            <div>
                <label for="city" class="block text-sm font-medium text-slate-700">City</label>
                <input id="city" name="city" type="text" value="{{ old('city') }}" placeholder="e.g. Pune"
                       class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500">
            </div>
        </div>

        <div>
            <label for="country" class="block text-sm font-medium text-slate-700">Country</label>
            <input id="country" name="country" type="text" value="{{ old('country') }}" placeholder="e.g. India"
                   class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500">
        </div>

        <div>
            <label for="description" class="block text-sm font-medium text-slate-700">Short business overview</label>
            <textarea id="description" name="description" rows="4" placeholder="Describe what your business offers in your own words..."
                      class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500">{{ old('description') }}</textarea>
        </div>

        <div class="flex items-center justify-end gap-3 pt-2">
            <a href="{{ route('businesses.index') }}" class="px-4 py-2 rounded-lg border border-slate-300 text-sm font-medium text-slate-700 hover:bg-slate-50">
                Cancel
            </a>
            <button type="submit" class="px-5 py-2 rounded-lg bg-indigo-600 text-white text-sm font-semibold hover:bg-indigo-700 cursor-pointer">
                Create Business
            </button>
        </div>
    </form>
</div>
@endsection
