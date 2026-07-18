<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('expense_categories', function (Blueprint $table) {
            $table->id();

            $table->foreignId('business_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->string('name');

            $table->string('status', 20)
                ->default('active');

            $table->text('description')
                ->nullable();

            $table->timestamps();

            $table->unique([
                'business_id',
                'name',
            ]);

            $table->index([
                'business_id',
                'status',
            ]);

            $table->index([
                'business_id',
                'created_at',
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('expense_categories');
    }
};