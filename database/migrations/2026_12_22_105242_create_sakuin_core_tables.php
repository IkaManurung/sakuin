<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('wallets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('slug');
            $table->bigInteger('balance')->default(0);
            $table->timestamps();
            $table->unique(['user_id', 'slug']);
        });

        Schema::create('envelopes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('tag_slug');
            $table->enum('type', ['personal', 'organization', 'savings', 'smoother'])->default('personal');
            $table->bigInteger('allocated_amount')->default(0);
            $table->boolean('is_locked')->default(false);
            $table->bigInteger('monthly_budget')->nullable();
            $table->timestamps();
        });

        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->enum('type', ['income', 'expense']);
            $table->json('keywords')->nullable();
            $table->timestamps();
        });

        Schema::create('split_groups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('invite_token')->unique();
            $table->timestamps();
        });

        Schema::create('split_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('split_group_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('contact_wa')->nullable();
            $table->boolean('is_owner')->default(false);
            $table->timestamps();
        });

        Schema::create('split_bills', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('split_group_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('paid_by_member_id')->nullable()->constrained('split_members')->nullOnDelete();
            $table->ulid('public_token')->unique();
            $table->string('title');
            $table->bigInteger('subtotal')->default(0);
            $table->bigInteger('tax_amount')->default(0);
            $table->bigInteger('service_fee')->default(0);
            $table->bigInteger('delivery_fee')->default(0);
            $table->bigInteger('discount_amount')->default(0);
            $table->bigInteger('grand_total')->default(0);
            $table->enum('status', ['open', 'settled'])->default('open');
            $table->timestamps();
        });

        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('wallet_id')->constrained()->cascadeOnDelete();
            $table->foreignId('envelope_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('split_bill_id')->nullable()->constrained()->nullOnDelete();
            $table->enum('type', ['income', 'expense', 'transfer', 'receivable_out', 'receivable_paid']);
            $table->bigInteger('amount');
            $table->string('description');
            $table->string('raw_command')->nullable();
            $table->timestamp('transaction_date');
            $table->timestamps();
        });

        Schema::create('income_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('source_envelope_id')->constrained('envelopes')->cascadeOnDelete();
            $table->foreignId('target_envelope_id')->constrained('envelopes')->cascadeOnDelete();
            $table->string('title');
            $table->bigInteger('total_amount');
            $table->bigInteger('monthly_payout');
            $table->unsignedInteger('months_total');
            $table->unsignedInteger('months_released')->default(0);
            $table->date('next_release_date');
            $table->enum('status', ['active', 'completed'])->default('active');
            $table->timestamps();
        });

        Schema::create('split_bill_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('split_bill_id')->constrained()->cascadeOnDelete();
            $table->foreignId('split_member_id')->constrained()->cascadeOnDelete();
            $table->string('item_name');
            $table->bigInteger('base_price');
            $table->bigInteger('proportional_extra')->default(0);
            $table->bigInteger('proportional_discount')->default(0);
            $table->bigInteger('final_share');
            $table->boolean('is_paid')->default(false);
            $table->timestamp('paid_at')->nullable();
            $table->string('proof_image')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('split_bill_items');
        Schema::dropIfExists('income_schedules');
        Schema::dropIfExists('transactions');
        Schema::dropIfExists('split_bills');
        Schema::dropIfExists('split_members');
        Schema::dropIfExists('split_groups');
        Schema::dropIfExists('categories');
        Schema::dropIfExists('envelopes');
        Schema::dropIfExists('wallets');
    }
};