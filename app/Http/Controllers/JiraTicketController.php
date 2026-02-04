<?php

namespace App\Http\Controllers;

use App\Services\JiraService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class JiraTicketController extends Controller
{
    /**
     * List tickets for the current user (Jira "my issues" + local cache). For autocomplete / dropdown.
     */
    public function index(Request $request): JsonResponse
    {
        $user = Auth::user();
        $refresh = $request->boolean('refresh', false);
        $tickets = JiraService::getTicketsForUser($user, $refresh);

        return response()->json([
            'tickets' => $tickets->values()->all(),
        ]);
    }

    /**
     * Search tickets by key or summary (typeahead). Uses cached + Jira "my issues", filtered by query.
     */
    public function search(Request $request): JsonResponse
    {
        $user = Auth::user();
        $query = trim((string) $request->input('q', ''));
        $tickets = JiraService::getTicketsForUser($user, false);

        if ($query !== '') {
            $lower = strtolower($query);
            $tickets = $tickets->filter(function ($t) use ($lower) {
                return str_contains(strtolower($t['key'] ?? ''), $lower)
                    || str_contains(strtolower($t['summary'] ?? ''), $lower);
            })->values();
        }

        return response()->json([
            'tickets' => $tickets->take(25)->values()->all(),
        ]);
    }
}
