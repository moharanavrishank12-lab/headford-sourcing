<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Autopilot: the teams' fixed daily work, done by the website itself.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ops_runs', function (Blueprint $table) {
            $table->id();
            $table->string('job', 60)->index();
            $table->date('run_date')->index();          // India date the run belongs to
            $table->string('status', 20);               // ok | alert | failed
            $table->string('headline', 255)->nullable();
            $table->json('data')->nullable();
            $table->timestamps();
        });
        // One-time messages (e.g. day-3 reminder to a factory) are never sent twice.
        Schema::create('ops_notices', function (Blueprint $table) {
            $table->string('key', 150)->primary();
            $table->timestamp('sent_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ops_notices');
        Schema::dropIfExists('ops_runs');
    }
};
