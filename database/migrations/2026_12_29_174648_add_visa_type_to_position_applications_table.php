<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Optional. The apply forms offer a dropdown, but the column is a plain
     * string so the options can change in the front end without a migration.
     */
    public function up(): void
    {
        Schema::table('position_applications', function (Blueprint $table) {
            $table->string('visa_type')->nullable()->after('start_date');
        });
    }

    public function down(): void
    {
        Schema::table('position_applications', function (Blueprint $table) {
            $table->dropColumn('visa_type');
        });
    }
};
