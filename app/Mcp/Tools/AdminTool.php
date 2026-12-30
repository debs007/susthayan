<?php

namespace App\Mcp\Tools;

use App\Exceptions\InsufficientStockException;
use App\Models\McpAuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Tool;
use RuntimeException;
use Throwable;

/**
 * Base for every Claude tool on the admin connector:
 *  - re-checks the caller is an active Super Admin on every call,
 *  - turns validation / business-rule errors into messages Claude can act on,
 *  - writes one row to mcp_audit_logs per call (Admin > Claude connector).
 *
 * Tools implement perform(), receiving the real User the token belongs to.
 */
abstract class AdminTool extends Tool
{
    /** Whether the tool can change data - shown in the audit log. */
    protected bool $writes = false;

    private const REDACT = ['password', 'secret', 'token', 'otp'];

    public function handle(Request $request): Response|ResponseFactory
    {
        $started = hrtime(true);
        $status = 'ok';
        $summary = null;
        $caller = $request->user();
        $admin = null;

        try {
            $admin = $caller instanceof User ? $caller : ($caller ? User::find($caller->getAuthIdentifier()) : null);

            if (! $admin || ! $admin->is_active || ! $admin->hasRole('Super Admin')) {
                $status = 'denied';
                $summary = 'Not an active Super Admin.';

                return Response::error('Only an active Super Admin can use this connector.');
            }

            $response = $this->perform($request, $admin);
            $summary = $this->summarize($response);

            if ($this->isError($response)) {
                $status = 'error';
            }

            return $response;
        } catch (ValidationException $e) {
            $status = 'error';
            $summary = collect($e->errors())->flatten()->join(' ');

            return Response::error('Invalid input: '.$summary);
        } catch (ModelNotFoundException $e) {
            $status = 'error';
            $summary = 'No '.Str::of(class_basename($e->getModel()))->snake(' ').' with id '.implode(', ', $e->getIds()).'.';

            return Response::error($summary);
        } catch (InsufficientStockException|RuntimeException $e) {
            $status = 'error';
            $summary = $e->getMessage();

            return Response::error($summary);
        } catch (QueryException $e) {
            $status = 'error';
            $summary = 'Database refused the change: '.Str::limit($e->errorInfo[2] ?? $e->getMessage(), 300);

            return Response::error($summary);
        } catch (Throwable $e) {
            report($e);
            $status = 'error';
            $summary = 'Unexpected error ('.class_basename($e).'): '.Str::limit($e->getMessage(), 300);

            return Response::error($summary);
        } finally {
            $this->audit($request, $admin, $status, $summary, (int) ((hrtime(true) - $started) / 1_000_000));
        }
    }

    abstract protected function perform(Request $request, User $admin): Response|ResponseFactory;

    /** snake_case names (list_records, change_order_status) - the descriptions refer to tools by these. */
    public function name(): string
    {
        return Str::snake(class_basename($this));
    }

    /** JSON for Claude to read. */
    protected function json(mixed $data): Response
    {
        return Response::json($data);
    }

    private function audit(Request $request, ?User $admin, string $status, ?string $summary, int $ms): void
    {
        try {
            $caller = $request->user();
            $token = $caller && method_exists($caller, 'currentAccessToken') ? $caller->currentAccessToken() : null;
            $clientId = $token ? ($token->oauth_client_id ?? $token->client_id ?? null) : null;

            McpAuditLog::create([
                'user_id' => $admin?->id,
                'client_id' => $clientId ? (string) $clientId : null,
                'tool' => $this->name(),
                'writes' => $this->writes,
                'arguments' => $this->redact($request->all()),
                'status' => $status,
                'summary' => $summary !== null ? Str::limit($summary, 1000) : null,
                'duration_ms' => $ms,
                'ip' => request()?->ip(),
            ]);
        } catch (Throwable $e) {
            report($e); // never fail the tool call because logging failed
        }
    }

    private function redact(array $arguments): array
    {
        $flat = Arr::dot($arguments);

        foreach ($flat as $key => $value) {
            if (Str::contains(strtolower((string) $key), self::REDACT)) {
                $flat[$key] = '[hidden]';
            } elseif (is_string($value) && mb_strlen($value) > 500) {
                $flat[$key] = mb_substr($value, 0, 500).'...';
            }
        }

        return Arr::undot($flat);
    }

    private function isError(Response|ResponseFactory $response): bool
    {
        return $response instanceof ResponseFactory
            ? $response->responses()->contains(fn (Response $r) => $r->isError())
            : $response->isError();
    }

    private function summarize(Response|ResponseFactory $response): ?string
    {
        $first = $response instanceof ResponseFactory ? $response->responses()->first() : $response;
        $content = $first?->content();

        if ($content && method_exists($content, 'toArray')) {
            $text = $content->toArray()['text'] ?? null;

            return is_string($text) ? Str::limit($text, 300) : null;
        }

        return null;
    }
}
