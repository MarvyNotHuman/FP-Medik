<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;


return new class extends Migration
{
    public function up(): void
    {
        Schema::table('doctors', function (Blueprint $table) {
            if (! Schema::hasColumn('doctors', 'phone')) {
                $table->string('phone', 30)->nullable();
            }
            if (! Schema::hasColumn('doctors', 'bio')) {
                $table->text('bio')->nullable();
            }
            if (! Schema::hasColumn('doctors', 'photo_path')) {
                $table->string('photo_path')->nullable();
            }
            if (! Schema::hasColumn('doctors', 'notification_preferences')) {
                $table->json('notification_preferences')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('doctors', function (Blueprint $table) {
            $dropCols = [];
            foreach (['phone', 'bio', 'photo_path', 'notification_preferences'] as $col) {
                if (Schema::hasColumn('doctors', $col)) {
                    $dropCols[] = $col;
                }
            }
            if (! empty($dropCols)) {
                $table->dropColumn($dropCols);
            }
        });
    }
};
