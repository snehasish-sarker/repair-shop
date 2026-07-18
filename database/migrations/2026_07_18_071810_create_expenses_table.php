<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('expenses', function (Blueprint $table) {
            $table->id();

            $table->foreignId('business_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->foreignId('expense_category_id')
                ->constrained()
                ->restrictOnDelete();

            $table->foreignId('supplier_id')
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

            $table->string('expense_number');

            $table->string('status', 20)
                ->default('recorded');

            $table->string('currency', 3);

            $table->decimal(
                'amount',
                15,
                2,
            );

            $table->date('expense_date');

            /*
            |--------------------------------------------------------------------------
            | Historical Snapshots
            |--------------------------------------------------------------------------
            */
            $table->string('category_name');

            $table->string('supplier_name')
                ->nullable();

            $table->string('payee_name')
                ->nullable();

            /*
            |--------------------------------------------------------------------------
            | Payment Details
            |--------------------------------------------------------------------------
            */
            $table->string(
                'payment_method',
                30,
            );

            $table->string(
                'transaction_reference',
            )->nullable();

            /*
            |--------------------------------------------------------------------------
            | Expense Details
            |--------------------------------------------------------------------------
            */
            $table->string('description');

            $table->text('notes')
                ->nullable();

            /*
            |--------------------------------------------------------------------------
            | Receipt
            |--------------------------------------------------------------------------
            */
            $table->string('receipt_path')
                ->nullable();

            $table->string(
                'receipt_original_name',
            )->nullable();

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
                'expense_number',
            ]);

            $table->index([
                'business_id',
                'status',
            ]);

            $table->index([
                'business_id',
                'expense_date',
            ]);

            $table->index([
                'business_id',
                'expense_category_id',
                'expense_date',
            ]);

            $table->index([
                'business_id',
                'supplier_id',
            ]);

            $table->index([
                'business_id',
                'payment_method',
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('expenses');
    }
};