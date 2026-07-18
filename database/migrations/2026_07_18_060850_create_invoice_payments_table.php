<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoice_payments', function (Blueprint $table) {
            $table->id();

            $table->foreignId('business_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->foreignId('invoice_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->foreignId('received_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignId('voided_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            /*
            |--------------------------------------------------------------------------
            | Payment identity
            |--------------------------------------------------------------------------
            */

            $table->string('payment_number');

            $table->string('status', 20)
                ->default('completed');

            /*
            |--------------------------------------------------------------------------
            | Payment details
            |--------------------------------------------------------------------------
            |
            | Suggested payment methods:
            | cash, card, bank_transfer, mobile_banking, cheque, other
            |
            */

            $table->string('payment_method', 30);

            $table->string('currency', 3);

            $table->decimal('amount', 15, 2);

            $table->string('transaction_reference')
                ->nullable();

            $table->timestamp('paid_at');

            /*
            |--------------------------------------------------------------------------
            | Voiding and notes
            |--------------------------------------------------------------------------
            */

            $table->timestamp('voided_at')
                ->nullable();

            $table->text('void_reason')
                ->nullable();

            $table->text('notes')
                ->nullable();

            $table->timestamps();

            $table->unique(
                [
                    'business_id',
                    'payment_number',
                ],
                'invoice_payments_business_number_unique',
            );

            $table->index(
                [
                    'business_id',
                    'invoice_id',
                ],
                'invoice_payments_business_invoice_index',
            );

            $table->index(
                [
                    'business_id',
                    'status',
                ],
                'invoice_payments_business_status_index',
            );

            $table->index(
                [
                    'business_id',
                    'payment_method',
                ],
                'invoice_payments_business_method_index',
            );

            $table->index(
                [
                    'business_id',
                    'paid_at',
                ],
                'invoice_payments_business_paid_at_index',
            );

            $table->index(
                [
                    'business_id',
                    'transaction_reference',
                ],
                'invoice_payments_business_reference_index',
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoice_payments');
    }
};