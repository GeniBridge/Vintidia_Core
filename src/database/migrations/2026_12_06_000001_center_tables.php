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
        // taxes / payments / company: own values, used only when the matching *_inherit is off
        $market = function (Blueprint $t) { foreach (['taxes', 'payments', 'company'] as $c) { $t->json($c); $t->boolean("{$c}_inherit")->default(true); } };
        Schema::create('countries', function (Blueprint $t) use ($market) {
            $t->id(); $t->string('code', 2)->unique(); $t->json('name'); $t->boolean('is_default')->default(false); $t->boolean('is_active')->default(true);
            $t->string('currency', 3)->nullable(); $t->string('timezone', 60)->nullable(); $t->json('languages'); $t->text('notes')->nullable(); $market($t); $t->unsignedInteger('sort')->default(0); $t->timestamps();
        });
        Schema::create('projects', function (Blueprint $t) {
            $t->id(); $t->string('slug', 60)->unique(); $t->string('name', 80); $t->string('division', 60)->default(''); $t->string('status', 20)->default('planned'); $t->string('url')->default(''); $t->text('description')->nullable(); $t->unsignedInteger('sort')->default(0); $t->timestamps();
        });
        Schema::create('project_countries', function (Blueprint $t) use ($market) {
            $t->id(); $t->foreignId('project_id')->constrained()->cascadeOnDelete(); $t->foreignId('country_id')->constrained()->cascadeOnDelete(); $t->boolean('is_active')->default(true); $market($t); $t->timestamps();
            $t->unique(['project_id', 'country_id']);
        });
        Schema::create('admin_logs', function (Blueprint $t) { $t->id(); $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete(); $t->string('user_name', 80)->default(''); $t->string('action', 40); $t->string('target')->default(''); $t->string('details', 500)->default(''); $t->string('ip', 45)->default(''); $t->timestamp('created_at')->index(); });

        $now = now();
        $views = ['projects.view', 'countries.view', 'users.view', 'activity.view'];
        foreach ([
            ['Super admin', 'Everything, including users and roles', true, []],
            ['Manager', 'Projects and countries; can see users and the activity log', false, ['projects.view', 'projects.edit', 'projects.create', 'projects.markets', 'countries.view', 'countries.edit', 'countries.create', 'users.view', 'activity.view']],
            ['Finance', 'Tax, payment methods and company details by country', false, ['countries.view', 'countries.tax', 'countries.payments', 'countries.company', 'projects.view', 'projects.markets']],
            ['Viewer', 'Can look, cannot change', false, $views],
        ] as [$n, $d, $super, $p]) DB::table('roles')->insert(['name' => $n, 'description' => $d, 'is_super' => $super, 'permissions' => json_encode($p), 'created_at' => $now, 'updated_at' => $now]);
        $super = DB::table('roles')->where('is_super', true)->value('id');
        foreach (DB::table('users')->pluck('id') as $id) DB::table('role_user')->insert(['role_id' => $super, 'user_id' => $id]);
        // the default profile: every country falls back to it; nothing is filled in until the company enters its details
        DB::table('countries')->insert(['code' => '00', 'is_default' => true, 'is_active' => true, 'name' => json_encode(['en' => 'Default', 'ar' => 'الافتراضي', 'it' => 'Predefinito'], JSON_UNESCAPED_UNICODE), 'languages' => json_encode(['en']),
            'taxes' => '[]', 'payments' => '[]', 'company' => json_encode(\App\Support\Markets::COMPANY), 'taxes_inherit' => false, 'payments_inherit' => false, 'company_inherit' => false, 'sort' => 0, 'created_at' => $now, 'updated_at' => $now]);
    }

    public function down(): void
    {
        foreach (['admin_logs', 'project_countries', 'projects', 'countries', 'role_user', 'roles', 'settings'] as $x) Schema::dropIfExists($x);
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['is_active', 'must_change_password', 'last_login_at']));
    }
};
