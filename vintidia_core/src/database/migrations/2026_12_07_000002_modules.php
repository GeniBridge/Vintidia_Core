<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// installed plugins: name from module.json, installed version, on/off
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('modules', function (Blueprint $t) { $t->string('name', 40)->primary(); $t->string('version', 20); $t->boolean('enabled')->default(true); $t->timestamps(); });
    }

    public function down(): void { Schema::dropIfExists('modules'); }
};
