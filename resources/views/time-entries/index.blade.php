@extends('layouts.app')

@section('header')
    <h1 class="text-xl font-semibold text-slate-800 dark:text-gray-100 tracking-tight">
        {{ __('My time') }}
    </h1>
@endsection

@section('content')
    <div class="py-8">
        <div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="card p-5 mb-6">
                <form method="get" action="{{ route('time-entries.index') }}" class="flex flex-wrap items-end gap-4">
                    <div>
                        <label for="from" class="block text-sm font-medium text-slate-700 dark:text-gray-300 mb-1">{{ __('From') }}</label>
                        <input type="date" name="from" id="from" value="{{ request('from', now()->startOfWeek()->format('Y-m-d')) }}"
                               class="rounded-xl border-slate-300 dark:border-gray-600 bg-slate-50/50 dark:bg-gray-800 py-2 px-3 text-slate-800 dark:text-gray-100 focus:bg-white dark:focus:bg-gray-800">
                    </div>
                    <div>
                        <label for="to" class="block text-sm font-medium text-slate-700 dark:text-gray-300 mb-1">{{ __('To') }}</label>
                        <input type="date" name="to" id="to" value="{{ request('to', now()->format('Y-m-d')) }}"
                               class="rounded-xl border-slate-300 dark:border-gray-600 bg-slate-50/50 dark:bg-gray-800 py-2 px-3 text-slate-800 dark:text-gray-100 focus:bg-white dark:focus:bg-gray-800">
                    </div>
                    <button type="submit" class="inline-flex items-center px-4 py-2.5 bg-primary-600 dark:bg-primary-500 text-white text-sm font-semibold rounded-xl shadow-sm hover:bg-primary-700 dark:hover:bg-primary-600 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2 dark:focus:ring-offset-gray-900 transition">
                        {{ __('Filter') }}
                    </button>
                </form>
            </div>

            <div class="card overflow-hidden">
                <div class="p-6 sm:p-8">
                    @if ($entries->isEmpty())
                        <p class="text-slate-500 dark:text-gray-400 py-4">{{ __('No time entries in this range.') }}</p>
                    @else
                        <ul class="divide-y divide-slate-100 dark:divide-gray-800">
                            @foreach ($entries as $entry)
                                <li class="py-4 flex flex-wrap items-center justify-between gap-3 first:pt-0">
                                    <div class="min-w-0 flex-1">
                                        @php $jiraUrl = config('jira.base_url') ? rtrim(config('jira.base_url'), '/') . '/browse/' . $entry->jira_issue_key : null; @endphp
                                        @if ($jiraUrl)
                                            <a href="{{ $jiraUrl }}" target="_blank" rel="noopener noreferrer" class="font-mono font-semibold text-primary-600 dark:text-primary-400 hover:underline">{{ $entry->jira_issue_key }}</a>
                                        @else
                                            <span class="font-mono font-semibold text-primary-600 dark:text-primary-400">{{ $entry->jira_issue_key }}</span>
                                        @endif
                                        @if ($entry->jira_issue_summary)
                                            <span class="text-slate-600 dark:text-gray-400"> — {{ Str::limit($entry->jira_issue_summary, 50) }}</span>
                                        @endif
                                        <div class="text-sm text-slate-500 dark:text-gray-500 mt-0.5">
                                            {{ $entry->date->format('M j, Y') }}
                                            @if ($entry->comment)
                                                · {{ Str::limit($entry->comment, 40) }}
                                            @endif
                                        </div>
                                    </div>
                                    <div class="flex items-center gap-3 shrink-0">
                                        <span class="font-medium text-slate-700 dark:text-gray-300 tabular-nums">{{ $entry->formatted_duration }}</span>
                                        <form method="post" action="{{ route('time-entries.destroy', $entry) }}" class="inline" onsubmit="return confirm('{{ __('Delete this entry?') }}');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-sm text-slate-400 dark:text-gray-500 hover:text-red-600 dark:hover:text-red-400 transition">{{ __('Delete') }}</button>
                                        </form>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                        <div class="mt-6 pt-4 border-t border-slate-100 dark:border-gray-800">
                            {{ $entries->links() }}
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
