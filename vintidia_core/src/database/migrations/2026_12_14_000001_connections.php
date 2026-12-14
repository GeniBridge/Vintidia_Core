<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// connection SDK (docs/SDK.md): settings of each plugin connection, call log, events already handled, API keys
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('connections', function (Blueprint $t) {
            $t->id(); $t->string('plugin', 40); $t->string('key', 40); $t->boolean('enabled')->default(false); $t->string('mode', 10)->default('live');
            $t->text('secrets')->nullable(); $t->text('webhook_secret')->nullable(); $t->timestamp('last_ok_at')->nullable(); $t->string('last_error', 190)->default(''); $t->timestamps();
            $t->unique(['plugin', 'key']);
        });
        Schema::create('connection_calls', function (Blueprint $t) {
            $t->id(); $t->string('plugin', 40); $t->string('key', 40); $t->string('direction', 3); $t->string('method', 10); $t->string('path', 190); $t->unsignedSmallInteger('status')->nullable();
            $t->unsignedInteger('ms')->default(0); $t->string('error', 190)->default(''); $t->timestamp('created_at')->nullable()->index();
            $t->index(['plugin', 'key', 'id']);
        });
        Schema::create('connection_events', function (Blueprint $t) {
            $t->id(); $t->string('plugin', 40); $t->string('key', 40); $t->string('event_id', 64); $t->string('status', 10); $t->timestamps();
            $t->unique(['plugin', 'key', 'event_id']);
        });
        Schema::create('api_keys', function (Blueprint $t) {
            $t->id(); $t->string('name', 80); $t->string('start', 10); $t->string('hash', 64)->unique(); $t->text('scopes'); $t->unsignedBigInteger('created_by')->nullable();
            $t->timestamp('expires_at')->nullable(); $t->timestamp('last_used_at')->nullable(); $t->timestamp('revoked_at')->nullable(); $t->timestamps();
        });
    }

    public function down(): void { foreach (['api_keys', 'connection_events', 'connection_calls', 'connections'] as $t) Schema::dropIfExists($t); }
};
