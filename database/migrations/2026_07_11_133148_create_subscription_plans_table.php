<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subscription_plans', function (Blueprint $table): void {
            $table->id();

            $table->string('name')
                ->comment('Subscription plan name');

            $table->string('slug')
                ->unique()
                ->comment('Unique subscription plan slug');

            $table->text('description')
                ->nullable()
                ->comment('Subscription plan description');

            $table->decimal('price', 12, 2)
                ->default(0)
                ->comment('Subscription plan price');

            $table->unsignedInteger('validity_days')
                ->comment('Plan validity duration in days');

            $table->unsignedInteger('max_branches')
                ->nullable()
                ->comment('Maximum branches allowed; null means unlimited');

            $table->unsignedInteger('max_staff')
                ->nullable()
                ->comment('Maximum staff allowed; null means unlimited');

            $table->unsignedInteger('max_monthly_repairs')
                ->nullable()
                ->comment('Maximum monthly repair jobs; null means unlimited');

            $table->unsignedInteger('max_inventory_items')
                ->nullable()
                ->comment('Maximum inventory items; null means unlimited');

            $table->json('features')
                ->nullable()
                ->comment('Enabled subscription plan features');

            $table->string('status', 20)
                ->default('active')
                ->index()
                ->comment('Allowed values: active, inactive');

            $table->unsignedInteger('sort_order')
                ->default(0)
                ->comment('Display order of the subscription plan');

            $table->timestamps();

            $table->index([
                'status',
                'sort_order',
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscription_plans');
    }
};