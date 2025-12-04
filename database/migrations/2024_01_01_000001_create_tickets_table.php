<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('tickets', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->foreignId('admin_id')->nullable()->constrained('admins')->onDelete('set null');
            $table->foreignId('department_id')->constrained()->onDelete('cascade');
            $table->foreignId('status_id')->default(1)->constrained('ticket_status')->onDelete('cascade');
            $table->boolean('open')->default(true);
            $table->string('telegram_id')->nullable()->comment('برای یکپارچگی با تلگرام');
            $table->timestamps();

            // Indexes
            $table->index('user_id');
            $table->index('admin_id');
            $table->index('department_id');
            $table->index('status_id');
            $table->index('open');
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tickets');
    }
};
