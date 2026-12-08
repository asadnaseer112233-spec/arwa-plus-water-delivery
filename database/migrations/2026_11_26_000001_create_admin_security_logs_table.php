<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('admin_security_logs', function (Blueprint $table) {
            $table->id();
            $table->string('event_type', 40)->index();
            $table->foreignId('admin_id')->nullable()->constrained('admins')->nullOnDelete();
            $table->string('admin_name', 120)->nullable();
            $table->string('email', 150)->nullable();
            $table->string('ip', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->string('action', 150)->nullable();
            $table->text('details')->nullable();
            $table->timestamps();

            $table->index('created_at');
            $table->index('admin_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_security_logs');
    }
};
