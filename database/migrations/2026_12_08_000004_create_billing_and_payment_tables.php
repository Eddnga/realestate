<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained()->cascadeOnDelete();
            $table->foreignId('lease_id')->constrained()->cascadeOnDelete();
            $table->string('period', 7);           // 2026-12
            $table->date('due_date');
            $table->unsignedBigInteger('total_cents')->default(0);
            $table->unsignedBigInteger('balance_cents')->default(0);
            $table->string('status')->default('open'); // draft, open, partial, paid, void
            $table->timestamps();
            $table->unique(['lease_id', 'period']);
        });

        Schema::create('invoice_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained()->cascadeOnDelete();
            $table->foreignId('invoice_id')->constrained()->cascadeOnDelete();
            $table->string('type');               // rent, water, garbage, charge, penalty, arrears, adjustment
            $table->string('description');
            $table->bigInteger('amount_cents');   // signed: adjustments can be negative
            $table->foreignId('meter_reading_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained()->cascadeOnDelete();
            $table->foreignId('lease_id')->nullable()->constrained()->nullOnDelete(); // null while unmatched
            $table->unsignedBigInteger('amount_cents');
            $table->string('method');              // stk, paybill, qr_stk, cash, bank
            $table->string('mpesa_code')->nullable()->unique();
            $table->string('phone', 20)->nullable();
            $table->string('account_ref')->nullable(); // what the payer typed
            $table->string('status')->default('matched'); // matched, unmatched, pending_approval, rejected
            $table->string('matched_by')->nullable(); // unit_code, phone, manual
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('note')->nullable();
            $table->string('proof_path')->nullable();
            $table->timestamp('paid_at');
            $table->timestamps();
        });

        Schema::create('payment_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('invoice_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('amount_cents');
            $table->timestamps();
        });

        // One set of Daraja credentials per landlord account, stored encrypted (see MpesaCredential casts).
        Schema::create('mpesa_credentials', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('environment')->default('sandbox'); // sandbox, production
            $table->string('shortcode');
            $table->string('shortcode_type')->default('paybill'); // paybill, till
            $table->text('consumer_key');
            $table->text('consumer_secret');
            $table->text('passkey')->nullable();
            $table->string('callback_secret', 64);   // random token inside callback URLs
            $table->timestamp('urls_registered_at')->nullable();
            $table->timestamp('last_tested_at')->nullable();
            $table->timestamps();
        });

        Schema::create('mpesa_callbacks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type');                // stk, c2b_validation, c2b_confirmation, status
            $table->string('trans_id')->nullable()->index();
            $table->json('payload');
            $table->string('ip', 45)->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->string('error')->nullable();
            $table->timestamps();
        });

        Schema::create('stk_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained()->cascadeOnDelete();
            $table->foreignId('unit_id')->constrained()->cascadeOnDelete();
            $table->string('phone', 20);
            $table->unsignedBigInteger('amount_cents');
            $table->string('source')->default('portal'); // portal, qr
            $table->string('checkout_request_id')->nullable()->unique();
            $table->string('status')->default('sent');   // sent, paid, failed, cancelled, timeout
            $table->string('result_desc')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stk_requests');
        Schema::dropIfExists('mpesa_callbacks');
        Schema::dropIfExists('mpesa_credentials');
        Schema::dropIfExists('payment_allocations');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('invoice_items');
        Schema::dropIfExists('invoices');
    }
};
