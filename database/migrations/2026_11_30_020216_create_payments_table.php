
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();

            $table->foreignId('order_id')
                ->unique()
                ->constrained()
                ->cascadeOnDelete();

            $table->enum('payment_method', [
                'cash',
                'card',
                'online'
            ]);

            $table->enum('payment_status', [
                'pending',
                'paid'
            ])->default('pending');

            $table->decimal('amount', 12, 2);
            $table->decimal('collected_amount', 12, 2)->default(0);

            $table->timestamp('paid_at')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
