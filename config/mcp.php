<?php

/*
| Claude connector (laravel/mcp). See Admin > Claude connector for setup,
| and routes/ai.php for the endpoint.
*/

return [

    // Turn the connector on. Off by default - nothing is reachable at
    // /mcp until CLAUDE_MCP_ENABLED=true is set in .env.
    'enabled' => (bool) env('CLAUDE_MCP_ENABLED', false),

    // Where Claude may be sent back to after signing in. claude.ai /
    // claude.com for Claude on the web, desktop and mobile; localhost is
    // Claude Code. Comma-separated in CLAUDE_MCP_REDIRECT_DOMAINS.
    'redirect_domains' => array_values(array_filter(array_map('trim', explode(',', (string) env(
        'CLAUDE_MCP_REDIRECT_DOMAINS',
        'https://claude.ai,https://claude.com,http://localhost,http://127.0.0.1'
    ))))),

    'custom_schemes' => [],

    'authorization_server' => null,

    // How long Claude stays signed in. It refreshes the access token on
    // its own; after the refresh token expires, sign in again.
    'access_token_hours' => (int) env('CLAUDE_MCP_ACCESS_TOKEN_HOURS', 8),
    'refresh_token_days' => (int) env('CLAUDE_MCP_REFRESH_TOKEN_DAYS', 30),

    // Requests per minute per signed-in admin.
    'rate_limit' => (int) env('CLAUDE_MCP_RATE_LIMIT', 120),

    'tool_search' => [
        'max_tool_calls' => 10,
        'max_output_bytes' => 65_536,
    ],

    'clients' => [],

];
