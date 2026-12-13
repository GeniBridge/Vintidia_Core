<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// First and last name, phone and WhatsApp (international format, with their country), postal address.
// "name" stays: it is first + last name, used by lists, the activity log and search.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->string('first_name', 60)->default('');
            $t->string('last_name', 60)->default('');
            $t->string('phone_country', 2)->nullable();
            $t->string('phone', 20)->nullable();
            $t->string('whatsapp_country', 2)->nullable();
            $t->string('whatsapp', 20)->nullable();
            $t->string('country', 2)->nullable();
            $t->string('region', 80)->nullable();
            $t->string('city', 80)->nullable();
            $t->string('postal_code', 16)->nullable();
            $t->string('address_line1', 120)->nullable();
            $t->string('address_line2', 120)->nullable();
        });
        // existing people: first word = first name, the rest = last name
        foreach (DB::table('users')->select('id', 'name')->get() as $u) {
            $parts = preg_split('/\s+/u', trim((string) $u->name), 2);
            DB::table('users')->where('id', $u->id)->update(['first_name' => mb_substr($parts[0] ?? '', 0, 60), 'last_name' => mb_substr($parts[1] ?? '', 0, 60)]);
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->dropColumn(['first_name', 'last_name', 'phone_country', 'phone', 'whatsapp_country', 'whatsapp', 'country', 'region', 'city', 'postal_code', 'address_line1', 'address_line2']);
        });
    }
};
