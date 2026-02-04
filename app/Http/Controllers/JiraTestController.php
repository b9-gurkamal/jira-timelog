<?php

namespace App\Http\Controllers;

use App\Services\JiraService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class JiraTestController extends Controller
{
    /**
     * Show a simple page that fetches and displays tickets from Jira for the logged-in user (for debugging).
     */
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $configOk = ! empty(config('jira.base_url')) && ! empty(config('jira.email')) && ! empty(config('jira.api_token'));
        $configMessage = $configOk
            ? 'JIRA_BASE_URL, JIRA_EMAIL, and JIRA_API_TOKEN are set in .env.'
            : 'Missing JIRA_BASE_URL, JIRA_EMAIL, or JIRA_API_TOKEN in .env.';

        $apiVersion = (string) config('jira.api_version', '3');
        $baseUrl = config('jira.base_url', '');
        $searchPath = $apiVersion === '3' ? '/rest/api/3/search/jql' : ('/rest/api/' . $apiVersion . '/search');
        $exampleSearchUrl = $baseUrl
            ? rtrim($baseUrl, '/') . $searchPath
            : '';

        $tickets = [];
        $errorMessage = null;

        if ($configOk) {
            $service = JiraService::forConfig();
            if ($service) {
                $tickets = $service->getIssuesAssignedTo($user->email, 50);
            } else {
                $errorMessage = 'JiraService::forConfig() returned null. Check .env and storage/logs/laravel.log.';
            }
        }

        return view('jira-test.index', [
            'configOk' => $configOk,
            'configMessage' => $configMessage,
            'apiVersion' => $apiVersion,
            'exampleSearchUrl' => $exampleSearchUrl,
            'userEmail' => $user->email,
            'tickets' => $tickets,
            'errorMessage' => $errorMessage,
        ]);
    }
}
