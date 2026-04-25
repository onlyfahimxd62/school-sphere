<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Spatie's permission package supports a "teams" feature that scopes role
 * assignments to a team key. We use it for tenant scoping so that the same
 * role name (e.g. "teacher") can mean different things across tenants without
 * collision. This migration documents the team setup; the actual columns are
 * managed by the package when the `teams` config flag is true. We add an
 * index here for performance.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('roles', 'team_id')) {
            Schema::table('roles', function (Blueprint $table) {
                $table->index(['team_id', 'name'], 'roles_team_name_idx');
            });
        }

        if (Schema::hasColumn('model_has_roles', 'team_id')) {
            Schema::table('model_has_roles', function (Blueprint $table) {
                $table->index('team_id', 'mhr_team_idx');
            });
        }

        if (Schema::hasColumn('model_has_permissions', 'team_id')) {
            Schema::table('model_has_permissions', function (Blueprint $table) {
                $table->index('team_id', 'mhp_team_idx');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('roles', 'team_id')) {
            Schema::table('roles', fn (Blueprint $t) => $t->dropIndex('roles_team_name_idx'));
        }
        if (Schema::hasColumn('model_has_roles', 'team_id')) {
            Schema::table('model_has_roles', fn (Blueprint $t) => $t->dropIndex('mhr_team_idx'));
        }
        if (Schema::hasColumn('model_has_permissions', 'team_id')) {
            Schema::table('model_has_permissions', fn (Blueprint $t) => $t->dropIndex('mhp_team_idx'));
        }
    }
};
