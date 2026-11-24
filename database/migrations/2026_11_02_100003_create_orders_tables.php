<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('customer_name');
            $table->string('phone', 20);
            $table->text('address');
            $table->string('status', 30)->default('menunggu_pembayaran')->index();
            $table->string('payment_method', 20)->default('transfer');
            $table->unsignedBigInteger('subtotal')->default(0);
            $table->unsignedBigInteger('deposit_total')->default(0);
            $table->unsignedBigInteger('discount')->default(0);
            $table->unsignedBigInteger('total')->default(0);
            $table->string('voucher_code', 40)->nullable();
            $table->string('ktp_path')->nullable();
            $table->string('proof_path')->nullable();
            $table->string('sender_name')->nullable();
            $table->timestamp('proof_uploaded_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->text('payment_note')->nullable();
            $table->text('admin_note')->nullable();
            $table->unsignedBigInteger('deposit_refund')->nullable();
            $table->timestamps();
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->string('product_name');
            $table->string('size', 10);
            $table->date('start_date');
            $table->date('end_date');
            $table->unsignedSmallInteger('days');
            $table->unsignedInteger('price');
            $table->unsignedInteger('deposit')->default(0);
            $table->string('image')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
    }
};
