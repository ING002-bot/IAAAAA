<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddDescriptorAndRoleToUsersTable extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'reference_descriptor')) {
                $table->json('reference_descriptor')->nullable()->after('reference_image');
            }

            if (!Schema::hasColumn('users', 'role')) {
                $table->enum('role', ['admin', 'empleado'])->default('empleado')->after('email_verified_at');
            }
        });
    }
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['reference_descriptor', 'role']);
        });
    }
}
