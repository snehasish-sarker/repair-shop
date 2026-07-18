<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create(
            'inventory_purchase_items',
            function (Blueprint $table): void {
                $table->id();

                $table->foreignId('business_id')
                    ->constrained()
                    ->cascadeOnDelete();

                $table->foreignId('inventory_purchase_id')
                    ->constrained()
                    ->cascadeOnDelete();

                /*
                 * Nullable so purchase history remains available if
                 * the inventory item is permanently deleted later.
                 */
                $table->foreignId('inventory_item_id')
                    ->nullable()
                    ->constrained()
                    ->nullOnDelete();

                /*
                 * Inventory snapshots preserve the original purchase
                 * information even if the item is renamed or deleted.
                 */
                $table->string('item_name');
                $table->string('item_sku')->nullable();
                $table->string('item_barcode')->nullable();
                $table->string('item_category')->nullable();
                $table->string('item_brand')->nullable();
                $table->string('item_unit', 50);
                $table->text('item_description')->nullable();

                /*
                 * Quantity ordered and quantity already received.
                 * Stock changes only when received_quantity increases.
                 */
                $table->decimal(
                    'quantity',
                    12,
                    3,
                );

                $table->decimal(
                    'received_quantity',
                    12,
                    3,
                )->default(0);

                $table->decimal(
                    'unit_cost',
                    14,
                    2,
                )->default(0);

                $table->decimal(
                    'discount',
                    14,
                    2,
                )->default(0);

                $table->decimal(
                    'subtotal',
                    14,
                    2,
                )->default(0);

                $table->decimal(
                    'total',
                    14,
                    2,
                )->default(0);

                $table->text('notes')->nullable();

                $table->timestamps();

                $table->index(
                    [
                        'business_id',
                        'inventory_purchase_id',
                    ],
                    'purchase_items_business_purchase_index',
                );

                $table->index(
                    [
                        'business_id',
                        'inventory_item_id',
                    ],
                    'purchase_items_business_inventory_index',
                );
            },
        );
    }

    public function down(): void
    {
        Schema::dropIfExists(
            'inventory_purchase_items',
        );
    }
};