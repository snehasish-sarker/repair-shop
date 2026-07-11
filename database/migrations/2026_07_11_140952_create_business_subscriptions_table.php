<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('business_subscriptions', function (Blueprint $table): void {
            $table->id();

            $table
                ->foreignId('business_id')
                ->constrained()
                ->cascadeOnDelete();

            $table
                ->foreignId('subscription_plan_id')
                ->nullable()
                ->constrained()
                ->nullOnDelete();

            $table->string('plan_name');
            $table->decimal('price', 12, 2);
            $table->unsignedInteger('validity_days');

            $table->unsignedInteger('max_branches')->nullable();
            $table->unsignedInteger('max_staff')->nullable();
            $table->unsignedInteger('max_monthly_repairs')->nullable();
            $table->unsignedInteger('max_inventory_items')->nullable();

            $table->json('features')->nullable();

            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();

            $table
                ->enum('status', [
                    'pending',
                    'active',
                    'expired',
                    'cancelled',
                ])
                ->default('pending');

            $table->text('notes')->nullable();

            $table->timestamps();

            $table->index([
                'business_id',
                'status',
            ]);

            $table->index([
                'status',
                'ends_at',
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('business_subscriptions');
    }
};