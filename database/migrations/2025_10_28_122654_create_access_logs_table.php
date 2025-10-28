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
        Schema::create('access_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->onDelete('cascade');
            $table->string('membership_id')->nullable(); // For non-registered users
            $table->enum('access_type', ['punch_in', 'punch_out']);
            $table->enum('access_method', ['openpath', 'face_recognition']);
            $table->enum('status', ['granted', 'denied']);
            $table->string('reason')->nullable(); // Reason for denial
            $table->string('device_id')->nullable(); // Openpath or Dahua device ID
            $table->json('device_response')->nullable(); // Full response from device
            $table->string('location')->nullable(); // Gym location
            $table->boolean('subscription_valid')->default(false);
            $table->string('mindbody_check_result')->nullable();
            $table->decimal('payment_amount', 8, 2)->nullable(); // If payment required
            $table->string('payment_status')->nullable(); // pending, completed, failed
            $table->string('skipcash_transaction_id')->nullable();
            $table->timestamps();
            
            $table->index(['user_id', 'created_at']);
            $table->index(['membership_id', 'created_at']);
            $table->index(['access_type', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('access_logs');
    }
};
