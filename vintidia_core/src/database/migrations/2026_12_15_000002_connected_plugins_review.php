<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// review of a connected plugin: draft → sent → approved, or returned with a note (docs/APPS.md)
return new class extends Migration
{
    public function up(): void { Schema::table('apps', function (Blueprint $t) { $t->string('review', 10)->default('draft'); $t->text('review_note')->nullable(); $t->timestamp('review_at')->nullable(); }); }

    public function down(): void { Schema::table('apps', fn (Blueprint $t) => $t->dropColumn(['review', 'review_note', 'review_at'])); }
};
