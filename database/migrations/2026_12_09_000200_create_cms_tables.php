<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One row per edited text. Missing key = the built-in default is used.
        Schema::create('content_blocks', function (Blueprint $table) {
            $table->string('key', 120)->primary();
            $table->longText('value')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // Every save keeps the previous value, so any mistake can be undone.
        Schema::create('content_revisions', function (Blueprint $table) {
            $table->id();
            $table->string('key', 120)->index();
            $table->longText('value')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('faqs', function (Blueprint $table) {
            $table->id();
            $table->string('page', 40)->default('home');
            $table->string('question', 300);
            $table->text('answer');
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('posts', function (Blueprint $table) {
            $table->id();
            $table->string('type', 10)->default('post');           // post (blog) | page (custom page)
            $table->string('title');
            $table->string('slug', 160)->unique();
            $table->string('excerpt', 400)->nullable();
            $table->longText('body')->nullable();                  // markdown
            $table->string('cover_image')->nullable();
            $table->string('meta_title', 70)->nullable();
            $table->string('meta_description', 170)->nullable();
            $table->string('status', 12)->default('draft');        // draft | published
            $table->timestamp('published_at')->nullable();
            $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('media', function (Blueprint $table) {
            $table->id();
            $table->string('path');
            $table->string('original_name')->nullable();
            $table->string('alt')->nullable();
            $table->unsignedInteger('width')->nullable();
            $table->unsignedInteger('height')->nullable();
            $table->unsignedInteger('size')->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('menu_links', function (Blueprint $table) {
            $table->id();
            $table->string('location', 20);                        // header | footer_brands | footer_company
            $table->string('label', 60);
            $table->string('url', 300);
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->boolean('new_tab')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['menu_links', 'media', 'posts', 'faqs', 'content_revisions', 'content_blocks'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
