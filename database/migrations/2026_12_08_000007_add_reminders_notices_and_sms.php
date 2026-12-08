<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('accounts', function (Blueprint $table) {
            $table->unsignedTinyInteger('reminder_days_before')->default(3);   // 0 = off
            $table->string('reminder_days_after', 30)->default('1,7');        // days after due, comma list
            $table->string('late_fee_type')->default('none');                 // none, flat, percent
            $table->unsignedBigInteger('late_fee_value')->default(0);         // cents, or percent x100
            $table->unsignedTinyInteger('late_fee_after_days')->default(5);
            $table->timestamp('grace_ends_at')->nullable();
        });

        Schema::table('invoices', function (Blueprint $table) {
            $table->json('reminders_sent')->nullable();       // e.g. ["before","after:1"]
            $table->timestamp('late_fee_applied_at')->nullable();
        });

        Schema::table('message_logs', function (Blueprint $table) {
            $table->unsignedTinyInteger('segments')->default(1);
            $table->string('error')->nullable();
        });

        Schema::create('notices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sent_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('audience');                 // all, property, owing
            $table->foreignId('property_id')->nullable()->constrained()->nullOnDelete();
            $table->text('body');
            $table->unsignedInteger('recipients')->default(0);
            $table->unsignedInteger('sent')->default(0);
            $table->unsignedInteger('credits')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notices');
        Schema::table('message_logs', fn (Blueprint $t) => $t->dropColumn(['segments', 'error']));
        Schema::table('invoices', fn (Blueprint $t) => $t->dropColumn(['reminders_sent', 'late_fee_applied_at']));
        Schema::table('accounts', fn (Blueprint $t) => $t->dropColumn([
            'reminder_days_before', 'reminder_days_after', 'late_fee_type', 'late_fee_value', 'late_fee_after_days', 'grace_ends_at',
        ]));
    }
};
