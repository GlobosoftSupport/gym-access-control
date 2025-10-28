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
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->foreignId('subscription_id')->nullable()->constrained()->onDelete('set null');
            $table->string('skipcash_transaction_id')->unique();
            $table->string('mindbody_payment_id')->nullable();
            $table->decimal('amount', 8, 2);
            $table->string('currency', 3)->default('USD');
            $table->enum('type', ['subscription', 'day_pass', 'late_fee', 'registration']);
            $table->enum('status', ['pending', 'processing', 'completed', 'failed', 'cancelled', 'refunded']);
            $table->string('payment_method'); // skipcash, credit_card, etc.
            $table->json('skipcash_response')->nullable(); // Store SkipCash API response
            $table->json('mindbody_response')->nullable(); // Store MindBody payment response
            $table->string('failure_reason')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('refunded_at')->nullable();
            $table->decimal('refund_amount', 8, 2)->nullable();
            $table->string('description')->nullable();
            $table->timestamps();
            
            $table->index(['user_id', 'status']);
            $table->index(['skipcash_transaction_id']);
            $table->index(['subscription_id']);
            $table->index(['status', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
