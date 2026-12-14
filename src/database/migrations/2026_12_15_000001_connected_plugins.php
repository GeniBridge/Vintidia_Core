<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// connected plugins (docs/APPS.md): they run outside this system; here is only what we know about them, their records and the messages on the way
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('apps', function (Blueprint $t) {
            $t->id(); $t->string('handle', 40)->unique(); $t->string('name', 60); $t->string('description', 200)->default(''); $t->unsignedBigInteger('owner_id')->nullable()->index();
            $t->text('secret'); $t->string('secret_hash', 64)->unique(); $t->string('url', 255)->nullable(); $t->boolean('enabled')->default(true);
            $t->text('manifest')->nullable(); $t->text('wanted')->nullable(); $t->text('scopes')->nullable(); $t->string('last_error', 300)->default(''); $t->timestamp('seen_at')->nullable(); $t->timestamps();
        });
        Schema::create('app_messages', function (Blueprint $t) {
            $t->string('id', 26)->primary(); $t->unsignedBigInteger('app_id'); $t->string('kind', 10); $t->text('body'); $t->longText('reply')->nullable(); $t->string('status', 10)->default('waiting');
            $t->unsignedTinyInteger('tries')->default(0); $t->timestamp('next_at')->nullable(); $t->timestamps();
            $t->index(['app_id', 'status', 'next_at']);
        });
        Schema::create('app_records', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('app_id'); $t->string('list', 40); $t->text('data'); $t->timestamps(); $t->index(['app_id', 'list', 'id']);
        });
    }

    public function down(): void { foreach (['app_records', 'app_messages', 'apps'] as $t) Schema::dropIfExists($t); }
};
