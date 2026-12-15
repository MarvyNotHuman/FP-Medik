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
        Schema::table('cds_cases', function (Blueprint $table) {
            $table->string('doctor_diagnosis', 255)->nullable()->after('outcome');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('cds_cases', function (Blueprint $table) {
            $table->dropColumn('doctor_diagnosis');
        });
    }
};
