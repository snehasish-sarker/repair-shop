<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cash_register_sessions', function (Blueprint $table) {
            $table->id();

            $table->foreignId('business_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->foreignId('opened_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignId('closed_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->string('session_number');

            $table->string('status', 20)
                ->default('open');

            /*
            |--------------------------------------------------------------------------
            | Prevent Multiple Open Sessions
            |--------------------------------------------------------------------------
            |
            | Open sessions use "open" as the key. Closed sessions set this field
            | to null. The unique constraint therefore allows only one open cash
            | register session for each business.
            |
            */
            $table->string('open_session_key', 20)
                ->nullable()
                ->default('open');

            $table->string('currency', 3);

            /*
            |--------------------------------------------------------------------------
            | Balances
            |--------------------------------------------------------------------------
            */
            $table->decimal(
                'opening_balance',
                15,
                2,
            )->default(0);

            $table->decimal(
                'cash_in_total',
                15,
                2,
            )->default(0);

            $table->decimal(
                'cash_out_total',
                15,
                2,
            )->default(0);

            $table->decimal(
                'expected_closing_balance',
                15,
                2,
            )->default(0);

            $table->decimal(
                'actual_closing_balance',
                15,
                2,
            )->nullable();

            $table->decimal(
                'closing_variance',
                15,
                2,
            )->nullable();

            /*
            |--------------------------------------------------------------------------
            | Session Times
            |--------------------------------------------------------------------------
            */
            $table->timestamp('opened_at');

            $table->timestamp('closed_at')
                ->nullable();

            /*
            |--------------------------------------------------------------------------
            | Notes
            |--------------------------------------------------------------------------
            */
            $table->text('opening_notes')
                ->nullable();

            $table->text('closing_notes')
                ->nullable();

            $table->timestamps();

            $table->unique([
                'business_id',
                'session_number',
            ]);

            $table->unique([
                'business_id',
                'open_session_key',
            ]);

            $table->index([
                'business_id',
                'status',
            ]);

            $table->index([
                'business_id',
                'opened_at',
            ]);

            $table->index([
                'business_id',
                'closed_at',
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(
            'cash_register_sessions',
        );
    }
};