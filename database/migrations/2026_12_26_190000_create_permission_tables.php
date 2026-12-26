<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $teams = config('permission.teams');
        $tableNames = config('permission.table_names');
        $columnNames = config('permission.column_names');
        $pivotRole = $columnNames['role_pivot_key'] ?? 'role_id';
        $pivotPermission = $columnNames['permission_pivot_key'] ?? 'permission_id';

        throw_if(empty($tableNames), 'Error: config/permission.php not loaded. Run [php artisan config:clear] and try again.');
        throw_if($teams && empty($columnNames['team_foreign_key'] ?? null), 'Error: team_foreign_key on config/permission.php not loaded. Run [php artisan config:clear] and try again.');

        /**
         * See `docs/prerequisites.md` for suggested lengths on 'name' and 'guard_name' if "1071 Specified key was too long" errors are encountered.
         */
        Schema::create($tableNames['permissions'], static function (Blueprint $table) {
            $table->id(); // permission id
            $table->string('name');
            $table->string('guard_name');
            $table->timestamps();

            $table->unique(['name', 'guard_name']);
        });

        /**
         * See `docs/prerequisites.md` for suggested lengths on 'name' and 'guard_name' if "1071 Specified key was too long" errors are encountered.
         */
        Schema::create($tableNames['roles'], static function (Blueprint $table) use ($teams, $columnNames) {
            $table->id(); // role id
            if ($teams || config('permission.testing')) { // permission.testing is a fix for sqlite testing
                $table->unsignedBigInteger($columnNames['team_foreign_key'])->nullable();
                $table->index($columnNames['team_foreign_key'], 'roles_team_foreign_key_index');
            }
            $table->string('name');
            $table->string('label')->nullable();
            $table->text('description')->nullable();
            $table->string('color', 7)->default('#0757b5');
            $table->boolean('post_color_enabled')->default(false);
            $table->string('post_color', 7)->nullable();
            $table->string('guard_name');
            $table->timestamps();
            if ($teams || config('permission.testing')) {
                $table->unique([$columnNames['team_foreign_key'], 'name', 'guard_name']);
            } else {
                $table->unique(['name', 'guard_name']);
            }
        });

        Schema::create($tableNames['model_has_permissions'], static function (Blueprint $table) use ($tableNames, $columnNames, $pivotPermission, $teams) {
            $table->unsignedBigInteger($pivotPermission);

            $table->string('model_type');
            $table->unsignedBigInteger($columnNames['model_morph_key']);
            $table->index([$columnNames['model_morph_key'], 'model_type'], 'model_has_permissions_model_id_model_type_index');

            $table->foreign($pivotPermission)
                ->references('id') // permission id
                ->on($tableNames['permissions'])
                ->cascadeOnDelete();
            if ($teams) {
                $table->unsignedBigInteger($columnNames['team_foreign_key']);
                $table->index($columnNames['team_foreign_key'], 'model_has_permissions_team_foreign_key_index');

                $table->primary([$columnNames['team_foreign_key'], $pivotPermission, $columnNames['model_morph_key'], 'model_type'],
                    'model_has_permissions_permission_model_type_primary');
            } else {
                $table->primary([$pivotPermission, $columnNames['model_morph_key'], 'model_type'],
                    'model_has_permissions_permission_model_type_primary');
            }
        });

        Schema::create($tableNames['model_has_roles'], static function (Blueprint $table) use ($tableNames, $columnNames, $pivotRole, $teams) {
            $table->unsignedBigInteger($pivotRole);

            $table->string('model_type');
            $table->unsignedBigInteger($columnNames['model_morph_key']);
            $table->index([$columnNames['model_morph_key'], 'model_type'], 'model_has_roles_model_id_model_type_index');

            $table->foreign($pivotRole)
                ->references('id') // role id
                ->on($tableNames['roles'])
                ->cascadeOnDelete();
            if ($teams) {
                $table->unsignedBigInteger($columnNames['team_foreign_key']);
                $table->index($columnNames['team_foreign_key'], 'model_has_roles_team_foreign_key_index');

                $table->primary([$columnNames['team_foreign_key'], $pivotRole, $columnNames['model_morph_key'], 'model_type'],
                    'model_has_roles_role_model_type_primary');
            } else {
                $table->primary([$pivotRole, $columnNames['model_morph_key'], 'model_type'],
                    'model_has_roles_role_model_type_primary');
            }
        });

        Schema::create($tableNames['role_has_permissions'], static function (Blueprint $table) use ($tableNames, $pivotRole, $pivotPermission) {
            $table->unsignedBigInteger($pivotPermission);
            $table->unsignedBigInteger($pivotRole);

            $table->foreign($pivotPermission)
                ->references('id') // permission id
                ->on($tableNames['permissions'])
                ->cascadeOnDelete();

            $table->foreign($pivotRole)
                ->references('id') // role id
                ->on($tableNames['roles'])
                ->cascadeOnDelete();

            $table->primary([$pivotPermission, $pivotRole], 'role_has_permissions_permission_id_role_id_primary');
        });

        $now = now();
        DB::table($tableNames['permissions'])->insert([
            ['name' => 'publish', 'guard_name' => 'web', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'answer', 'guard_name' => 'web', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'comment', 'guard_name' => 'web', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'solution', 'guard_name' => 'web', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'like', 'guard_name' => 'web', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'bookmark', 'guard_name' => 'web', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'report', 'guard_name' => 'web', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'moderate-content', 'guard_name' => 'web', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'administer', 'guard_name' => 'web', 'created_at' => $now, 'updated_at' => $now],
        ]);

        DB::table($tableNames['roles'])->insert([
            ['name' => 'user', 'label' => 'Usuario', 'description' => null, 'color' => '#59636e', 'post_color_enabled' => false, 'post_color' => null, 'guard_name' => 'web', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'moderator', 'label' => 'Moderador', 'description' => null, 'color' => '#0757b5', 'post_color_enabled' => true, 'post_color' => '#0757b5', 'guard_name' => 'web', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'administrator', 'label' => 'Administrador', 'description' => null, 'color' => '#0757b5', 'post_color_enabled' => true, 'post_color' => '#0757b5', 'guard_name' => 'web', 'created_at' => $now, 'updated_at' => $now],
        ]);

        $roleIds = DB::table($tableNames['roles'])->pluck('id', 'name');
        $permissionIds = DB::table($tableNames['permissions'])->pluck('id', 'name');
        DB::table($tableNames['role_has_permissions'])->insert([
            ['role_id' => $roleIds['user'], 'permission_id' => $permissionIds['publish']],
            ['role_id' => $roleIds['user'], 'permission_id' => $permissionIds['answer']],
            ['role_id' => $roleIds['user'], 'permission_id' => $permissionIds['comment']],
            ['role_id' => $roleIds['user'], 'permission_id' => $permissionIds['solution']],
            ['role_id' => $roleIds['user'], 'permission_id' => $permissionIds['like']],
            ['role_id' => $roleIds['user'], 'permission_id' => $permissionIds['bookmark']],
            ['role_id' => $roleIds['user'], 'permission_id' => $permissionIds['report']],
            ['role_id' => $roleIds['moderator'], 'permission_id' => $permissionIds['publish']],
            ['role_id' => $roleIds['moderator'], 'permission_id' => $permissionIds['answer']],
            ['role_id' => $roleIds['moderator'], 'permission_id' => $permissionIds['comment']],
            ['role_id' => $roleIds['moderator'], 'permission_id' => $permissionIds['solution']],
            ['role_id' => $roleIds['moderator'], 'permission_id' => $permissionIds['like']],
            ['role_id' => $roleIds['moderator'], 'permission_id' => $permissionIds['bookmark']],
            ['role_id' => $roleIds['moderator'], 'permission_id' => $permissionIds['report']],
            ['role_id' => $roleIds['moderator'], 'permission_id' => $permissionIds['moderate-content']],
            ['role_id' => $roleIds['administrator'], 'permission_id' => $permissionIds['publish']],
            ['role_id' => $roleIds['administrator'], 'permission_id' => $permissionIds['answer']],
            ['role_id' => $roleIds['administrator'], 'permission_id' => $permissionIds['comment']],
            ['role_id' => $roleIds['administrator'], 'permission_id' => $permissionIds['solution']],
            ['role_id' => $roleIds['administrator'], 'permission_id' => $permissionIds['like']],
            ['role_id' => $roleIds['administrator'], 'permission_id' => $permissionIds['bookmark']],
            ['role_id' => $roleIds['administrator'], 'permission_id' => $permissionIds['report']],
            ['role_id' => $roleIds['administrator'], 'permission_id' => $permissionIds['moderate-content']],
            ['role_id' => $roleIds['administrator'], 'permission_id' => $permissionIds['administer']],
        ]);

        DB::table('users')->orderBy('id')->eachById(function (object $user) use ($tableNames, $roleIds): void {
            DB::table($tableNames['model_has_roles'])->insert([
                'role_id' => $roleIds[$user->role] ?? $roleIds['user'],
                'model_type' => 'App\\Models\\User',
                'model_id' => $user->id,
            ]);
        });

        app('cache')
            ->store(config('permission.cache.store') != 'default' ? config('permission.cache.store') : null)
            ->forget(config('permission.cache.key'));
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $tableNames = config('permission.table_names');

        throw_if(empty($tableNames), 'Error: config/permission.php not found and defaults could not be merged. Please publish the package configuration before proceeding, or drop the tables manually.');

        Schema::dropIfExists($tableNames['role_has_permissions']);
        Schema::dropIfExists($tableNames['model_has_roles']);
        Schema::dropIfExists($tableNames['model_has_permissions']);
        Schema::dropIfExists($tableNames['roles']);
        Schema::dropIfExists($tableNames['permissions']);
    }
};
