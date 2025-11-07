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
        Schema::table('payments', function (Blueprint $table) {
            $table->string('mindbody_sale_id')->nullable()->after('subscription_id');
            $table->string('mindbody_receipt_id')->nullable()->after('mindbody_sale_id');
            $table->boolean('mindbody_synced')->default(false)->after('mindbody_receipt_id');
            $table->timestamp('mindbody_synced_at')->nullable()->after('mindbody_synced');
            $table->text('mindbody_error')->nullable()->after('mindbody_synced_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropColumn([
                'mindbody_sale_id',
                'mindbody_receipt_id',
                'mindbody_synced',
                'mindbody_synced_at',
                'mindbody_error'
            ]);
        });
    }
};
