<?php

use App\Http\Middleware\EnsureClaudeConnectorAccess;
use App\Mcp\Servers\SusthayanAdminServer;
use Illuminate\Support\Facades\Route;
use Laravel\Mcp\Facades\Mcp;

/*
|--------------------------------------------------------------------------
| Claude connector (MCP)
|--------------------------------------------------------------------------
|
| Loaded by laravel/mcp once it's installed (composer require laravel/mcp
| laravel/passport). Add it in Claude as a custom connector with the URL
| https://<your-domain>/mcp and sign in with a Super Admin account -
| Admin > Claude connector has the steps.
|
| Sign-in is OAuth 2.1 through Laravel Passport: Claude registers itself
| (dynamic client registration), the admin logs in to the portal and
| approves, Claude gets a token. Every tool call is checked again for an
| active Super Admin and written to the Claude audit log.
|
*/

Route::middleware('throttle:mcp-oauth')->group(function () {
    Mcp::oauthRoutes();
});

Mcp::web('/mcp', SusthayanAdminServer::class)
    ->middleware(['auth:api', EnsureClaudeConnectorAccess::class, 'throttle:mcp'])
    ->name('mcp.admin');
