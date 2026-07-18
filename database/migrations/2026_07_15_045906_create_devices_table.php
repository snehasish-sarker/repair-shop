<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create(
            'devices',
            function (Blueprint $table): void {
                $table->id();

                $table
                    ->foreignId('business_id')
                    ->constrained()
                    ->cascadeOnDelete();

                $table
                    ->foreignId('customer_id')
                    ->constrained()
                    ->cascadeOnDelete();

                $table->string(
                    'device_type',
                    100,
                );

                $table
                    ->string('brand', 100)
                    ->nullable();

                $table
                    ->string('model', 150)
                    ->nullable();

                $table
                    ->string('serial_number', 150)
                    ->nullable();

                $table
                    ->string('imei', 50)
                    ->nullable();

                $table
                    ->string('color', 100)
                    ->nullable();

                $table
                    ->text('condition_notes')
                    ->nullable();

                $table
                    ->text('accessories')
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
                    'serial_number',
                ]);

                $table->unique([
                    'business_id',
                    'imei',
                ]);

                $table->index([
                    'business_id',
                    'customer_id',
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
        Schema::dropIfExists('devices');
    }
};