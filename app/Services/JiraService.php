<?php

namespace App\Services;

use App\Models\JiraTicketCache;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class JiraService
{
    public function __construct(
        protected string $baseUrl,
        protected string $email,
        protected string $apiToken,
        protected string $apiVersion = '3'
    ) {
        $this->baseUrl = rtrim($baseUrl, '/');
    }

    /**
     * Build service from config. Always uses JIRA_EMAIL and JIRA_API_TOKEN from .env (one shared account).
     * The logged-in user is used only to filter which tickets to show (assignee), not for credentials.
     */
    public static function forConfig(): ?self
    {
        $baseUrl = config('jira.base_url');
        $email = config('jira.email');
        $token = config('jira.api_token');
        $apiVersion = (string) config('jira.api_version', '3');

        if (empty($baseUrl) || empty($email) || empty($token)) {
            Log::info('JiraService: forConfig skipped — missing JIRA_BASE_URL, JIRA_EMAIL, or JIRA_API_TOKEN in .env');
            return null;
        }

        return new self($baseUrl, $email, $token, $apiVersion);
    }

    protected function restUrl(string $path): string
    {
        return $this->baseUrl . '/rest/api/' . $this->apiVersion . '/' . ltrim($path, '/');
    }

    protected function issueSearchUrl(): string
    {
        // Jira Cloud has removed GET /rest/api/3/search; use /rest/api/3/search/jql instead.
        if ($this->apiVersion === '3') {
            return $this->restUrl('search/jql');
        }

        return $this->restUrl('search');
    }

    /**
     * Resolve a user's email to their Jira Cloud accountId (required for assignee JQL in most instances).
     */
    public function findAccountIdByEmail(string $email): ?string
    {
        // Use user search (does not require project/issue context).
        $url = $this->restUrl('user/search');
        $response = Http::withBasicAuth($this->email, $this->apiToken)
            ->acceptJson()
            ->get($url, [
                'query' => $email,
                'maxResults' => 50,
            ]);

        if (! $response->successful()) {
            Log::warning('Jira API user/search failed', [
                'url' => $url,
                'email' => $email,
                'status' => $response->status(),
                'body' => $response->body(),
            ]);
            return null;
        }

        $users = $response->json();
        if (! is_array($users)) {
            Log::warning('Jira API user/search returned non-array', ['response' => $users]);
            return null;
        }
        $emailLower = strtolower($email);
        foreach ($users as $user) {
            $userEmail = $user['emailAddress'] ?? null;
            if ($userEmail && strtolower($userEmail) === $emailLower) {
                $accountId = $user['accountId'] ?? null;
                Log::info('JiraService: resolved email to accountId', ['email' => $email, 'accountId' => $accountId]);
                return $accountId;
            }
        }

        // If email visibility is restricted, Jira may omit emailAddress. If we got exactly one result, use it.
        if (count($users) === 1) {
            $accountId = $users[0]['accountId'] ?? null;
            Log::info('JiraService: single user result (email may be hidden); using accountId', [
                'email' => $email,
                'accountId' => $accountId,
            ]);
            return $accountId;
        }

        Log::info('JiraService: no Jira user matched email', ['email' => $email, 'usersReturned' => count($users)]);
        return null;
    }

    /**
     * Fetch all issues (no assignee filter), ordered by recently updated.
     * Uses a time window so Jira accepts the query (unbounded JQL is often disabled).
     *
     * @return array<int, array{key: string, summary: string, issue_type: string, project_key: string}>
     */
    public function getAllIssues(int $maxResults = 50, int $updatedWithinDays = 90): array
    {
        $jql = 'updated >= -' . max(1, $updatedWithinDays) . 'd ORDER BY updated DESC';
        Log::info('JiraService: getAllIssues (bounded by updated date)', ['jql' => $jql, 'maxResults' => $maxResults]);
        return $this->search($jql, $maxResults);
    }

    /**
     * Fetch issues assigned to the given user (by email). Uses env credentials.
     * Resolves email to Jira accountId first (Jira Cloud uses accountId for assignee), then falls back to email in JQL.
     *
     * @return array<int, array{key: string, summary: string, issue_type: string, project_key: string}>
     */
    public function getIssuesAssignedTo(string $assigneeEmail, int $maxResults = 50): array
    {
        $accountId = $this->findAccountIdByEmail($assigneeEmail);
        if ($accountId !== null) {
            $escaped = str_replace('"', '\\"', $accountId);
            $jql = 'assignee = "' . $escaped . '" ORDER BY updated DESC';
            Log::info('JiraService: getIssuesAssignedTo using accountId', ['assigneeEmail' => $assigneeEmail, 'jql' => $jql]);
            return $this->search($jql, $maxResults);
        }

        $escaped = str_replace('"', '\\"', $assigneeEmail);
        $jql = 'assignee = "' . $escaped . '" ORDER BY updated DESC';
        Log::info('JiraService: getIssuesAssignedTo fallback to email in JQL', ['assigneeEmail' => $assigneeEmail, 'jql' => $jql]);
        return $this->search($jql, $maxResults);
    }

    /**
     * Search issues by JQL or by text (summary/key contains).
     *
     * @return array<int, array{key: string, summary: string, issue_type: string, project_key: string}>
     */
    public function search(string $jql, int $maxResults = 50): array
    {
        $url = $this->issueSearchUrl();
        $response = Http::withBasicAuth($this->email, $this->apiToken)
            ->acceptJson()
            ->get($url, [
                'jql' => $jql,
                'maxResults' => $maxResults,
                'fields' => 'summary,issuetype,project',
            ]);

        if (! $response->successful()) {
            Log::warning('Jira API search failed', [
                'url' => $url,
                'jql' => $jql,
                'status' => $response->status(),
                'body' => $response->body(),
            ]);
            return [];
        }

        $data = $response->json();
        $issues = $data['issues'] ?? [];
        Log::info('Jira API search succeeded', ['jql' => $jql, 'count' => count($issues)]);
        $result = [];

        foreach ($issues as $issue) {
            $result[] = [
                'key' => $issue['key'] ?? '',
                'summary' => $issue['fields']['summary'] ?? '',
                'issue_type' => $issue['fields']['issuetype']['name'] ?? '',
                'project_key' => $issue['fields']['project']['key'] ?? '',
            ];
        }

        return $result;
    }

    /**
     * Find a single issue by key (e.g. PROJ-123).
     */
    public function getIssueByKey(string $key): ?array
    {
        $url = $this->restUrl('issue/' . $key);
        $response = Http::withBasicAuth($this->email, $this->apiToken)
            ->acceptJson()
            ->get($url, ['fields' => 'summary,issuetype,project']);

        if (! $response->successful()) {
            return null;
        }

        $issue = $response->json();
        return [
            'key' => $issue['key'] ?? $key,
            'summary' => $issue['fields']['summary'] ?? '',
            'issue_type' => $issue['fields']['issuetype']['name'] ?? '',
            'project_key' => $issue['fields']['project']['key'] ?? '',
        ];
    }

    /**
     * Get tickets for user: from Jira API (issues assigned to the user), merge with local cache.
     */
    public static function getTicketsForUser(User $user, bool $refresh = false, int $maxResults = 50): Collection
    {
        $service = self::forConfig();
        $fromApi = $service ? $service->getIssuesAssignedTo($user->email, $maxResults) : [];
        $cache = $user->jiraTicketCache()->get()->keyBy('jira_issue_key');

        if ($refresh && $service) {
            foreach ($fromApi as $ticket) {
                $user->jiraTicketCache()->updateOrCreate(
                    ['jira_issue_key' => $ticket['key']],
                    [
                        'summary' => $ticket['summary'],
                        'issue_type' => $ticket['issue_type'],
                        'project_key' => $ticket['project_key'],
                        'cached_at' => now(),
                    ]
                );
            }
        }

        $merged = collect($fromApi)->keyBy('key');
        foreach ($cache as $key => $cached) {
            if (! $merged->has($key)) {
                $merged->put($key, [
                    'key' => $cached->jira_issue_key,
                    'summary' => $cached->summary,
                    'issue_type' => $cached->issue_type,
                    'project_key' => $cached->project_key,
                ]);
            }
        }

        return $merged->values();
    }
}
