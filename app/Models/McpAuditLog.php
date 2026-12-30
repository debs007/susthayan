<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One tool call by Claude through the MCP connector. */
class McpAuditLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'client_id', 'tool', 'writes', 'arguments', 'status', 'summary', 'duration_ms', 'ip'];

    protected $casts = [
        'arguments' => 'array',
        'writes' => 'boolean',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
