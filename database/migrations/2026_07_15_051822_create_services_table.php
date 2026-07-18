<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create(
            'services',
            function (Blueprint $table): void {
                $table->id();

                $table
                    ->foreignId('business_id')
                    ->constrained()
                    ->cascadeOnDelete();

                $table->string('name');

                $table
                    ->string('code', 50)
                    ->nullable();

                $table
                    ->text('description')
                    ->nullable();

                $table
                    ->decimal(
                        'default_price',
                        12,
                        2,
                    )
                    ->default(0);

                $table
                    ->unsignedInteger(
                        'estimated_duration_minutes',
                    )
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
                    'name',
                ]);

                $table->unique([
                    'business_id',
                    'code',
                ]);

                $table->index([
                    'business_id',
                    'status',
                ]);
            },
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('services');
    }
};