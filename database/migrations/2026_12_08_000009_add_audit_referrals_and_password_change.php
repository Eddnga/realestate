<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // A landlord can set a caretaker's first password; they must change it when they first log in.
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('must_change_password')->default(false)->after('password');
        });

        // audit_logs was created empty in 000005; this adds the readable line shown on the audit page.
        // account_id is null for platform-level actions (admin, referrals).
        Schema::table('audit_logs', function (Blueprint $table) {
            $table->string('description')->default('')->after('action');
            $table->index(['account_id', 'created_at']);
        });

        // People who sell RentDesk and earn a share of what their landlords pay. Managed by the platform admin.
        Schema::create('referral_partners', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('phone', 15)->nullable();
            $table->string('email', 190)->nullable();
            $table->string('code', 20)->unique();         // used in rentdesk.app/register?ref=CODE
            $table->unsignedSmallInteger('rate_bps');     // share in basis points: 2000 = 20%
            $table->unsignedSmallInteger('duration_months')->nullable(); // earns for this long after signup; null = always
            $table->string('status', 10)->default('active'); // active, paused
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::table('accounts', function (Blueprint $table) {
            $table->foreignId('referral_partner_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('referred_at')->nullable();
        });

        Schema::create('referral_commissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('referral_partner_id')->constrained()->cascadeOnDelete();
            $table->foreignId('account_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subscription_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->unsignedBigInteger('base_cents');     // what the landlord paid
            $table->unsignedSmallInteger('rate_bps');     // rate at the time, so later changes don't rewrite history
            $table->unsignedBigInteger('commission_cents');
            $table->string('status', 10)->default('pending'); // pending, paid, void
            $table->timestamp('paid_at')->nullable();
            $table->string('paid_reference', 60)->nullable();
            $table->timestamps();

            $table->index(['referral_partner_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('referral_commissions');
        Schema::table('accounts', function (Blueprint $table) {
            $table->dropConstrainedForeignId('referral_partner_id');
            $table->dropColumn('referred_at');
        });
        Schema::dropIfExists('referral_partners');
        Schema::table('audit_logs', function (Blueprint $table) {
            $table->dropIndex(['account_id', 'created_at']);
            $table->dropColumn('description');
        });
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('must_change_password'));
    }
};
