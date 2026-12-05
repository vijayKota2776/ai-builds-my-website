<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('business_facts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->foreignId('source_id')->nullable()->constrained()->nullOnDelete();
            $table->string('fact_key');
            $table->string('fact_label');
            $table->text('fact_value')->nullable();
            $table->string('extraction_status')->default('extracted'); // extracted, manual, missing
            $table->string('verification_status')->default('unverified'); // unverified, confirmed, rejected
            $table->string('conflict_status')->default('none'); // none, conflict, resolved
            $table->string('conflict_group')->nullable();
            $table->foreignId('confirmed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamps();

            $table->index(['business_id', 'fact_key']);
            $table->index(['business_id', 'verification_status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('business_facts');
    }
};
