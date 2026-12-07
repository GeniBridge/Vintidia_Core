<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $t) { $t->string('key')->primary(); $t->json('value')->nullable(); $t->timestamps(); });
        Schema::table('users', function (Blueprint $t) { $t->boolean('is_active')->default(true); $t->boolean('must_change_password')->default(false); $t->timestamp('last_login_at')->nullable(); });
        Schema::create('roles', function (Blueprint $t) { $t->id(); $t->string('name', 60)->unique(); $t->string('description')->default(''); $t->boolean('is_super')->default(false); $t->json('permissions'); $t->timestamps(); });
        Schema::create('role_user', function (Blueprint $t) { $t->foreignId('role_id')->constrained()->cascadeOnDelete(); $t->foreignId('user_id')->constrained()->cascadeOnDelete(); $t->primary(['role_id', 'user_id']); });
        Schema::create('projects', function (Blueprint $t) {
            $t->id(); $t->string('slug', 60)->unique(); $t->string('name', 80); $t->string('division', 60)->default(''); $t->string('status', 20)->default('planned'); $t->string('url')->default(''); $t->text('description')->nullable(); $t->unsignedInteger('sort')->default(0); $t->timestamps();
        });
        Schema::create('admin_logs', function (Blueprint $t) { $t->id(); $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete(); $t->string('user_name', 80)->default(''); $t->string('action', 40); $t->string('target')->default(''); $t->string('details', 500)->default(''); $t->string('ip', 45)->default(''); $t->timestamp('created_at')->index(); });

        $now = now();
        foreach ([
            ['Super admin', 'Everything, including users and roles', true, []],
            ['Manager', 'Projects; can see users and the activity log', false, ['projects.view', 'projects.edit', 'projects.create', 'projects.delete', 'users.view', 'activity.view']],
            ['Viewer', 'Can look, cannot change', false, ['projects.view', 'users.view', 'activity.view']],
        ] as [$n, $d, $super, $p]) DB::table('roles')->insert(['name' => $n, 'description' => $d, 'is_super' => $super, 'permissions' => json_encode($p), 'created_at' => $now, 'updated_at' => $now]);
        $super = DB::table('roles')->where('is_super', true)->value('id');
        foreach (DB::table('users')->pluck('id') as $id) DB::table('role_user')->insert(['role_id' => $super, 'user_id' => $id]);
    }

    public function down(): void
    {
        foreach (['admin_logs', 'projects', 'role_user', 'roles', 'settings'] as $x) Schema::dropIfExists($x);
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['is_active', 'must_change_password', 'last_login_at']));
    }
};
