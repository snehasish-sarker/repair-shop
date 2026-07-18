<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('suppliers', function (Blueprint $table): void {
            $table->id();

            $table->foreignId('business_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->string('name');
            $table->string('contact_person')->nullable();
            $table->string('email')->nullable();
            $table->string('phone', 50)->nullable();
            $table->string('alternate_phone', 50)->nullable();

            $table->string('address_line_1')->nullable();
            $table->string('address_line_2')->nullable();
            $table->string('city')->nullable();
            $table->string('state')->nullable();
            $table->string('postal_code', 50)->nullable();
            $table->string('country')->nullable();

            $table->string('tax_number')->nullable();
            $table->text('notes')->nullable();

            $table->enum('status', [
                'active',
                'inactive',
            ])->default('active');

            $table->timestamps();

            $table->index(
                [
                    'business_id',
                    'status',
                ],
                'suppliers_business_status_index',
            );

            $table->index(
                [
                    'business_id',
                    'name',
                ],
                'suppliers_business_name_index',
            );

            $table->index(
                [
                    'business_id',
                    'phone',
                ],
                'suppliers_business_phone_index',
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('suppliers');
    }
};