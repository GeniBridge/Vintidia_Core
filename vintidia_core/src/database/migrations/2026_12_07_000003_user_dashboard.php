<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Each user's own dashboard layout: order of the cards in each column, and the cards they hid.
return new class extends Migration
{
    public function up(): void { Schema::table('users', fn (Blueprint $t) => $t->json('dashboard')->nullable()); }

    public function down(): void { Schema::table('users', fn (Blueprint $t) => $t->dropColumn('dashboard')); }
};
