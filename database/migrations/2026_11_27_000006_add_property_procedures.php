<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('properties', function (Blueprint $table) {
            $table->decimal('price', 14, 2)->nullable()->change();
        });

        Schema::table('cases', function (Blueprint $table) {
            $table->string('procedure', 20)->default('revisar')->after('property_id');
        });
    }

    public function down(): void
    {
        if (DB::table('properties')->where('purpose', 'interno')->exists()
            || DB::table('properties')->whereNull('price')->exists()) {
            throw new RuntimeException('Converta os imóveis internos e preencha os preços antes de reverter esta migração.');
        }

        Schema::table('cases', function (Blueprint $table) {
            $table->dropColumn('procedure');
        });

        Schema::table('properties', function (Blueprint $table) {
            $table->decimal('price', 14, 2)->nullable(false)->change();
        });
    }
};
