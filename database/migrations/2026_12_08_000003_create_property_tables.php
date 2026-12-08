<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('properties', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('code_prefix', 10);   // SUN -> unit codes SUN-A4
            $table->string('location')->nullable();
            $table->string('type')->default('residential'); // residential, commercial, mixed
            $table->string('photo_path')->nullable();
            $table->unsignedBigInteger('water_rate_cents')->default(0);      // per unit of water
            $table->unsignedBigInteger('water_min_charge_cents')->default(0);
            $table->string('missing_reading_rule')->default('hold'); // hold, average
            $table->string('qr_token', 32)->unique();                // property QR (asks house number)
            $table->timestamps();
            $table->unique(['account_id', 'code_prefix']);
        });

        // Caretaker assignments.
        Schema::create('property_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['property_id', 'user_id']);
        });

        Schema::create('units', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained()->cascadeOnDelete();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->string('label', 20);          // A4, Shop 2
            $table->string('code', 32);           // SUN-A4: Paybill account reference
            $table->string('type')->default('1BR'); // bedsitter, 1BR, 2BR, shop...
            $table->unsignedBigInteger('rent_cents');
            $table->unsignedBigInteger('garbage_fee_cents')->default(0);
            $table->unsignedBigInteger('deposit_cents')->default(0);
            $table->string('meter_no')->nullable();
            $table->string('status')->default('vacant'); // vacant, occupied, reserved, under_repair
            $table->string('pay_token', 32)->unique();   // house QR link, reset on move-out
            $table->timestamps();
            $table->unique(['account_id', 'code']);
        });

        Schema::create('tenants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('id_number')->nullable();
            $table->string('next_of_kin_name')->nullable();
            $table->string('next_of_kin_phone', 20)->nullable();
            $table->json('documents')->nullable(); // [{"name":"ID copy","path":"..."}]
            $table->timestamps();
            $table->unique(['account_id', 'user_id']);
        });

        Schema::create('leases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained()->cascadeOnDelete();
            $table->foreignId('unit_id')->constrained()->cascadeOnDelete();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->date('start_date');
            $table->date('end_date')->nullable();
            $table->unsignedBigInteger('rent_cents');
            $table->unsignedBigInteger('deposit_cents')->default(0);
            $table->unsignedTinyInteger('billing_day')->default(1);
            $table->unsignedInteger('opening_reading')->nullable();
            $table->unsignedTinyInteger('notice_days')->default(30);
            $table->date('notice_given_on')->nullable();
            $table->string('status')->default('active'); // active, notice, ended
            $table->timestamps();
            $table->index(['unit_id', 'status']);
        });

        Schema::create('charges', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained()->cascadeOnDelete();
            $table->foreignId('lease_id')->constrained()->cascadeOnDelete();
            $table->string('name');               // Parking, Service charge
            $table->unsignedBigInteger('amount_cents');
            $table->boolean('recurring')->default(true);
            $table->timestamps();
        });

        Schema::create('meter_readings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained()->cascadeOnDelete();
            $table->foreignId('unit_id')->constrained()->cascadeOnDelete();
            $table->string('period', 7);          // 2026-12
            $table->unsignedInteger('previous');
            $table->unsignedInteger('current');
            $table->unsignedInteger('usage');
            $table->unsignedBigInteger('rate_cents');
            $table->unsignedBigInteger('amount_cents');
            $table->string('photo_path')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status')->default('recorded'); // recorded, flagged, confirmed, billed
            $table->timestamps();
            $table->unique(['unit_id', 'period']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('meter_readings');
        Schema::dropIfExists('charges');
        Schema::dropIfExists('leases');
        Schema::dropIfExists('tenants');
        Schema::dropIfExists('units');
        Schema::dropIfExists('property_user');
        Schema::dropIfExists('properties');
    }
};
