<?php

namespace App\Mcp\Tools\Data;

use App\Mcp\Support\AdminResources;
use App\Mcp\Tools\AdminTool;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;
use RuntimeException;
use Throwable;

#[IsReadOnly]
#[Description('Runs one read-only SQL query (MySQL: SELECT / WITH / SHOW / DESCRIBE / EXPLAIN) against the pharmacy database, for reports the other tools can\'t do - joins, custom groupings, comparisons. It runs inside a read-only transaction, returns at most 500 rows, and password / token columns are masked. Use describe_admin_data or "SHOW TABLES" / "DESCRIBE <table>" to find tables and columns.')]
class RunSqlQuery extends AdminTool
{
    private const MAX_ROWS = 500;

    /** Session, password-reset, OTP and OAuth tables are off limits. */
    private const BLOCKED_TABLES = ['oauth_', 'sessions', 'password_reset', 'personal_access_tokens', 'otps', 'otp_codes', 'marketing_connections', 'cache', 'jobs', 'failed_jobs'];

    public function schema(JsonSchema $schema): array
    {
        return [
            'sql' => $schema->string()->description('A single read-only statement. Use ? placeholders with "bindings" for values.')->required(),
            'bindings' => $schema->array()->description('Values for ? placeholders, in order.'),
        ];
    }

    protected function perform(Request $request, User $admin): Response
    {
        $sql = trim((string) $request->get('sql'));
        $sql = rtrim($sql, "; \n\r\t");
        $this->guard($sql);

        $connection = DB::connection();
        $rows = [];
        $truncated = false;

        // Inside an already-open transaction (tests) a new one would commit
        // it, so the read-only transaction is only used from a clean state -
        // which is every real MCP request.
        $ownTransaction = $connection->transactionLevel() === 0;

        try {
            // Database-enforced read only: anything that writes fails.
            if ($ownTransaction) {
                $connection->unprepared('START TRANSACTION READ ONLY');
            }

            try {
                $connection->unprepared('SET SESSION max_statement_time = 20'); // MariaDB
            } catch (Throwable) {
                try {
                    $connection->unprepared('SET SESSION max_execution_time = 20000'); // MySQL
                } catch (Throwable) {
                }
            }

            foreach ($connection->cursor($sql, array_values((array) $request->get('bindings', []))) as $row) {
                if (count($rows) >= self::MAX_ROWS) {
                    $truncated = true;
                    break;
                }
                $rows[] = $this->mask((array) $row);
            }
        } finally {
            if ($ownTransaction) {
                try {
                    $connection->unprepared('ROLLBACK');
                } catch (Throwable) {
                }
            }
        }

        return $this->json([
            'rows' => $rows,
            'row_count' => count($rows),
            'truncated' => $truncated,
            'note' => $truncated ? 'Only the first '.self::MAX_ROWS.' rows - add GROUP BY / LIMIT / filters to narrow it.' : null,
        ]);
    }

    private function guard(string $sql): void
    {
        if ($sql === '') {
            throw new RuntimeException('Give a SQL query.');
        }

        $lower = strtolower(preg_replace('/\s+/', ' ', $sql));

        if (! preg_match('/^(select|with|show|describe|desc|explain)\b/', $lower)) {
            throw new RuntimeException('Only read-only queries (SELECT, WITH, SHOW, DESCRIBE, EXPLAIN) can run here. Use the other tools to change data.');
        }

        // One statement only (a ; inside a quoted string is fine).
        if (str_contains(preg_replace("/'(?:[^'\\\\]|\\\\.)*'|\"(?:[^\"\\\\]|\\\\.)*\"/", "''", $sql), ';')) {
            throw new RuntimeException('Run one statement at a time.');
        }

        foreach (['into outfile', 'into dumpfile', 'load_file', 'sleep(', 'benchmark(', 'for update', 'lock in share mode', 'get_lock('] as $bad) {
            if (str_contains($lower, $bad)) {
                throw new RuntimeException("\"{$bad}\" isn't allowed here.");
            }
        }

        foreach (self::BLOCKED_TABLES as $table) {
            if (preg_match('/\b'.preg_quote($table, '/').'/', $lower)) {
                throw new RuntimeException("The {$table}* tables hold sign-in secrets and can't be queried.");
            }
        }
    }

    private function mask(array $row): array
    {
        foreach ($row as $column => $value) {
            $c = strtolower((string) $column);
            if (in_array($c, AdminResources::HIDDEN, true) || Str::endsWith($c, ['_token', '_secret', 'password'])) {
                $row[$column] = '[hidden]';
            }
        }

        return $row;
    }
}
