@extends('layouts.app')

@section('header')
    <h1 class="text-xl font-semibold text-slate-800 dark:text-gray-100 tracking-tight">
        {{ __('Dashboard') }}
    </h1>
@endsection

@section('content')
    <div class="py-8">
        <div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">
            @if (session('status'))
                <div class="rounded-xl bg-primary-50 dark:bg-primary-900/30 border border-primary-200/60 dark:border-primary-800/50 px-4 py-3 text-sm text-primary-800 dark:text-primary-200">
                    {{ session('status') }}
                </div>
            @endif

            {{-- Log time form --}}
            <div class="card">
                <div class="p-6 sm:p-8">
                    <h2 class="text-base font-semibold text-slate-800 dark:text-gray-100 mb-5">{{ __('Log time') }}</h2>
                    <form id="log-time-form" method="post" action="{{ route('time-entries.store') }}" class="space-y-5">
                        @csrf
                        <div>
                            <label for="jira_issue_key" class="block text-sm font-medium text-slate-700 dark:text-gray-300 mb-1.5">{{ __('Ticket') }}</label>
                            <div class="relative">
                                <input type="text"
                                       id="jira_issue_key"
                                       value="{{ old('jira_issue_key') }}"
                                       placeholder="e.g. PROJ-123 or select from list"
                                       autocomplete="off"
                                       class="block w-full rounded-xl border-slate-300 dark:border-gray-600 bg-slate-50/50 dark:bg-gray-800 py-2.5 pr-10 text-slate-800 dark:text-gray-100 placeholder-slate-400 dark:placeholder-gray-500 focus:bg-white dark:focus:bg-gray-800 focus:border-primary-500 dark:focus:border-primary-500"
                                       aria-describedby="jira_issue_key_error"
                                       aria-expanded="false"
                                       aria-haspopup="listbox"
                                       role="combobox">
                                <input type="hidden" name="jira_issue_key" id="jira_issue_key_hidden" value="{{ old('jira_issue_key') }}">
                                <div id="ticket-dropdown" class="absolute left-0 right-0 top-full z-20 mt-1.5 hidden max-h-64 overflow-auto rounded-xl border border-slate-200 dark:border-gray-700 bg-white dark:bg-gray-900 shadow-lg ring-1 ring-slate-900/5 dark:ring-white/5" role="listbox"></div>
                                <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3">
                                    <svg class="h-4 w-4 text-slate-400 dark:text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                </div>
                            </div>
                            <p class="mt-1.5 text-xs text-slate-500 dark:text-gray-400">
                                {{ __('Start typing to search.') }}
                                <button type="button" id="refresh-tickets-btn" class="text-primary-600 dark:text-primary-400 font-medium hover:text-primary-700 dark:hover:text-primary-300 hover:underline">{{ __('Refresh from Jira') }}</button>
                            </p>
                            @error('jira_issue_key')
                                <p id="jira_issue_key_error" class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                            <div>
                                <label for="time" class="block text-sm font-medium text-slate-700 dark:text-gray-300 mb-1.5">{{ __('Duration') }}</label>
                                <input type="text"
                                       id="time"
                                       name="time"
                                       value="{{ old('time', '1h') }}"
                                       placeholder="1h 30m or 90"
                                       class="block w-full rounded-xl border-slate-300 dark:border-gray-600 bg-slate-50/50 dark:bg-gray-800 py-2.5 text-slate-800 dark:text-gray-100 placeholder-slate-400 dark:placeholder-gray-500 focus:bg-white dark:focus:bg-gray-800">
                                <div class="mt-2 flex flex-wrap gap-1.5">
                                    @foreach (['15m', '30m', '1h', '2h'] as $preset)
                                        <button type="button" data-duration-preset="{{ $preset }}" class="px-2.5 py-1.5 text-xs font-medium rounded-lg bg-slate-100 dark:bg-gray-700 text-slate-600 dark:text-gray-300 hover:bg-primary-100 dark:hover:bg-primary-900/40 hover:text-primary-700 dark:hover:text-primary-300 transition">
                                            {{ $preset }}
                                        </button>
                                    @endforeach
                                </div>
                                @error('time')
                                    <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                                @enderror
                            </div>
                            <div>
                                <label for="date" class="block text-sm font-medium text-slate-700 dark:text-gray-300 mb-1.5">{{ __('Date') }}</label>
                                <input type="date"
                                       id="date"
                                       name="date"
                                       value="{{ old('date', now()->format('Y-m-d')) }}"
                                       class="block w-full rounded-xl border-slate-300 dark:border-gray-600 bg-slate-50/50 dark:bg-gray-800 py-2.5 text-slate-800 dark:text-gray-100 focus:bg-white dark:focus:bg-gray-800">
                                @error('date')
                                    <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                        <div>
                            <label for="comment" class="block text-sm font-medium text-slate-700 dark:text-gray-300 mb-1.5">{{ __('Comment') }} <span class="font-normal text-slate-400 dark:text-gray-500">({{ __('optional') }})</span></label>
                            <input type="text"
                                   id="comment"
                                   name="comment"
                                   value="{{ old('comment') }}"
                                   placeholder="{{ __('What did you work on?') }}"
                                   class="block w-full rounded-xl border-slate-300 dark:border-gray-600 bg-slate-50/50 dark:bg-gray-800 py-2.5 text-slate-800 dark:text-gray-100 placeholder-slate-400 dark:placeholder-gray-500 focus:bg-white dark:focus:bg-gray-800">
                            @error('comment')
                                <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="flex justify-end pt-1">
                            <x-primary-button type="submit" id="log-time-submit">{{ __('Log time') }}</x-primary-button>
                        </div>
                    </form>
                </div>
            </div>

            {{-- Today's summary --}}
            <div class="card">
                <div class="p-6 sm:p-8">
                    <div class="flex flex-wrap items-center justify-between gap-4 mb-4">
                        <h2 class="text-base font-semibold text-slate-800 dark:text-gray-100">{{ __('Today') }}</h2>
                        <span class="text-2xl font-bold tabular-nums text-primary-600 dark:text-primary-400" id="today-total">
                            @php
                                $h = (int) floor($totalSecondsToday / 3600);
                                $m = (int) floor(($totalSecondsToday % 3600) / 60);
                                $parts = [];
                                if ($h > 0) $parts[] = $h . 'h';
                                $parts[] = $m . 'm';
                            @endphp
                            {{ implode(' ', $parts) }}
                        </span>
                    </div>
                    @if ($todayEntries->isEmpty())
                        <p class="text-sm text-slate-500 dark:text-gray-400 py-2">{{ __('No time logged today yet.') }}</p>
                    @else
                        <ul id="today-entries-list" class="divide-y divide-slate-100 dark:divide-gray-800">
                            @foreach ($todayEntries as $entry)
                                <li class="py-4 flex flex-wrap items-center justify-between gap-3 first:pt-0" data-entry-id="{{ $entry->id }}">
                                    <div class="min-w-0 flex-1">
                                        @php $jiraUrl = config('jira.base_url') ? rtrim(config('jira.base_url'), '/') . '/browse/' . $entry->jira_issue_key : null; @endphp
                                        @if ($jiraUrl)
                                            <a href="{{ $jiraUrl }}" target="_blank" rel="noopener noreferrer" class="font-mono font-semibold text-primary-600 dark:text-primary-400 hover:underline">{{ $entry->jira_issue_key }}</a>
                                        @else
                                            <span class="font-mono font-semibold text-primary-600 dark:text-primary-400">{{ $entry->jira_issue_key }}</span>
                                        @endif
                                        @if ($entry->jira_issue_summary)
                                            <span class="text-slate-600 dark:text-gray-400"> — {{ Str::limit($entry->jira_issue_summary, 45) }}</span>
                                        @endif
                                        @if ($entry->comment)
                                            <div class="text-sm text-slate-500 dark:text-gray-500 mt-0.5">{{ Str::limit($entry->comment, 50) }}</div>
                                        @endif
                                    </div>
                                    <div class="flex items-center gap-3 shrink-0">
                                        <span class="font-medium text-slate-700 dark:text-gray-300 tabular-nums">{{ $entry->formatted_duration }}</span>
                                        <form method="post" action="{{ route('time-entries.destroy', $entry) }}" class="inline delete-entry-form">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-sm text-slate-400 dark:text-gray-500 hover:text-red-600 dark:hover:text-red-400 transition">{{ __('Delete') }}</button>
                                        </form>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            var ticketInput = document.getElementById('jira_issue_key');
            var dropdown = document.getElementById('ticket-dropdown');
            var timeInput = document.getElementById('time');
            var form = document.getElementById('log-time-form');
            var hiddenInput = document.getElementById('jira_issue_key_hidden');
            if (!ticketInput || !dropdown || !hiddenInput) return;

            var tickets = [];
            var highlightedIndex = -1;
            var blurTimeout;

            function keyFromDisplay(val) {
                var s = (val || '').trim();
                var sep = s.indexOf(' — ');
                return sep >= 0 ? s.substring(0, sep).trim() : s;
            }
            function syncHidden() {
                hiddenInput.value = keyFromDisplay(ticketInput.value);
                ticketInput.setCustomValidity(hiddenInput.value ? '' : '{{ __("Please select or enter a ticket.") }}');
            }
            function hideDropdown() {
                dropdown.classList.add('hidden');
                dropdown.innerHTML = '';
                ticketInput.setAttribute('aria-expanded', 'false');
                highlightedIndex = -1;
            }
            function showDropdown() {
                if (tickets.length) {
                    dropdown.classList.remove('hidden');
                    ticketInput.setAttribute('aria-expanded', 'true');
                } else {
                    hideDropdown();
                }
            }
            function selectTicket(t) {
                var display = t.key + (t.summary ? ' — ' + t.summary : '');
                ticketInput.value = display;
                syncHidden();
                hideDropdown();
                ticketInput.focus();
            }
            function renderDropdown() {
                dropdown.innerHTML = '';
                if (!tickets.length) {
                    var empty = document.createElement('div');
                    empty.className = 'px-4 py-3 text-sm text-slate-500 dark:text-gray-400';
                    empty.textContent = '{{ __("No tickets found. Try refreshing.") }}';
                    dropdown.appendChild(empty);
                } else {
                    tickets.forEach(function (t, i) {
                        var item = document.createElement('div');
                        item.setAttribute('role', 'option');
                        item.setAttribute('data-index', i);
                        item.className = 'flex cursor-pointer flex-col gap-0.5 border-b border-slate-100 dark:border-gray-800 px-4 py-3 last:border-b-0 hover:bg-slate-50 dark:hover:bg-gray-800 focus:bg-slate-50 dark:focus:bg-gray-800 focus:outline-none';
                        item.innerHTML = '<span class="font-mono text-sm font-semibold text-primary-600 dark:text-primary-400">' + escapeHtml(t.key) + '</span>' + (t.summary ? '<span class="min-w-0 truncate text-sm text-slate-500 dark:text-gray-400">' + escapeHtml(t.summary) + '</span>' : '');
                        item.addEventListener('click', function (e) { e.preventDefault(); selectTicket(t); });
                        item.addEventListener('mousedown', function (e) { e.preventDefault(); });
                        dropdown.appendChild(item);
                    });
                }
                dropdown.style.maxHeight = '16rem';
                dropdown.style.overflowY = 'auto';
                showDropdown();
            }
            function escapeHtml(s) {
                var div = document.createElement('div');
                div.textContent = s;
                return div.innerHTML;
            }

            function loadTickets(q) {
                var url = '{{ route("jira.tickets.search") }}' + (q ? '?q=' + encodeURIComponent(q) : '');
                fetch(url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
                    .then(function (r) { return r.json(); })
                    .then(function (data) {
                        tickets = data.tickets || [];
                        renderDropdown();
                    })
                    .catch(function () {
                        tickets = [];
                        renderDropdown();
                    });
            }

            var searchTimeout;
            ticketInput.addEventListener('focus', function () {
                clearTimeout(blurTimeout);
                loadTickets(keyFromDisplay(this.value));
            });
            ticketInput.addEventListener('blur', function () {
                blurTimeout = setTimeout(hideDropdown, 200);
            });
            ticketInput.addEventListener('input', function () {
                syncHidden();
                var q = keyFromDisplay(this.value);
                clearTimeout(searchTimeout);
                searchTimeout = setTimeout(function () { loadTickets(q); }, q.length < 1 ? 0 : 200);
            });
            ticketInput.addEventListener('keydown', function (e) {
                if (!dropdown.classList.contains('hidden') && tickets.length) {
                    if (e.key === 'ArrowDown') {
                        e.preventDefault();
                        highlightedIndex = Math.min(highlightedIndex + 1, tickets.length - 1);
                        updateHighlight();
                    } else if (e.key === 'ArrowUp') {
                        e.preventDefault();
                        highlightedIndex = Math.max(highlightedIndex - 1, -1);
                        updateHighlight();
                    } else if (e.key === 'Enter' && highlightedIndex >= 0 && tickets[highlightedIndex]) {
                        e.preventDefault();
                        selectTicket(tickets[highlightedIndex]);
                    } else if (e.key === 'Escape') {
                        e.preventDefault();
                        hideDropdown();
                    }
                }
            });
            function updateHighlight() {
                var opts = dropdown.querySelectorAll('[role="option"][data-index]');
                opts.forEach(function (el, i) {
                    el.classList.toggle('bg-primary-50', i === highlightedIndex);
                    el.classList.toggle('dark:bg-primary-900/30', i === highlightedIndex);
                });
            }

            loadTickets('');
            syncHidden();

            var refreshBtn = document.getElementById('refresh-tickets-btn');
            if (refreshBtn) {
                refreshBtn.addEventListener('click', function () {
                    this.disabled = true;
                    fetch('{{ route("jira.tickets.index") }}?refresh=1', { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
                        .then(function (r) { return r.json(); })
                        .then(function (data) {
                            tickets = data.tickets || [];
                            renderDropdown();
                        })
                        .finally(function () { refreshBtn.disabled = false; });
                });
            }

            document.querySelectorAll('[data-duration-preset]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    timeInput.value = this.getAttribute('data-duration-preset');
                });
            });

            form.addEventListener('submit', function () {
                syncHidden();
                var submitBtn = document.getElementById('log-time-submit');
                if (submitBtn) submitBtn.disabled = true;
            });
        });
    </script>
    @endpush
@endsection
