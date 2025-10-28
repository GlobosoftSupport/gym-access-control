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
        Schema::create('subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('mindbody_subscription_id')->nullable();
            $table->string('membership_type');
            $table->enum('status', ['active', 'inactive', 'expired', 'suspended', 'cancelled']);
            $table->decimal('monthly_fee', 8, 2);
            $table->date('start_date');
            $table->date('end_date')->nullable();
            $table->date('next_billing_date')->nullable();
            $table->integer('billing_day')->default(1); // Day of month for billing
            $table->json('mindbody_data')->nullable(); // Store raw MindBody response
            $table->boolean('auto_renew')->default(true);
            $table->string('payment_method')->nullable(); // skipcash, credit_card, etc.
            $table->timestamp('last_synced_at')->nullable(); // Last sync with MindBody
            $table->timestamps();
            
            $table->index(['user_id', 'status']);
            $table->index(['mindbody_subscription_id']);
            $table->index(['status', 'next_billing_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('subscriptions');
    }
};
