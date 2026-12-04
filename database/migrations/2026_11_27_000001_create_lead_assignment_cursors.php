<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lead_assignment_cursors', function (Blueprint $table) {
            $table->string('channel', 32)->primary();
            $table->unsignedBigInteger('last_user_id')->nullable();
            $table->timestamps();
        });

        $now = now();
        DB::table('lead_assignment_cursors')->insert([
            ['channel' => 'opportunities', 'last_user_id' => null, 'created_at' => $now, 'updated_at' => $now],
            ['channel' => 'prospects', 'last_user_id' => null, 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('lead_assignment_cursors');
    }
};
