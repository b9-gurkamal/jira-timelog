@extends('layouts.app')

@section('header')
    <h1 class="text-xl font-semibold text-slate-800 dark:text-gray-100 tracking-tight">
        {{ __('Jira connection test') }}
    </h1>
@endsection

@section('content')
    <div class="py-8">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            <div class="card p-6">
                <h3 class="text-base font-semibold text-slate-800 dark:text-gray-100 mb-3">{{ __('Config') }}</h3>
                <p class="text-sm {{ $configOk ? 'text-primary-600 dark:text-primary-400' : 'text-amber-600 dark:text-amber-400' }}">
                    {{ $configMessage }}
                </p>
                @if ($configOk && $exampleSearchUrl)
                    <p class="text-sm text-slate-600 dark:text-gray-400 mt-2">
                        {{ __('API version:') }} <strong>{{ $apiVersion }}</strong>
                        ({{ $apiVersion === '3' ? __('Jira Cloud') : __('Jira Server/Data Center') }})
                    </p>
                    <p class="text-xs text-slate-500 dark:text-gray-500 mt-1 break-all">
                        {{ __('Request URL (search):') }} <code class="bg-slate-100 dark:bg-gray-800 px-1.5 py-0.5 rounded text-slate-700 dark:text-gray-300">{{ $exampleSearchUrl }}</code>
                    </p>
                    @if (str_contains($exampleSearchUrl, '.atlassian.net') && str_contains($exampleSearchUrl, '/jira/'))
                        <p class="text-sm text-amber-600 dark:text-amber-400 mt-2">
                            {{ __('Tip: On Jira Cloud the API path usually has no /jira. Try setting JIRA_BASE_URL to') }}
                            <code class="bg-slate-100 dark:bg-gray-800 px-1 rounded">https://yoursite.atlassian.net</code>
                            {{ __('(without /jira).') }}
                        </p>
                    @endif
                @endif
                <p class="text-sm text-slate-500 dark:text-gray-400 mt-2">
                    {{ __('Logs:') }} <code class="bg-slate-100 dark:bg-gray-800 px-1.5 py-0.5 rounded">storage/logs/laravel.log</code>
                    {{ __('or run') }} <code class="bg-slate-100 dark:bg-gray-800 px-1.5 py-0.5 rounded">php artisan pail</code>
                </p>
            </div>

            <div class="card p-6">
                <h3 class="text-base font-semibold text-slate-800 dark:text-gray-100 mb-2">{{ __('Logged-in user') }}</h3>
                <p class="text-sm text-slate-700 dark:text-gray-300">
                    {{ __('Email:') }} <strong>{{ $userEmail }}</strong>
                </p>
                <p class="text-sm text-slate-500 dark:text-gray-500 mt-1">
                    {{ __('Tickets shown: issues assigned to you, ordered by recently updated.') }}
                </p>
            </div>

            @if ($errorMessage)
                <div class="rounded-xl bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800/50 px-4 py-3">
                    <p class="text-sm text-red-800 dark:text-red-200">{{ $errorMessage }}</p>
                </div>
            @endif

            <div class="card overflow-hidden">
                <div class="p-6">
                    <h3 class="text-base font-semibold text-slate-800 dark:text-gray-100 mb-4">
                        {{ __('Tickets from Jira') }} ({{ count($tickets) }})
                    </h3>
                    @if (count($tickets) === 0)
                        <p class="text-sm text-slate-500 dark:text-gray-400">
                            {{ __('No tickets returned. See storage/logs/laravel.log for API details.') }}
                        </p>
                    @else
                        <div class="overflow-x-auto -mx-6">
                            <table class="min-w-full divide-y divide-slate-200 dark:divide-gray-700">
                                <thead>
                                    <tr class="bg-slate-50/80 dark:bg-gray-800/80">
                                        <th class="px-4 py-3 text-left text-xs font-semibold text-slate-500 dark:text-gray-400 uppercase tracking-wider">Key</th>
                                        <th class="px-4 py-3 text-left text-xs font-semibold text-slate-500 dark:text-gray-400 uppercase tracking-wider">Summary</th>
                                        <th class="px-4 py-3 text-left text-xs font-semibold text-slate-500 dark:text-gray-400 uppercase tracking-wider">Type</th>
                                        <th class="px-4 py-3 text-left text-xs font-semibold text-slate-500 dark:text-gray-400 uppercase tracking-wider">Project</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 dark:divide-gray-800">
                                    @foreach ($tickets as $t)
                                        <tr class="hover:bg-slate-50/50 dark:hover:bg-gray-800/50 transition">
                                            @php $jiraUrl = config('jira.base_url') ? rtrim(config('jira.base_url'), '/') . '/browse/' . $t['key'] : null; @endphp
                                            <td class="px-4 py-3 font-mono text-sm font-semibold">
                                                @if ($jiraUrl)
                                                    <a href="{{ $jiraUrl }}" target="_blank" rel="noopener noreferrer" class="text-primary-600 dark:text-primary-400 hover:underline">{{ $t['key'] }}</a>
                                                @else
                                                    <span class="text-primary-600 dark:text-primary-400">{{ $t['key'] }}</span>
                                                @endif
                                            </td>
                                            <td class="px-4 py-3 text-sm text-slate-800 dark:text-gray-200">{{ $t['summary'] }}</td>
                                            <td class="px-4 py-3 text-sm text-slate-600 dark:text-gray-400">{{ $t['issue_type'] }}</td>
                                            <td class="px-4 py-3 text-sm text-slate-600 dark:text-gray-400">{{ $t['project_key'] }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
