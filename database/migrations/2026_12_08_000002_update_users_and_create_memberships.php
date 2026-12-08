<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Laravel's default users table: add phone login, allow users without email or password
        // (tenants and caretakers sign in with phone + OTP).
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone', 20)->nullable()->unique()->after('name'); // stored as 2547XXXXXXXX
            $table->string('email')->nullable()->change();
            $table->string('password')->nullable()->change();
            $table->boolean('is_platform_admin')->default(false)->after('password');
            $table->timestamp('last_login_at')->nullable();
        });

        // One user can belong to many accounts, with a role in each.
        Schema::create('account_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('role');                 // landlord, caretaker, tenant
            $table->json('permissions')->nullable(); // caretaker switches: add_tenants, record_cash
            $table->timestamp('invited_at')->nullable();
            $table->timestamps();
            $table->unique(['account_id', 'user_id', 'role']);
        });

        Schema::create('otp_codes', function (Blueprint $table) {
            $table->id();
            $table->string('phone', 20)->index();
            $table->string('code_hash');
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamp('expires_at');
            $table->timestamp('used_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('otp_codes');
        Schema::dropIfExists('account_user');
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['phone', 'is_platform_admin', 'last_login_at']);
        });
    }
};
