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
        Schema::create('ticket_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained()->onDelete('cascade');
            $table->foreignId('admin_id')->nullable()->constrained('admins')->onDelete('set null')->comment('اگر پیام توسط ادمین باشه');
            $table->foreignId('user_id')->nullable()->constrained()->onDelete('set null')->comment('اگر پیام توسط کاربر باشه');
            $table->text('message');
            $table->string('attachment')->nullable()->comment('نام فایل ضمیمه');
            $table->foreignId('status_id')->nullable()->constrained('ticket_status')->onDelete('set null');
            $table->boolean('is_system')->default(false)->comment('پیام سیستمی (مثل بستن، ارجاع، و...)');
            $table->timestamps();

            // Indexes
            $table->index('ticket_id');
            $table->index('admin_id');
            $table->index('user_id');
            $table->index('created_at');
            $table->index('is_system');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ticket_details');
    }
};
