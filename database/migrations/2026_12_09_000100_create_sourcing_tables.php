<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('short_description')->nullable();
            $table->string('hts_hint', 120)->nullable();                 // e.g. "4202.31 - wallets, leather"
            $table->decimal('us_mfn_rate', 5, 2)->default(0);            // US base duty %, starting estimate
            $table->decimal('china_list_rate', 5, 2)->default(0);        // old China Section 301 list %, for comparison
            $table->string('compliance', 20)->default('standard');       // standard | labeling | restricted
            $table->text('compliance_note')->nullable();
            $table->string('seo_title', 70)->nullable();
            $table->string('seo_description', 170)->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('suppliers', function (Blueprint $table) {
            $table->id();
            $table->string('name');                                      // real company name: admin only
            $table->string('public_alias', 120)->nullable();             // what buyers see, e.g. "Leather goods factory, Agra"
            $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $table->string('country', 60)->default('India');
            $table->string('state', 60)->nullable();
            $table->string('city')->nullable();
            $table->text('products')->nullable();
            $table->text('about')->nullable();
            $table->string('moq')->nullable();
            $table->unsignedSmallInteger('years_in_business')->nullable();
            $table->unsignedInteger('workers')->nullable();
            $table->string('gstin', 20)->nullable();
            $table->string('iec', 20)->nullable();
            $table->string('docs_status', 20)->default('pending');       // pending | verified | rejected
            $table->unsignedTinyInteger('field_score')->nullable();      // 0-10 from the physical team visit
            $table->date('visited_on')->nullable();
            $table->boolean('is_verified')->default(false);
            $table->boolean('is_public')->default(false);
            $table->string('approval', 20)->default('pending');          // pending | approved | rejected
            $table->text('internal_notes')->nullable();
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreign('supplier_id')->references('id')->on('suppliers')->nullOnDelete();
        });

        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('supplier_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->decimal('price_usd_min', 12, 4)->nullable();
            $table->decimal('price_usd_max', 12, 4)->nullable();
            $table->unsignedInteger('moq')->nullable();
            $table->string('unit', 20)->default('pcs');
            $table->string('image_path')->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('flagged')->default(false);                  // contact details found in text
            $table->timestamps();
        });

        Schema::create('rfqs', function (Blueprint $table) {
            $table->id();
            $table->string('reference')->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->string('product_name');
            $table->text('description');
            $table->unsignedInteger('quantity');
            $table->string('unit', 20)->default('pcs');
            $table->decimal('target_price_usd', 12, 2)->nullable();      // target landed price per unit
            $table->string('reference_link')->nullable();
            $table->string('image_path')->nullable();
            $table->string('ship_to_state', 60)->nullable();
            $table->date('needed_by')->nullable();
            $table->string('status', 20)->default('new');                // new | sourcing | quoted | accepted | closed | cancelled
            $table->text('admin_note')->nullable();
            $table->timestamps();
        });

        Schema::create('quotes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rfq_id')->constrained()->cascadeOnDelete();
            $table->foreignId('supplier_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('option_label')->default('Option A');
            $table->string('price_currency', 3)->default('USD');        // what the factory quoted in
            $table->decimal('price_original', 14, 4)->nullable();
            $table->decimal('unit_price_usd', 12, 4);                    // FOB per unit, USD
            $table->unsignedInteger('moq')->nullable();
            $table->unsignedSmallInteger('lead_time_days')->nullable();
            $table->decimal('sample_cost_usd', 10, 2)->nullable();
            $table->decimal('landed_cost_per_unit_usd', 12, 2)->nullable();
            $table->decimal('service_fee_usd', 12, 2)->nullable();
            $table->text('notes')->nullable();
            $table->boolean('flagged')->default(false);                  // contact details found in notes
            $table->string('status', 20)->default('sent');               // pending_review | sent | accepted | rejected
            $table->timestamps();
        });

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number')->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('rfq_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('quote_id')->nullable()->constrained()->nullOnDelete();
            $table->string('product_name');
            $table->unsignedInteger('quantity');
            $table->decimal('fob_total_usd', 14, 2)->nullable();
            $table->decimal('estimated_landed_total_usd', 14, 2)->nullable();
            $table->decimal('service_fee_usd', 12, 2)->nullable();
            $table->string('fee_status', 20)->default('unpaid');         // unpaid | half | paid
            $table->string('status', 30)->default('confirmed');
            $table->string('inspection_result', 10)->nullable();         // pass | fail
            $table->string('shipping_mode', 10)->nullable();             // sea | air
            $table->string('tracking_ref')->nullable();
            $table->date('eta')->nullable();
            $table->timestamp('last_update_at')->nullable();             // last message to buyer
            $table->timestamps();
        });

        Schema::create('order_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('status', 30);
            $table->text('note')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        Schema::create('enquiries', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('company')->nullable();
            $table->string('email');
            $table->string('phone', 30)->nullable();
            $table->text('message');
            $table->string('source', 30)->default('contact');
            $table->boolean('is_handled')->default(false);
            $table->timestamps();
        });

        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action', 60);
            $table->string('details', 500)->nullable();
            $table->string('ip', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['action', 'created_at']);
        });
    }

    public function down(): void
    {
        foreach (['activity_logs', 'enquiries', 'settings', 'order_events', 'orders', 'quotes', 'rfqs', 'products'] as $t) {
            Schema::dropIfExists($t);
        }
        Schema::table('users', fn (Blueprint $t) => $t->dropForeign(['supplier_id']));
        Schema::dropIfExists('suppliers');
        Schema::dropIfExists('categories');
    }
};
