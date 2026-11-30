<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->foreignId('hub_id')->nullable()->after('role')->constrained()->nullOnDelete();
        });

        Schema::table('deliveries', function (Blueprint $table): void {
            $table->foreignId('shipper_user_id')->nullable()->after('order_id')
                ->constrained('users')->nullOnDelete();
            $table->index(['shipper_user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::table('deliveries', function (Blueprint $table): void {
            $table->dropIndex(['shipper_user_id', 'status']);
            $table->dropConstrainedForeignId('shipper_user_id');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('hub_id');
        });
    }
};
