<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create(
            'inventory_movements',
            function (Blueprint $table): void {
                $table->id();

                $table
                    ->foreignId('business_id')
                    ->constrained()
                    ->cascadeOnDelete();

                $table
                    ->foreignId('inventory_item_id')
                    ->constrained()
                    ->cascadeOnDelete();

                $table
                    ->foreignId('created_by')
                    ->nullable()
                    ->constrained('users')
                    ->nullOnDelete();

                $table
                    ->string('movement_type', 50);

                $table
                    ->decimal(
                        'quantity_change',
                        12,
                        2,
                    );

                $table
                    ->decimal(
                        'quantity_before',
                        12,
                        2,
                    )
                    ->default(0);

                $table
                    ->decimal(
                        'quantity_after',
                        12,
                        2,
                    )
                    ->default(0);

                $table
                    ->decimal(
                        'unit_cost',
                        12,
                        2,
                    )
                    ->nullable();

                $table
                    ->decimal(
                        'total_cost',
                        12,
                        2,
                    )
                    ->nullable();

                $table
                    ->string(
                        'reference_type',
                        100,
                    )
                    ->nullable();

                $table
                    ->unsignedBigInteger(
                        'reference_id',
                    )
                    ->nullable();

                $table
                    ->string('reason', 255)
                    ->nullable();

                $table
                    ->text('notes')
                    ->nullable();

                $table
                    ->timestamp('occurred_at')
                    ->useCurrent();

                $table->timestamps();

                $table->index([
                    'business_id',
                    'inventory_item_id',
                ]);

                $table->index([
                    'business_id',
                    'movement_type',
                ]);

                $table->index([
                    'business_id',
                    'occurred_at',
                ]);

                $table->index([
                    'reference_type',
                    'reference_id',
                ]);
            },
        );
    }

    public function down(): void
    {
        Schema::dropIfExists(
            'inventory_movements',
        );
    }
};