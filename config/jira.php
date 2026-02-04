<?php

return [

    'base_url' => env('JIRA_BASE_URL', ''),

    'email' => env('JIRA_EMAIL', ''),

    'api_token' => env('JIRA_API_TOKEN', ''),

    /*
    | REST API version. Use 3 for Jira Cloud, 2 for Jira Server / Data Center.
    | If you get 404 "dead link", try JIRA_API_VERSION=2 and ensure JIRA_BASE_URL
    | includes the full path (e.g. https://jira.company.com or https://jira.company.com/jira).
    */
    'api_version' => env('JIRA_API_VERSION', '3'),

    /*
    | Cache TTL in seconds for ticket list. Refresh when user explicitly refreshes or after this TTL.
    */
    'cache_ttl_seconds' => env('JIRA_CACHE_TTL', 300),

];
