<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Every tool call Claude makes through the connector - who it acted for,
 * what it asked, whether it worked. Shown under Admin > Claude connector.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mcp_audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('client_id', 64)->nullable()->index(); // OAuth client (the Claude connection)
            $table->string('tool', 80)->index();
            $table->boolean('writes')->default(false);           // the tool can change data
            $table->json('arguments')->nullable();
            $table->string('status', 10);                         // ok | error | denied
            $table->text('summary')->nullable();                  // short result or the error
            $table->unsignedInteger('duration_ms')->default(0);
            $table->string('ip', 45)->nullable();
            $table->timestamp('created_at')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mcp_audit_logs');
    }
};
