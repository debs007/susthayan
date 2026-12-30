<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The Claude connector is for active Super Admins only, and only while
 * it's switched on (CLAUDE_MCP_ENABLED in .env).
 *
 *  - On the /mcp endpoint it runs on every request, so demoting or
 *    disabling an admin cuts Claude off at once, even mid-token.
 *  - On Passport's sign-in page and its Approve button (it's appended to
 *    the web middleware group, and does nothing on any other page) it
 *    stops anyone else from approving a connection in the first place.
 */
class EnsureClaudeConnectorAccess
{
    private const OAUTH_ROUTES = ['passport.authorizations.authorize', 'passport.authorizations.approve'];

    public function handle(Request $request, Closure $next): Response
    {
        $isOAuthPage = $request->routeIs(...self::OAUTH_ROUTES);
        $isMcp = $request->routeIs('mcp.admin');

        if (! $isOAuthPage && ! $isMcp) {
            return $next($request);
        }

        if (! config('mcp.enabled')) {
            return $isOAuthPage
                ? response()->view('mcp.unavailable', ['reason' => 'disabled'], 503)
                : $this->jsonError('The Claude connector is switched off for this pharmacy system (CLAUDE_MCP_ENABLED).', 503);
        }

        $user = $isOAuthPage ? $request->user('web') : $request->user();

        // Not signed in yet - Passport sends them to the portal login.
        if (! $user && $isOAuthPage) {
            return $next($request);
        }

        if (! $user || ! $user->is_active || ! $user->hasRole('Super Admin')) {
            return $isOAuthPage
                ? response()->view('mcp.unavailable', ['reason' => 'role', 'user' => $user], 403)
                : $this->jsonError('Only an active Super Admin can use the Claude connector.', 403);
        }

        return $next($request);
    }

    private function jsonError(string $message, int $status): Response
    {
        return response()->json(['jsonrpc' => '2.0', 'id' => null, 'error' => ['code' => -32000, 'message' => $message]], $status);
    }
}
