<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('maintenance_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained()->cascadeOnDelete();
            $table->foreignId('unit_id')->constrained()->cascadeOnDelete();
            $table->foreignId('raised_by')->constrained('users');
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('category');     // plumbing, electrical, security, cleaning, other
            $table->string('priority')->default('medium'); // low, medium, high
            $table->string('status')->default('open');
            // open, assigned, in_progress, awaiting_approval, resolved, closed
            $table->unsignedBigInteger('cost_cents')->default(0);
            $table->string('charge_to')->default('landlord'); // landlord, tenant
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('maintenance_updates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('maintenance_request_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status');
            $table->text('note')->nullable();
            $table->json('photos')->nullable();
            $table->timestamps();
        });

        // Named message_logs so it doesn't clash with Laravel's own notifications table.
        Schema::create('message_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->nullable()->constrained()->nullOnDelete();
            $table->string('to', 20);
            $table->string('channel');      // sms, whatsapp
            $table->string('template')->nullable();
            $table->text('body');
            $table->string('status')->default('queued'); // queued, sent, delivered, failed
            $table->string('provider_id')->nullable();
            $table->unsignedInteger('cost_credits')->default(0);
            $table->timestamps();
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action');       // e.g. payment.approved, reading.corrected
            $table->nullableMorphs('subject');
            $table->json('changes')->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('message_logs');
        Schema::dropIfExists('maintenance_updates');
        Schema::dropIfExists('maintenance_requests');
    }
};
