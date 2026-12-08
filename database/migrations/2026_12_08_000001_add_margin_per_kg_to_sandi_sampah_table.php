<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sandi_sampah', function (Blueprint $table) {
            $table->decimal('margin_per_kg', 12, 2)->default(0)->after('harga_acuan');
        });
    }

    public function down(): void
    {
        Schema::table('sandi_sampah', function (Blueprint $table) {
            $table->dropColumn('margin_per_kg');
        });
    }
};
