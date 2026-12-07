<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('website_visits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('website_id')->constrained()->cascadeOnDelete();
            $table->date('visited_date');
            $table->unsignedInteger('views_count')->default(0);
            $table->timestamps();

            $table->unique(['website_id', 'visited_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('website_visits');
    }
};
