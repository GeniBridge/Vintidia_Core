<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('projects', function (Blueprint $t) {
            $t->id(); $t->string('slug', 60)->unique(); $t->string('name', 80); $t->string('division', 60)->default(''); $t->string('status', 20)->default('planned'); $t->string('url')->default(''); $t->text('description')->nullable(); $t->unsignedInteger('sort')->default(0); $t->timestamps();
        });
    }

    public function down(): void { Schema::dropIfExists('projects'); }
};
