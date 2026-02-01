<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('product_transactions', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('phone');
            $table->string('email');
            $table->string('booking_trx_id'); // Random Generated String For Unique ID
            $table->string('city');
            $table->string('post_code');
            $table->string('proof');
            $table->string('product_size');
            $table->text('address');
            $table->unsignedBigInteger('quantity');
            $table->unsignedBigInteger('sub_total_amount'); // Calc (Price * Qty)
            $table->unsignedBigInteger('grand_total_amount'); // Calc (Sub Total Amount-  Promo Code)
            $table->boolean('is_paid')->default(0); // By Default is_paid is zero or likely pending need to be confirm by admin
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete(); // ProductsTransaction Has Many Products
            $table->foreignId('promo_code_id')->nullable()->constrained('promo_codes')->nullOnDelete(); // ProducsTransaction Has Many Products
            $table->softDeletes();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('product_transactions');
    }
};
