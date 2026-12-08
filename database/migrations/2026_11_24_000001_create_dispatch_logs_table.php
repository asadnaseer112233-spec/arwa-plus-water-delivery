<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dispatch_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('order_number', 40);
            $table->string('customer_name', 120);
            $table->foreignId('delivery_personnel_id')->nullable()->constrained()->nullOnDelete();
            $table->string('rider_name', 120);
            $table->string('rider_phone', 20)->nullable();
            $table->string('dispatched_by', 120)->nullable();
            $table->timestamp('dispatched_at')->index();
            $table->string('note', 255)->nullable();
            $table->timestamps();

            $table->index('order_id');
            $table->index('rider_name');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dispatch_logs');
    }
};
