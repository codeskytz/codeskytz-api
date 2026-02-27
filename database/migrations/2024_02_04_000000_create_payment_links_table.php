<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_links', function (Blueprint $table) {
            $table->id();
            $table->string('token')->unique();
            $table->decimal('amount', 12, 2);
            $table->string('currency')->default('TZS');
            $table->string('purpose')->nullable();
            $table->string('description')->nullable();
            $table->string('buyer_email')->nullable();
            $table->integer('max_uses')->nullable();
            $table->integer('used_count')->default(0);
            $table->timestamp('expires_at')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index('token');
            $table->index('created_at');
        });

        // Add foreign key to payments table
        Schema::table('payments', function (Blueprint $table) {
            $table->foreignId('payment_link_id')->nullable()->constrained('payment_links')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropForeignIdFor('PaymentLink');
        });
        Schema::dropIfExists('payment_links');
    }
};
