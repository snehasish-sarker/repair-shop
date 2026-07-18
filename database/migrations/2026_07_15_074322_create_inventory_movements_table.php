<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('repair_job_parts', function (Blueprint $table): void {
            $table->id();

            $table->foreignId('business_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->foreignId('repair_job_id')
                ->constrained()
                ->cascadeOnDelete();

            /*
             * Nullable so the repair part history remains available even if
             * the original inventory item is permanently deleted.
             */
            $table->foreignId('inventory_item_id')
                ->nullable()
                ->constrained()
                ->nullOnDelete();

            /*
             * Inventory item snapshots preserve the part information used
             * at the time of the repair.
             */
            $table->string('part_name');
            $table->string('part_sku')->nullable();
            $table->string('part_barcode')->nullable();
            $table->string('part_category')->nullable();
            $table->string('part_brand')->nullable();
            $table->string('part_unit', 50);
            $table->text('part_description')->nullable();

            /*
             * Prices are snapshots and must not change when the inventory
             * item's current prices are changed later.
             */
            $table->decimal('quantity', 12, 3);
            $table->decimal('cost_price', 12, 2)->default(0);
            $table->decimal('selling_price', 12, 2)->default(0);
            $table->decimal('discount', 12, 2)->default(0);
            $table->decimal('subtotal', 12, 2)->default(0);
            $table->decimal('total', 12, 2)->default(0);

            $table->text('notes')->nullable();

            $table->timestamps();

            $table->index(
                ['business_id', 'repair_job_id'],
                'repair_job_parts_business_job_index'
            );

            $table->index(
                ['business_id', 'inventory_item_id'],
                'repair_job_parts_business_inventory_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('repair_job_parts');
    }
};