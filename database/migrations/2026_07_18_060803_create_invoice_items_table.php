<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoice_items', function (Blueprint $table) {
            $table->id();

            $table->foreignId('business_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->foreignId('invoice_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->foreignId('repair_job_service_id')
                ->nullable()
                ->constrained()
                ->nullOnDelete();

            $table->foreignId('repair_job_part_id')
                ->nullable()
                ->constrained()
                ->nullOnDelete();

            /*
            |--------------------------------------------------------------------------
            | Item type
            |--------------------------------------------------------------------------
            |
            | service: A repair service or labor charge.
            | part: A repair-job inventory part.
            | custom: A manually entered invoice line.
            |
            */

            $table->string('type', 20);

            /*
            |--------------------------------------------------------------------------
            | Item snapshot
            |--------------------------------------------------------------------------
            |
            | The invoice retains the original item information even when the
            | connected repair service, part, or inventory record changes.
            |
            */

            $table->string('name');
            $table->string('description')->nullable();
            $table->string('sku')->nullable();
            $table->string('unit', 50)->nullable();

            /*
            |--------------------------------------------------------------------------
            | Quantity and pricing
            |--------------------------------------------------------------------------
            */

            $table->decimal('quantity', 12, 3)
                ->default(1);

            $table->decimal('unit_price', 15, 2)
                ->default(0);

            $table->decimal('subtotal', 15, 2)
                ->default(0);

            $table->decimal('discount', 15, 2)
                ->default(0);

            $table->decimal('tax', 15, 2)
                ->default(0);

            $table->decimal('total', 15, 2)
                ->default(0);

            $table->unsignedInteger('sort_order')
                ->default(0);

            $table->text('notes')->nullable();

            $table->timestamps();

            $table->index(
                [
                    'business_id',
                    'invoice_id',
                ],
                'invoice_items_business_invoice_index',
            );

            $table->index(
                [
                    'business_id',
                    'type',
                ],
                'invoice_items_business_type_index',
            );

            $table->index(
                [
                    'business_id',
                    'repair_job_service_id',
                ],
                'invoice_items_business_job_service_index',
            );

            $table->index(
                [
                    'business_id',
                    'repair_job_part_id',
                ],
                'invoice_items_business_job_part_index',
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoice_items');
    }
};