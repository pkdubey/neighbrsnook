<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('nearby_sponsor_banners', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained('nearby_businesses')->onDelete('cascade');
            $table->string('title');
            $table->text('description')->nullable();
            $table->date('start_date');
            $table->date('end_date');
            $table->integer('priority')->default(0);
            $table->boolean('status')->default(1);
            $table->timestamps();
            
            $table->index(['status', 'start_date', 'end_date']);
        });

        Schema::create('nearby_sponsor_banner_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('banner_id')->constrained('nearby_sponsor_banners')->onDelete('cascade');
            $table->string('image_path');
            $table->integer('sort_order')->default(0);
            $table->boolean('is_primary')->default(false);
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('nearby_sponsor_banner_images');
        Schema::dropIfExists('nearby_sponsor_banners');
    }
};
