<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create(
            'inventory_purchases',
            function (Blueprint $table): void {
                $table->id();

                $table->foreignId('business_id')
                    ->constrained()
                    ->cascadeOnDelete();

                /*
                 * Nullable so historical purchases remain available
                 * if the supplier is deleted later.
                 */
                $table->foreignId('supplier_id')
                    ->nullable()
                    ->constrained()
                    ->nullOnDelete();

                $table->foreignId('created_by')
                    ->nullable()
                    ->constrained('users')
                    ->nullOnDelete();

                $table->foreignId('received_by')
                    ->nullable()
                    ->constrained('users')
                    ->nullOnDelete();

                $table->string('purchase_number');
                $table->string('invoice_number')->nullable();

                /*
                 * Supplier snapshots preserve purchase history.
                 */
                $table->string('supplier_name');
                $table->string('supplier_contact_person')->nullable();
                $table->string('supplier_phone', 50)->nullable();
                $table->string('supplier_email')->nullable();

                $table->enum('status', [
                    'draft',
                    'ordered',
                    'partially_received',
                    'received',
                    'cancelled',
                ])->default('draft');

                $table->date('purchase_date');
                $table->date('expected_delivery_date')->nullable();
                $table->timestamp('received_at')->nullable();
                $table->timestamp('cancelled_at')->nullable();

                $table->decimal(
                    'subtotal',
                    14,
                    2,
                )->default(0);

                $table->decimal(
                    'discount',
                    14,
                    2,
                )->default(0);

                $table->decimal(
                    'tax',
                    14,
                    2,
                )->default(0);

                $table->decimal(
                    'shipping_cost',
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

                $table->unique(
                    [
                        'business_id',
                        'purchase_number',
                    ],
                    'inventory_purchases_business_number_unique',
                );

                $table->index(
                    [
                        'business_id',
                        'status',
                    ],
                    'inventory_purchases_business_status_index',
                );

                $table->index(
                    [
                        'business_id',
                        'supplier_id',
                    ],
                    'inventory_purchases_business_supplier_index',
                );

                $table->index(
                    [
                        'business_id',
                        'purchase_date',
                    ],
                    'inventory_purchases_business_date_index',
                );
            },
        );
    }

    public function down(): void
    {
        Schema::dropIfExists(
            'inventory_purchases',
        );
    }
};