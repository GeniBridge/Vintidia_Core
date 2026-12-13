<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $t) {
            $t->id();
            $t->string('customer', 80);
            $t->date('day');
            $t->string('note', 300)->default('');
            $t->timestamps();
        });
    }

    public function down(): void { Schema::dropIfExists('bookings'); }
};
