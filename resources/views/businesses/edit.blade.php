@extends('layouts.app')

@section('title', 'Edit ' . $business->name . ' - AI Builds My Website')

@section('content')
<div class="max-w-2xl mx-auto">
    <div class="mb-6">
        <a href="{{ route('businesses.show', $business) }}" class="text-sm text-indigo-600 hover:underline">&larr; Back to {{ $business->name }}</a>
        <h1 class="mt-2 text-2xl font-bold text-slate-900">Edit Business Profile</h1>
    </div>

    <form method="POST" action="{{ route('businesses.update', $business) }}" class="bg-white rounded-2xl border border-slate-200 p-6 sm:p-8 space-y-5 shadow-xs">
        @csrf
        @method('PUT')

        <div>
            <label for="name" class="block text-sm font-medium text-slate-700">Business name *</label>
            <input id="name" name="name" type="text" value="{{ old('name', $business->name) }}" required
                   class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500">
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label for="category" class="block text-sm font-medium text-slate-700">Category</label>
                <input id="category" name="category" type="text" value="{{ old('category', $business->category) }}"
                       class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500">
            </div>

            <div>
                <label for="city" class="block text-sm font-medium text-slate-700">City</label>
                <input id="city" name="city" type="text" value="{{ old('city', $business->city) }}"
                       class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500">
            </div>
        </div>

        <div>
            <label for="country" class="block text-sm font-medium text-slate-700">Country</label>
            <input id="country" name="country" type="text" value="{{ old('country', $business->country) }}"
                   class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500">
        </div>

        <div>
            <label for="description" class="block text-sm font-medium text-slate-700">Short business overview</label>
            <textarea id="description" name="description" rows="4"
                      class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500">{{ old('description', $business->description) }}</textarea>
        </div>

        <div class="flex items-center justify-between pt-2">
            <button type="submit" class="px-5 py-2 rounded-lg bg-indigo-600 text-white text-sm font-semibold hover:bg-indigo-700 cursor-pointer">
                Save Changes
            </button>
            <a href="{{ route('businesses.show', $business) }}" class="px-4 py-2 rounded-lg border border-slate-300 text-sm font-medium text-slate-700 hover:bg-slate-50">
                Cancel
            </a>
        </div>
    </form>

    <div class="mt-8 bg-white rounded-2xl border border-rose-200 p-6 flex items-center justify-between">
        <div>
            <h2 class="text-sm font-semibold text-rose-800">Delete Business</h2>
            <p class="text-xs text-slate-600 mt-0.5">Permanently removes this business, its sources, facts, and websites.</p>
        </div>
        <form method="POST" action="{{ route('businesses.destroy', $business) }}" onsubmit="return confirm('Delete this business and all its data?');">
            @csrf
            @method('DELETE')
            <button type="submit" class="px-4 py-2 rounded-lg bg-rose-600 text-white text-xs font-semibold hover:bg-rose-700 cursor-pointer">
                Delete
            </button>
        </form>
    </div>
</div>
@endsection
