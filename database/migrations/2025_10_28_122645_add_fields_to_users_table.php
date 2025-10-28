<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone')->nullable()->after('email');
            $table->string('membership_id')->nullable()->after('phone');
            $table->string('mindbody_id')->nullable()->after('membership_id');
            $table->string('openpath_user_id')->nullable()->after('mindbody_id');
            $table->string('face_recognition_id')->nullable()->after('openpath_user_id');
            $table->enum('status', ['active', 'inactive', 'suspended'])->default('active')->after('face_recognition_id');
            $table->boolean('is_admin')->default(false)->after('status');
            $table->json('access_permissions')->nullable()->after('is_admin');
            $table->timestamp('last_access_at')->nullable()->after('access_permissions');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'phone',
                'membership_id',
                'mindbody_id',
                'openpath_user_id',
                'face_recognition_id',
                'status',
                'is_admin',
                'access_permissions',
                'last_access_at'
            ]);
        });
    }
};
