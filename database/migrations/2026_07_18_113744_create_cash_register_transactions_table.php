<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cash_register_transactions', function (Blueprint $table) {
            $table->id();

            $table->foreignId('business_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->foreignId('cash_register_session_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->foreignId('invoice_payment_id')
                ->nullable()
                ->constrained()
                ->nullOnDelete();

            $table->foreignId('expense_id')
                ->nullable()
                ->constrained()
                ->nullOnDelete();

            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignId('voided_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->string('transaction_number');

            $table->string('status', 20)
                ->default('recorded');

            /*
            |--------------------------------------------------------------------------
            | Transaction Direction
            |--------------------------------------------------------------------------
            */
            $table->string('direction', 20);

            /*
            |--------------------------------------------------------------------------
            | Transaction Source
            |--------------------------------------------------------------------------
            |
            | manual          - manually entered cash movement
            | invoice_payment - cash received from an invoice payment
            | expense         - cash paid for an expense
            |
            */
            $table->string('source', 30)
                ->default('manual');

            $table->string('currency', 3);

            $table->decimal(
                'amount',
                15,
                2,
            );

            $table->timestamp('occurred_at');

            $table->string('description');

            $table->string('reference')
                ->nullable();

            $table->text('notes')
                ->nullable();

            /*
            |--------------------------------------------------------------------------
            | Voiding
            |--------------------------------------------------------------------------
            */
            $table->timestamp('voided_at')
                ->nullable();

            $table->text('void_reason')
                ->nullable();

            $table->timestamps();

            $table->unique([
                'business_id',
                'transaction_number',
            ]);

            /*
            |--------------------------------------------------------------------------
            | Prevent Duplicate Source Transactions
            |--------------------------------------------------------------------------
            */
            $table->unique([
                'business_id',
                'invoice_payment_id',
            ]);

            $table->unique([
                'business_id',
                'expense_id',
            ]);

            $table->index(
                [
                    'business_id',
                    'cash_register_session_id',
                    'status',
                ],
                'cash_register_transactions_business_session_status_index',
            );

            $table->index(
                [
                    'business_id',
                    'direction',
                    'occurred_at',
                ],
                'cash_register_transactions_business_direction_occurred_index',
            );

            $table->index([
                'business_id',
                'source',
                'occurred_at',
            ]);

            $table->index([
                'business_id',
                'occurred_at',
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(
            'cash_register_transactions',
        );
    }
};