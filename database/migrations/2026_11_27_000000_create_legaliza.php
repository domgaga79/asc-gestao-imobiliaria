<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('legaliza_cases', function (Blueprint $t) {
            $t->id();
            $t->string('code', 40)->unique();
            $t->string('name');
            $t->string('municipality', 120);
            $t->foreignId('assignee_id')->constrained('users');
            $t->unsignedTinyInteger('phase')->default(0);
            $t->boolean('demo')->default(false);
            $t->timestamps();
        });
        Schema::create('legaliza_records', function (Blueprint $t) {
            $t->id();
            $t->foreignId('case_id')->constrained('legaliza_cases');
            $t->string('type', 32);
            $t->string('label');
            $t->json('data');
            $t->foreignId('actor_id')->constrained('users');
            $t->timestamps();
            $t->index(['case_id', 'type']);
        });
        Schema::create('legaliza_files', function (Blueprint $t) {
            $t->id();
            $t->foreignId('record_id')->constrained('legaliza_records');
            $t->foreignId('actor_id')->constrained('users');
            $t->string('name', 180);
            $t->string('path')->unique();
            $t->unsignedInteger('version');
            $t->timestamp('created_at');
            $t->unique(['record_id', 'name', 'version'], 'legaliza_file_version');
        });
        Schema::create('legaliza_events', function (Blueprint $t) {
            $t->id();
            $t->foreignId('case_id')->constrained('legaliza_cases');
            $t->foreignId('actor_id')->constrained('users');
            $t->string('message');
            $t->timestamp('created_at');
        });
    }

    public function down(): void
    {
        foreach (['legaliza_events', 'legaliza_files', 'legaliza_records', 'legaliza_cases'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
