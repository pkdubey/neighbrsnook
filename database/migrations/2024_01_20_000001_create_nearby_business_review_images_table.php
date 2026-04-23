<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('nearby_business_review_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('review_id')->constrained('nearby_business_reviews')->onDelete('cascade');
            $table->string('image_path');
            $table->integer('sort_order')->default(0);
            $table->timestamps();
            
            $table->index('review_id');
        });
    }

    public function down()
    {
        Schema::dropIfExists('nearby_business_review_images');
    }
};
