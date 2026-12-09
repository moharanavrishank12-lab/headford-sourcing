<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

// The AI teams now live in their own app (HeadFord Ops) with their own database, not in the website.
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('team_runs');
        Schema::dropIfExists('team_items');
        Schema::dropIfExists('team_notes');
    }

    public function down(): void
    {
    }
};
