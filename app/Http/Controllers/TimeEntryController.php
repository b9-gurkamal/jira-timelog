<?php

namespace App\Http\Controllers;

use App\Models\TimeEntry;
use App\Services\JiraService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class TimeEntryController extends Controller
{
    /**
     * List time entries for the current user. Optional date range (from, to).
     */
    public function index(Request $request)
    {
        $query = Auth::user()->timeEntries()->orderByDesc('date')->orderByDesc('created_at');

        if ($request->filled('from')) {
            $query->where('date', '>=', $request->date('from'));
        }
        if ($request->filled('to')) {
            $query->where('date', '<=', $request->date('to'));
        }

        $entries = $query->paginate(50)->withQueryString();

        if ($request->wantsJson()) {
            return response()->json([
                'entries' => $entries->items(),
                'total_seconds_today' => Auth::user()->timeEntries()
                    ->where('date', today())
                    ->sum('time_spent_seconds'),
            ]);
        }

        return view('time-entries.index', ['entries' => $entries]);
    }

    /**
     * Store a new time entry.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'jira_issue_key' => ['required', 'string', 'max:32', 'regex:/^[A-Z][A-Z0-9]*-[0-9]+$/i'],
            'time' => ['required', 'string'], // e.g. "1h 30m", "90", "90m"
            'date' => ['required', 'date'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ], [
            'jira_issue_key.regex' => 'The ticket key must look like PROJ-123.',
        ]);

        $seconds = self::parseDurationToSeconds($validated['time']);
        if ($seconds <= 0) {
            throw ValidationException::withMessages(['time' => ['Please enter a valid duration (e.g. 1h 30m or 90).']]);
        }

        $summary = $this->resolveSummary($validated['jira_issue_key']);

        Auth::user()->timeEntries()->create([
            'jira_issue_key' => strtoupper($validated['jira_issue_key']),
            'jira_issue_summary' => $summary,
            'time_spent_seconds' => $seconds,
            'date' => $validated['date'],
            'comment' => $validated['comment'] ?? null,
        ]);

        if ($request->wantsJson()) {
            return response()->json(['message' => 'Time logged.', 'total_seconds_today' => Auth::user()->timeEntries()->where('date', today())->sum('time_spent_seconds')], 201);
        }

        return redirect()->route('dashboard')->with('status', 'Time logged.');
    }

    /**
     * Remove the specified time entry.
     */
    public function destroy(Request $request, TimeEntry $timeEntry): RedirectResponse
    {
        $this->authorize('delete', $timeEntry);
        $timeEntry->delete();

        if ($request->wantsJson()) {
            return response()->json(['message' => 'Deleted.', 'total_seconds_today' => Auth::user()->timeEntries()->where('date', today())->sum('time_spent_seconds')]);
        }

        return back()->with('status', 'Entry deleted.');
    }

    /**
     * Parse duration string to seconds. Supports: "1h 30m", "90", "90m", "1.5h", etc.
     */
    public static function parseDurationToSeconds(string $input): int
    {
        $input = trim($input);
        if ($input === '') {
            return 0;
        }
        $total = 0;
        if (preg_match_all('/(\d+(?:\.\d+)?)\s*h(?:ours?)?/i', $input, $m)) {
            foreach ($m[1] as $v) {
                $total += (int) round((float) $v * 3600);
            }
        }
        if (preg_match_all('/(\d+(?:\.\d+)?)\s*m(?:in(?:utes?)?)?/i', $input, $m)) {
            foreach ($m[1] as $v) {
                $total += (int) round((float) $v * 60);
            }
        }
        if ($total > 0) {
            return $total;
        }
        if (preg_match('/^\d+\s*$/i', $input)) {
            return (int) $input * 60;
        }
        if (is_numeric($input)) {
            return (int) round((float) $input * 60);
        }
        return 0;
    }

    private function resolveSummary(string $key): ?string
    {
        $user = Auth::user();
        $cached = $user->jiraTicketCache()->where('jira_issue_key', strtoupper($key))->first();
        if ($cached) {
            return $cached->summary;
        }
        $service = JiraService::forConfig();
        if ($service) {
            $issue = $service->getIssueByKey(strtoupper($key));
            if ($issue) {
                $user->jiraTicketCache()->updateOrCreate(
                    ['jira_issue_key' => $issue['key']],
                    [
                        'summary' => $issue['summary'],
                        'issue_type' => $issue['issue_type'],
                        'project_key' => $issue['project_key'],
                        'cached_at' => now(),
                    ]
                );
                return $issue['summary'];
            }
        }
        return null;
    }
}
