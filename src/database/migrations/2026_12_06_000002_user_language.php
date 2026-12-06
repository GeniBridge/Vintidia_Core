<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Each user's own interface language (en, ar, it).
return new class extends Migration
{
    public function up(): void { Schema::table('users', fn (Blueprint $t) => $t->string('locale', 5)->default('en')); }

    public function down(): void { Schema::table('users', fn (Blueprint $t) => $t->dropColumn('locale')); }
};
