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
        if (! Schema::hasColumn('teachers', 'created_at')) {
            Schema::table('teachers', function (Blueprint $table) {
                $table->timestamp('created_at')->nullable()->after('nip');
            });
        }

        if (! Schema::hasColumn('teachers', 'updated_at')) {
            Schema::table('teachers', function (Blueprint $table) {
                $table->timestamp('updated_at')->nullable()->after('created_at');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('teachers', 'updated_at')) {
            Schema::table('teachers', function (Blueprint $table) {
                $table->dropColumn('updated_at');
            });
        }

        if (Schema::hasColumn('teachers', 'created_at')) {
            Schema::table('teachers', function (Blueprint $table) {
                $table->dropColumn('created_at');
            });
        }
    }
};
