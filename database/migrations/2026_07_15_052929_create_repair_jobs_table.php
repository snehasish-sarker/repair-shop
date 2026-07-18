<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create(
            'repair_jobs',
            function (Blueprint $table): void {
                $table->id();

                $table
                    ->foreignId('business_id')
                    ->constrained()
                    ->cascadeOnDelete();

                $table
                    ->foreignId('customer_id')
                    ->constrained()
                    ->restrictOnDelete();

                $table
                    ->foreignId('device_id')
                    ->constrained()
                    ->restrictOnDelete();

                $table
                    ->foreignId('assigned_to')
                    ->nullable()
                    ->constrained('users')
                    ->nullOnDelete();

                $table
                    ->string('job_number', 50);

                $table
                    ->enum('status', [
                        'pending',
                        'diagnosing',
                        'waiting_for_approval',
                        'approved',
                        'in_progress',
                        'waiting_for_parts',
                        'completed',
                        'delivered',
                        'cancelled',
                    ])
                    ->default('pending');

                $table
                    ->enum('priority', [
                        'low',
                        'normal',
                        'high',
                        'urgent',
                    ])
                    ->default('normal');

                $table->text('reported_issue');

                $table
                    ->text('diagnosis')
                    ->nullable();

                $table
                    ->text('work_notes')
                    ->nullable();

                $table
                    ->text('completion_notes')
                    ->nullable();

                $table
                    ->decimal(
                        'estimated_cost',
                        12,
                        2,
                    )
                    ->nullable();

                $table
                    ->decimal(
                        'final_cost',
                        12,
                        2,
                    )
                    ->nullable();

                $table
                    ->dateTime('expected_completion_at')
                    ->nullable();

                $table
                    ->dateTime('started_at')
                    ->nullable();

                $table
                    ->dateTime('completed_at')
                    ->nullable();

                $table
                    ->dateTime('delivered_at')
                    ->nullable();

                $table->timestamps();

                $table->unique([
                    'business_id',
                    'job_number',
                ]);

                $table->index([
                    'business_id',
                    'status',
                ]);

                $table->index([
                    'business_id',
                    'priority',
                ]);

                $table->index([
                    'business_id',
                    'assigned_to',
                ]);

                $table->index([
                    'business_id',
                    'customer_id',
                ]);

                $table->index([
                    'business_id',
                    'device_id',
                ]);
            },
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('repair_jobs');
    }
};