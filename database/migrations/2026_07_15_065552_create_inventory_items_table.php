<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create(
            'inventory_items',
            function (Blueprint $table): void {
                $table->id();

                $table
                    ->foreignId('business_id')
                    ->constrained()
                    ->cascadeOnDelete();

                $table->string('name');

                $table
                    ->string('sku', 100)
                    ->nullable();

                $table
                    ->string('barcode', 100)
                    ->nullable();

                $table
                    ->string('category', 150)
                    ->nullable();

                $table
                    ->string('brand', 150)
                    ->nullable();

                $table
                    ->string('unit', 50)
                    ->default('piece');

                $table
                    ->text('description')
                    ->nullable();

                $table
                    ->decimal(
                        'cost_price',
                        12,
                        2,
                    )
                    ->default(0);

                $table
                    ->decimal(
                        'selling_price',
                        12,
                        2,
                    )
                    ->default(0);

                $table
                    ->decimal(
                        'quantity',
                        12,
                        2,
                    )
                    ->default(0);

                $table
                    ->decimal(
                        'reorder_level',
                        12,
                        2,
                    )
                    ->default(0);

                $table
                    ->enum(
                        'status',
                        [
                            'active',
                            'inactive',
                        ],
                    )
                    ->default('active');

                $table->timestamps();

                $table->unique([
                    'business_id',
                    'sku',
                ]);

                $table->unique([
                    'business_id',
                    'barcode',
                ]);

                $table->index([
                    'business_id',
                    'status',
                ]);

                $table->index([
                    'business_id',
                    'category',
                ]);

                $table->index([
                    'business_id',
                    'name',
                ]);
            },
        );
    }

    public function down(): void
    {
        Schema::dropIfExists(
            'inventory_items',
        );
    }
};