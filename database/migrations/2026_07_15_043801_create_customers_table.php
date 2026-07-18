<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table): void {
            $table->id();

            $table
                ->foreignId('business_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->string('name');

            $table
                ->string('phone', 30)
                ->nullable();

            $table
                ->string('email')
                ->nullable();

            $table
                ->text('address')
                ->nullable();

            $table
                ->text('notes')
                ->nullable();

            $table
                ->enum('status', [
                    'active',
                    'inactive',
                ])
                ->default('active');

            $table->timestamps();

            $table->unique([
                'business_id',
                'phone',
            ]);

            $table->unique([
                'business_id',
                'email',
            ]);

            $table->index([
                'business_id',
                'status',
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customers');
    }
};