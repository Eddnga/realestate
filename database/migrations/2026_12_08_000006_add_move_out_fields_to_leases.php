<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('leases', function (Blueprint $table) {
            $table->unsignedInteger('closing_reading')->nullable()->after('opening_reading');
            $table->unsignedBigInteger('deposit_refund_cents')->nullable()->after('deposit_cents');
            $table->string('move_out_note')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
        });

        Schema::table('units', function (Blueprint $table) {
            $table->string('floor', 20)->nullable()->after('label');
        });
    }

    public function down(): void
    {
        Schema::table('units', fn (Blueprint $table) => $table->dropColumn('floor'));
        Schema::table('leases', function (Blueprint $table) {
            $table->dropConstrainedForeignId('created_by');
            $table->dropColumn(['closing_reading', 'deposit_refund_cents', 'move_out_note']);
        });
    }
};
