<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->string('order_id')->unique();
            $table->string('reference')->nullable();
            $table->string('buyer_phone');
            $table->string('buyer_name');
            $table->string('buyer_email');
            $table->decimal('amount', 12, 2);
            $table->string('currency')->default('TZS');
            $table->enum('payment_status', ['PENDING', 'COMPLETED', 'CANCELLED', 'USERCANCELLED', 'REJECTED', 'INPROGRESS'])->default('PENDING');
            $table->string('transaction_id')->nullable();
            $table->string('channel')->nullable();
            $table->string('msisdn')->nullable();
            $table->string('purpose')->nullable();
            $table->string('description')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index('order_id');
            $table->index('buyer_phone');
            $table->index('payment_status');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
