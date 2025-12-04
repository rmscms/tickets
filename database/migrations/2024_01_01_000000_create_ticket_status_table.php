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
        Schema::create('ticket_status', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('color')->default('badge badge-secondary')->comment('کلاس badge برای نمایش');
            $table->boolean('active')->default(true);
            $table->boolean('close')->default(false)->comment('آیا این وضعیت، تیکت را می‌بندد؟');
            $table->timestamps();

            // Indexes
            $table->index('active');
            $table->index('close');
        });

        // Insert default statuses
        DB::table('ticket_status')->insert([
            [
                'id' => 1,
                'name' => 'در انتظار پاسخ',
                'color' => 'badge bg-warning',
                'active' => true,
                'close' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 2,
                'name' => 'پاسخ داده شده',
                'color' => 'badge bg-success',
                'active' => true,
                'close' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 3,
                'name' => 'در حال بررسی',
                'color' => 'badge bg-info',
                'active' => true,
                'close' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 4,
                'name' => 'بسته شده',
                'color' => 'badge bg-secondary',
                'active' => true,
                'close' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ticket_status');
    }
};
