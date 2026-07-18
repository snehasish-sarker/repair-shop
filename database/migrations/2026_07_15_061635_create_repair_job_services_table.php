<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create(
            'repair_job_services',
            function (Blueprint $table): void {
                $table->id();

                $table
                    ->foreignId('business_id')
                    ->constrained()
                    ->cascadeOnDelete();

                $table
                    ->foreignId('repair_job_id')
                    ->constrained()
                    ->cascadeOnDelete();

                $table
                    ->foreignId('service_id')
                    ->nullable()
                    ->constrained()
                    ->nullOnDelete();

                /*
                 * Snapshot fields preserve historical information
                 * when the original service is edited or deleted.
                 */
                $table->string('service_name');

                $table
                    ->string('service_code', 50)
                    ->nullable();

                $table
                    ->text('description')
                    ->nullable();

                $table
                    ->unsignedSmallInteger('quantity')
                    ->default(1);

                $table
                    ->decimal(
                        'unit_price',
                        12,
                        2,
                    )
                    ->default(0);

                $table
                    ->decimal(
                        'discount_amount',
                        12,
                        2,
                    )
                    ->default(0);

                $table
                    ->decimal(
                        'total_amount',
                        12,
                        2,
                    )
                    ->default(0);

                $table
                    ->text('notes')
                    ->nullable();

                $table->timestamps();

                $table->index([
                    'business_id',
                    'repair_job_id',
                ]);

                $table->index([
                    'business_id',
                    'service_id',
                ]);
            },
        );
    }

    public function down(): void
    {
        Schema::dropIfExists(
            'repair_job_services',
        );
    }
};