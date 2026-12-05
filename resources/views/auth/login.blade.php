@extends('layouts.app')

@section('title', 'Sign In - AI Builds My Website')

@section('content')
<div class="max-w-md mx-auto bg-white p-8 rounded-2xl border border-slate-200 shadow-xs">
    <h1 class="text-2xl font-bold text-slate-900">Sign in to your account</h1>
    <p class="mt-1 text-sm text-slate-600">Manage your businesses, verify facts, and publish websites.</p>

    <form method="POST" action="{{ route('login') }}" class="mt-6 space-y-4">
        @csrf
        <div>
            <label for="email" class="block text-sm font-medium text-slate-700">Email address</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus
                   class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500">
        </div>

        <div>
            <label for="password" class="block text-sm font-medium text-slate-700">Password</label>
            <input id="password" name="password" type="password" required
                   class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500">
        </div>

        <div class="flex items-center justify-between text-sm">
            <label class="inline-flex items-center gap-2 text-slate-600">
                <input type="checkbox" name="remember" class="rounded border-slate-300 text-indigo-600">
                <span>Remember me</span>
            </label>
        </div>

        <button type="submit" class="w-full py-2.5 px-4 rounded-lg bg-indigo-600 text-white font-semibold text-sm hover:bg-indigo-700 cursor-pointer">
            Sign In
        </button>
    </form>

    <p class="mt-5 text-center text-sm text-slate-600">
        New here? <a href="{{ route('register') }}" class="text-indigo-600 font-semibold hover:underline">Create an account</a>
    </p>
</div>
@endsection
