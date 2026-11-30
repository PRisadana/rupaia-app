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
        Schema::table('contents', function (Blueprint $table) {
            $table->softDeletes();
            $table->timestamp('purge_at')->nullable();

            $table->index(['deleted_at', 'purge_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('contents', function (Blueprint $table) {
            $table->dropIndex(['deleted_at', 'purge_at']);
            $table->dropColumn(['deleted_at', 'purge_at']);
        });
    }
};
