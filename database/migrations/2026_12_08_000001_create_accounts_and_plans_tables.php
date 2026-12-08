<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plans', function (Blueprint $table) {
            $table->id();
            $table->string('name');                       // Starter, Growth, Pro, Agency
            $table->string('slug')->unique();
            $table->unsignedInteger('max_units')->nullable(); // null = unlimited
            $table->unsignedBigInteger('price_cents');    // monthly price in KES cents
            $table->unsignedBigInteger('per_unit_cents')->nullable(); // Agency: price per unit
            $table->json('features')->nullable();         // e.g. {"whatsapp":true,"sender_id":false}
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('accounts', function (Blueprint $table) {
            $table->id();
            $table->string('name');                       // landlord or agency business name
            $table->foreignId('plan_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status')->default('trial');   // trial, active, grace, read_only, suspended
            $table->timestamp('trial_ends_at')->nullable();
            $table->timestamp('renews_at')->nullable();
            $table->unsignedInteger('sms_balance')->default(0); // SMS credits
            $table->unsignedBigInteger('repair_approval_limit_cents')->default(500000); // KES 5,000
            $table->string('paybill_display')->nullable();     // shown to tenants, e.g. "522 533"
            $table->timestamps();
        });

        Schema::create('subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained()->cascadeOnDelete();
            $table->foreignId('plan_id')->constrained();
            $table->date('period_start');
            $table->date('period_end');
            $table->unsignedBigInteger('amount_cents');
            $table->string('status')->default('pending'); // pending, paid, failed
            $table->string('mpesa_code')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscriptions');
        Schema::dropIfExists('accounts');
        Schema::dropIfExists('plans');
    }
};
