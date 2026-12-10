<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
  public function up(): void {
    Schema::create('products', function (Blueprint $t) {
      $t->id();
      $t->string('name');
      $t->string('slug')->unique();
      $t->text('description')->nullable();
      $t->decimal('price', 10, 2);
      $t->foreignId('category_id')->nullable();
      $t->timestamps();
    });
    Schema::create('product_images', function (Blueprint $t) {
      $t->id();
      $t->foreignId('product_id')->constrained()->cascadeOnDelete();
      $t->string('path');
      $t->boolean('is_primary')->default(false);
      $t->timestamps();
    });
    Schema::create('variants', function (Blueprint $t) {
      $t->id();
      $t->foreignId('product_id')->constrained()->cascadeOnDelete();
      $t->string('size');
      $t->string('color');
      $t->integer('stock')->default(0);
      $t->decimal('price_override', 10, 2)->nullable();
      $t->timestamps();
    });
    Schema::create('enquiries', function (Blueprint $t) {
      $t->id();
      $t->string('name');
      $t->string('email');
      $t->string('mobile');
      $t->foreignId('product_id')->nullable();
      $t->text('message')->nullable();
      $t->timestamps();
    });
  }
  public function down(): void {
    Schema::dropIfExists('product_images');
    Schema::dropIfExists('variants');
    Schema::dropIfExists('enquiries');
    Schema::dropIfExists('products');
  }
};
