<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rates_items', function (Blueprint $t) { $t->id(); $t->string('code', 3)->unique(); $t->decimal('rate', 20, 6); $t->timestamps(); });
    }

    public function down(): void { Schema::dropIfExists('rates_items'); }
};
