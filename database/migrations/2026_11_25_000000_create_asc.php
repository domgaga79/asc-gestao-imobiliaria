<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('email')->unique();
            $t->string('password');
            $t->string('role', 20);
            $t->boolean('active')->default(true);
            $t->rememberToken();
            $t->timestamps();
        });
        Schema::create('sessions', function (Blueprint $t) {
            $t->string('id')->primary();
            $t->foreignId('user_id')->nullable()->index();
            $t->string('ip_address', 45)->nullable();
            $t->text('user_agent')->nullable();
            $t->longText('payload');
            $t->integer('last_activity')->index();
        });
        Schema::create('cache', function (Blueprint $t) {
            $t->string('key')->primary();
            $t->mediumText('value');
            $t->integer('expiration');
        });
        Schema::create('cache_locks', function (Blueprint $t) {
            $t->string('key')->primary();
            $t->string('owner');
            $t->integer('expiration');
        });
        Schema::create('people', function (Blueprint $t) {
            $t->id();
            $t->string('name')->index();
            $t->string('email')->nullable()->index();
            $t->string('phone', 24)->nullable()->index();
            $t->timestamps();
        });
        Schema::create('properties', function (Blueprint $t) {
            $t->id();
            $t->string('title');
            $t->string('reference', 40)->unique();
            $t->foreignId('person_id')->constrained('people');
            $t->string('city', 100)->index();
            $t->string('district', 100);
            $t->string('address')->nullable();
            $t->string('purpose', 12);
            $t->decimal('price', 14, 2);
            $t->string('status', 25)->index();
            $t->boolean('published')->default(false);
            $t->timestamps();
        });
        Schema::create('opportunities', function (Blueprint $t) {
            $t->id();
            $t->foreignId('person_id')->constrained('people');
            $t->foreignId('property_id')->nullable()->constrained('properties');
            $t->foreignId('assignee_id')->constrained('users');
            $t->string('source', 80);
            $t->string('status', 25)->index();
            $t->string('next_action')->nullable();
            $t->date('due_on')->nullable()->index();
            $t->text('notes')->nullable();
            $t->timestamps();
        });
        Schema::create('visits', function (Blueprint $t) {
            $t->id();
            $t->foreignId('opportunity_id')->constrained('opportunities');
            $t->dateTime('starts_at')->index();
            $t->string('status', 25);
            $t->text('notes')->nullable();
            $t->timestamps();
        });
        Schema::create('proposals', function (Blueprint $t) {
            $t->id();
            $t->foreignId('opportunity_id')->constrained('opportunities');
            $t->decimal('amount', 14, 2);
            $t->text('terms');
            $t->string('status', 25);
            $t->timestamps();
        });
        Schema::create('prospects', function (Blueprint $t) {
            $t->id();
            $t->string('title');
            $t->string('city', 100)->index();
            $t->string('district', 100);
            $t->string('purpose', 12);
            $t->string('source', 80);
            $t->string('source_url', 500)->nullable();
            $t->foreignId('assignee_id')->constrained('users');
            $t->string('status', 25)->index();
            $t->string('next_action')->nullable();
            $t->text('notes')->nullable();
            $t->foreignId('property_id')->nullable()->constrained('properties');
            $t->timestamps();
        });
        Schema::create('saved_searches', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained('users');
            $t->string('name', 100);
            $t->string('city', 100)->nullable();
            $t->string('district', 100)->nullable();
            $t->string('purpose', 12)->nullable();
            $t->timestamps();
            $t->unique(['user_id', 'name']);
        });
        Schema::create('cases', function (Blueprint $t) {
            $t->id();
            $t->string('title');
            $t->foreignId('person_id')->constrained('people');
            $t->foreignId('property_id')->constrained('properties');
            $t->foreignId('assignee_id')->constrained('users');
            $t->string('status', 25)->index();
            $t->text('notes')->nullable();
            $t->timestamps();
        });
        Schema::create('tasks', function (Blueprint $t) {
            $t->id();
            $t->foreignId('case_id')->constrained('cases');
            $t->string('pillar', 24);
            $t->string('title');
            $t->foreignId('assignee_id')->constrained('users');
            $t->string('protocol', 100)->nullable();
            $t->date('due_on')->nullable()->index();
            $t->string('status', 25);
            $t->text('notes')->nullable();
            $t->timestamps();
        });
        Schema::create('documents', function (Blueprint $t) {
            $t->id();
            $t->foreignId('case_id')->nullable()->constrained('cases');
            $t->foreignId('property_id')->nullable()->constrained('properties');
            $t->foreignId('user_id')->constrained('users');
            $t->string('name', 180);
            $t->unsignedInteger('version')->default(1);
            $t->string('path')->unique();
            $t->timestamps();
        });
        Schema::create('events', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained('users');
            $t->string('module', 25);
            $t->unsignedBigInteger('record_id');
            $t->string('description');
            $t->timestamp('created_at');
            $t->index(['module', 'record_id', 'id']);
        });
    }

    public function down(): void
    {
        foreach (['events', 'documents', 'tasks', 'cases', 'saved_searches', 'prospects', 'proposals', 'visits',
            'opportunities', 'properties', 'people', 'cache_locks', 'cache', 'sessions', 'users'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
