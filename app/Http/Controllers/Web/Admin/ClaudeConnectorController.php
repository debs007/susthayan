<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Models\McpAuditLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

/**
 * Admin > Claude connector: is it set up, which Claude connections are
 * signed in (and disconnecting them), and everything Claude has done.
 */
class ClaudeConnectorController extends Controller
{
    public function index(Request $request): View
    {
        $installed = class_exists(\Laravel\Mcp\Server::class) && class_exists(\Laravel\Passport\Passport::class);
        $tables = Schema::hasTable('oauth_clients') && Schema::hasTable('mcp_audit_logs');
        $keys = $installed && $this->hasKeys();

        $checks = [
            ['ok' => $installed, 'label' => 'Packages installed', 'fix' => 'composer require laravel/mcp:^1.4 laravel/passport:^13.15'],
            ['ok' => $tables, 'label' => 'Database tables', 'fix' => 'php artisan migrate'],
            ['ok' => $keys, 'label' => 'Sign-in keys', 'fix' => 'php artisan passport:keys'],
            ['ok' => (bool) config('mcp.enabled'), 'label' => 'Switched on', 'fix' => 'CLAUDE_MCP_ENABLED=true in .env, then php artisan config:clear'],
            ['ok' => str_starts_with((string) config('app.url'), 'https://'), 'label' => 'Served over HTTPS', 'fix' => 'APP_URL=https://your-domain in .env (Claude only connects over HTTPS)'],
        ];

        $connections = collect();
        $audit = null;

        if ($tables) {
            $connections = DB::table('oauth_clients as c')
                ->leftJoin('oauth_access_tokens as t', 't.client_id', '=', 'c.id')
                ->leftJoin('users as u', 'u.id', '=', 't.user_id')
                ->where('c.revoked', false)
                ->groupBy('c.id', 'c.name', 'c.redirect_uris', 'c.created_at')
                ->select([
                    'c.id', 'c.name', 'c.redirect_uris', 'c.created_at',
                    DB::raw('SUM(CASE WHEN t.revoked = 0 AND t.expires_at > NOW() THEN 1 ELSE 0 END) as active_tokens'),
                    DB::raw('MAX(t.created_at) as last_sign_in'),
                    DB::raw('GROUP_CONCAT(DISTINCT u.name) as signed_in_as'),
                ])
                ->orderByDesc('last_sign_in')
                ->get()
                ->map(function ($c) {
                    $c->redirect_uris = json_decode((string) $c->redirect_uris, true) ?: [];
                    $c->last_used = McpAuditLog::where('client_id', $c->id)->max('created_at');
                    $c->calls = McpAuditLog::where('client_id', $c->id)->count();

                    return $c;
                });

            $audit = McpAuditLog::with('user:id,name')
                ->when($request->filled('tool'), fn ($q) => $q->where('tool', $request->string('tool')))
                ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
                ->when($request->boolean('writes'), fn ($q) => $q->where('writes', true))
                ->latest('id')
                ->paginate(40)
                ->withQueryString();
        }

        return view('admin.claude.index', [
            'checks' => $checks,
            'ready' => collect($checks)->every('ok'),
            'mcpUrl' => url('/mcp'),
            'connections' => $connections,
            'audit' => $audit,
            'tools' => $tables ? McpAuditLog::distinct()->orderBy('tool')->pluck('tool') : collect(),
            'stats' => $tables ? [
                'today' => McpAuditLog::where('created_at', '>=', today())->count(),
                'writes_today' => McpAuditLog::where('created_at', '>=', today())->where('writes', true)->where('status', 'ok')->count(),
                'errors_today' => McpAuditLog::where('created_at', '>=', today())->where('status', '!=', 'ok')->count(),
            ] : null,
        ]);
    }

    /** Disconnect one Claude connection: its tokens stop working at once. */
    public function revoke(string $client): RedirectResponse
    {
        abort_unless(Schema::hasTable('oauth_clients'), 404);

        DB::transaction(function () use ($client) {
            $tokenIds = DB::table('oauth_access_tokens')->where('client_id', $client)->pluck('id');
            DB::table('oauth_refresh_tokens')->whereIn('access_token_id', $tokenIds)->update(['revoked' => true]);
            DB::table('oauth_access_tokens')->where('client_id', $client)->update(['revoked' => true]);
            DB::table('oauth_clients')->where('id', $client)->update(['revoked' => true, 'updated_at' => now()]);
        });

        activity('claude')->causedBy(auth('web')->user())->withProperties(['client_id' => $client])->log('Claude connection disconnected');

        return back()->with('success', 'Disconnected. Claude will have to be connected and approved again to get back in.');
    }

    /** Disconnect every Claude connection. */
    public function revokeAll(): RedirectResponse
    {
        abort_unless(Schema::hasTable('oauth_clients'), 404);

        DB::transaction(function () {
            DB::table('oauth_refresh_tokens')->update(['revoked' => true]);
            DB::table('oauth_access_tokens')->update(['revoked' => true]);
            DB::table('oauth_clients')->update(['revoked' => true, 'updated_at' => now()]);
        });

        activity('claude')->causedBy(auth('web')->user())->log('All Claude connections disconnected');

        return back()->with('success', 'Every Claude connection was disconnected.');
    }

    private function hasKeys(): bool
    {
        if (config('passport.private_key') && config('passport.public_key')) {
            return true;
        }

        $path = \Laravel\Passport\Passport::keyPath('oauth-private.key');

        return is_file($path) && is_file(\Laravel\Passport\Passport::keyPath('oauth-public.key'));
    }
}
