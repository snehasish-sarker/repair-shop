<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Widens inventory quantity columns from decimal(12,2) to decimal(12,3)
 * so they can hold the same precision as the columns that feed them.
 *
 * repair_job_parts.quantity, inventory_purchase_items.quantity /
 * received_quantity, and invoice_items.quantity are all decimal(12,3),
 * and RepairJobPartService, InventoryPurchaseService, and
 * InventoryPurchaseReceivingService all perform their arithmetic at
 * 3-decimal precision before writing the result back into
 * inventory_items.quantity and inventory_movements.quantity_*. Before
 * this migration, those columns could only store 2 decimal places, so a
 * part or purchase quantity with a thousandths component (e.g. items
 * sold by weight or length) was silently rounded away whenever the
 * resulting stock level was persisted.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inventory_items', function (Blueprint $table): void {
            $table->decimal('quantity', 12, 3)->default(0)->change();
            $table->decimal('reorder_level', 12, 3)->default(0)->change();
        });

        Schema::table('inventory_movements', function (Blueprint $table): void {
            $table->decimal('quantity_change', 12, 3)->change();
            $table->decimal('quantity_before', 12, 3)->default(0)->change();
            $table->decimal('quantity_after', 12, 3)->default(0)->change();
        });
    }

    public function down(): void
    {
        Schema::table('inventory_items', function (Blueprint $table): void {
            $table->decimal('quantity', 12, 2)->default(0)->change();
            $table->decimal('reorder_level', 12, 2)->default(0)->change();
        });

        Schema::table('inventory_movements', function (Blueprint $table): void {
            $table->decimal('quantity_change', 12, 2)->change();
            $table->decimal('quantity_before', 12, 2)->default(0)->change();
            $table->decimal('quantity_after', 12, 2)->default(0)->change();
        });
    }
};
