<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();

            $table->foreignId('business_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->foreignId('repair_job_id')
                ->nullable()
                ->constrained()
                ->nullOnDelete();

            $table->foreignId('customer_id')
                ->nullable()
                ->constrained()
                ->nullOnDelete();

            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->string('invoice_number');

            $table->string('status', 30)
                ->default('draft');

            $table->string('currency', 3);

            /*
            |--------------------------------------------------------------------------
            | Customer snapshot
            |--------------------------------------------------------------------------
            |
            | These values preserve the customer information that appeared on the
            | invoice, even if the customer record is edited or deleted later.
            |
            */

            $table->string('customer_name');
            $table->string('customer_phone')->nullable();
            $table->string('customer_email')->nullable();
            $table->text('customer_address')->nullable();

            /*
            |--------------------------------------------------------------------------
            | Invoice dates
            |--------------------------------------------------------------------------
            */

            $table->date('invoice_date');
            $table->date('due_date')->nullable();

            $table->timestamp('issued_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('voided_at')->nullable();

            /*
            |--------------------------------------------------------------------------
            | Financial totals
            |--------------------------------------------------------------------------
            */

            $table->decimal('subtotal', 15, 2)
                ->default(0);

            $table->decimal('discount', 15, 2)
                ->default(0);

            $table->decimal('tax', 15, 2)
                ->default(0);

            $table->decimal('total', 15, 2)
                ->default(0);

            $table->decimal('paid_amount', 15, 2)
                ->default(0);

            $table->decimal('balance_due', 15, 2)
                ->default(0);

            $table->text('notes')->nullable();
            $table->text('terms')->nullable();

            $table->timestamps();

            $table->unique(
                [
                    'business_id',
                    'invoice_number',
                ],
                'invoices_business_number_unique',
            );

            $table->index(
                [
                    'business_id',
                    'status',
                ],
                'invoices_business_status_index',
            );

            $table->index(
                [
                    'business_id',
                    'invoice_date',
                ],
                'invoices_business_date_index',
            );

            $table->index(
                [
                    'business_id',
                    'due_date',
                ],
                'invoices_business_due_date_index',
            );

            $table->index(
                [
                    'business_id',
                    'customer_id',
                ],
                'invoices_business_customer_index',
            );

            $table->index(
                [
                    'business_id',
                    'repair_job_id',
                ],
                'invoices_business_repair_job_index',
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoices');
    }
};