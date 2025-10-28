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
            $table->string('member_id')->nullable()->after('membership_id'); // Alternative to membership_id
            $table->string('access_card_id')->nullable()->after('openpath_user_id');
            $table->enum('membership_type', ['basic', 'premium', 'vip'])->default('basic')->after('face_recognition_id');
            $table->string('photo_path')->nullable()->after('membership_type');
            $table->string('emergency_contact')->nullable()->after('photo_path');
            $table->text('medical_conditions')->nullable()->after('emergency_contact');
            $table->text('face_template')->nullable()->after('medical_conditions');
            $table->boolean('is_active')->default(true)->after('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'member_id',
                'access_card_id', 
                'membership_type',
                'photo_path',
                'emergency_contact',
                'medical_conditions',
                'face_template',
                'is_active'
            ]);
        });
    }
};