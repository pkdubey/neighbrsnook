<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('nearby_business_review_likes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('review_id')->constrained('nearby_business_reviews')->onDelete('cascade');
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->timestamps();
            
            $table->unique(['review_id', 'user_id']);
            $table->index('review_id');
            $table->index('user_id');
        });
    }

    public function down()
    {
        Schema::dropIfExists('nearby_business_review_likes');
    }
};
