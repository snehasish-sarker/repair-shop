<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table
                ->foreignId('business_id')
                ->nullable()
                ->after('id')
                ->constrained('businesses')
                ->cascadeOnDelete();

            $table
                ->enum('user_type', [
                    'owner',
                    'staff',
                ])
                ->after('business_id');

            $table->index(
                [
                    'business_id',
                    'user_type',
                    'status',
                ],
                'users_business_auth_index',
            );
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropIndex('users_business_auth_index');
            $table->dropConstrainedForeignId('business_id');
            $table->dropColumn('user_type');
        });
    }
};