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
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // Varchar
            $table->string('slug'); // Varchar
            $table->string('thumbnail'); // Varchar
            $table->text('about'); // Type Text
            $table->unsignedBigInteger('price'); // Value Can't be Negative for price
            $table->unsignedBigInteger('stock'); // Same as well, stock never reach -1
            $table->boolean('is_popular'); // Boolean Data That Store 0 For NonActive and 1 For Active / Life
            $table->foreignId('category_id')->constrained('categories')->cascadeOnDelete(); // Foreign Key products Has Many Categories, Cascade Child Data Should be deleted if this deleted
            $table->foreignId('brand_id')->constrained('brands')->cascadeOnDelete(); // Same As Well
            $table->softDeletes();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
