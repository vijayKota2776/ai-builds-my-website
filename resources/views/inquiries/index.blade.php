@extends('layouts.app')

@section('title', 'Visitor Inquiries - ' . $business->name)

@section('content')
<div class="mb-8 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
    <div>
        <a href="{{ route('businesses.show', $business) }}" class="text-sm text-indigo-600 hover:underline">&larr; Back to {{ $business->name }}</a>
        <h1 class="mt-2 text-2xl font-bold text-slate-900">Visitor Inquiries ({{ $inquiries->count() }})</h1>
        <p class="mt-1 text-sm text-slate-600">Messages submitted by visitors through your published website.</p>
    </div>
</div>

@if ($inquiries->isEmpty())
    <div class="bg-white rounded-2xl border border-dashed border-slate-300 p-12 text-center text-sm text-slate-600">
        No visitor inquiries yet. Once your website is published, messages from visitors will appear here.
    </div>
@else
    <div class="space-y-4">
        @foreach ($inquiries as $inquiry)
            <div class="bg-white rounded-2xl border {{ $inquiry->status === 'new' ? 'border-indigo-300' : 'border-slate-200' }} p-6 shadow-xs">
                <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-4">
                    <div class="space-y-1">
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="font-bold text-slate-900">{{ $inquiry->visitor_name }}</span>
                            <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold
                                {{ $inquiry->status === 'new' ? 'bg-indigo-50 text-indigo-700' : ($inquiry->status === 'read' ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600') }}">
                                {{ ucfirst($inquiry->status) }}
                            </span>
                            <span class="text-xs text-slate-400">{{ $inquiry->created_at->diffForHumans() }}</span>
                        </div>
                        <div class="text-xs text-slate-600 flex flex-wrap gap-3">
                            @if ($inquiry->visitor_email)
                                <span>Email: <a href="mailto:{{ $inquiry->visitor_email }}" class="text-indigo-600 hover:underline">{{ $inquiry->visitor_email }}</a></span>
                            @endif
                            @if ($inquiry->visitor_phone)
                                <span>Phone: <a href="tel:{{ $inquiry->visitor_phone }}" class="text-indigo-600 hover:underline">{{ $inquiry->visitor_phone }}</a></span>
                            @endif
                        </div>
                        <p class="mt-3 text-sm text-slate-800 whitespace-pre-line">{{ $inquiry->message }}</p>
                    </div>

                    <div class="flex items-center gap-2 shrink-0">
                        @if ($inquiry->status !== 'read')
                            <form method="POST" action="{{ route('businesses.inquiries.update', [$business, $inquiry]) }}">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="status" value="read">
                                <button type="submit" class="px-3 py-1.5 rounded-lg border border-slate-300 text-xs font-medium text-slate-700 hover:bg-slate-50 cursor-pointer">
                                    Mark Read
                                </button>
                            </form>
                        @endif
                        @if ($inquiry->status !== 'archived')
                            <form method="POST" action="{{ route('businesses.inquiries.update', [$business, $inquiry]) }}">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="status" value="archived">
                                <button type="submit" class="px-3 py-1.5 rounded-lg border border-slate-300 text-xs font-medium text-slate-600 hover:bg-slate-50 cursor-pointer">
                                    Archive
                                </button>
                            </form>
                        @endif
                        <form method="POST" action="{{ route('businesses.inquiries.destroy', [$business, $inquiry]) }}" onsubmit="return confirm('Delete this inquiry?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="px-3 py-1.5 rounded-lg border border-rose-200 text-xs font-medium text-rose-700 hover:bg-rose-50 cursor-pointer">
                                Delete
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
@endif
@endsection
