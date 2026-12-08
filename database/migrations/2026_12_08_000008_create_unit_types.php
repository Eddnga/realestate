<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Each property has its own kinds of units (Bedsitter, 1 Bedroom, 2 Bedroom, Shop...) with their prices.
        Schema::create('unit_types', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained()->cascadeOnDelete();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->string('name', 60);
            $table->unsignedBigInteger('rent_cents');
            $table->unsignedBigInteger('garbage_fee_cents')->default(0);
            $table->unsignedBigInteger('deposit_cents')->default(0);
            $table->string('description')->nullable();
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
            $table->unique(['property_id', 'name']);
        });

        Schema::table('units', function (Blueprint $table) {
            $table->foreignId('unit_type_id')->nullable()->after('property_id')->constrained()->nullOnDelete();
        });

        // Existing units: make a type for each kind already in use, priced at what most of those units charge.
        $groups = DB::table('units')->select('account_id', 'property_id', 'type')->distinct()->get();
        foreach ($groups as $i => $g) {
            $units = DB::table('units')->where('property_id', $g->property_id)->where('type', $g->type)->get();
            $mode = fn (string $col) => (int) $units->countBy($col)->sortDesc()->keys()->first();

            $typeId = DB::table('unit_types')->insertGetId([
                'account_id' => $g->account_id, 'property_id' => $g->property_id, 'name' => $g->type ?: 'Unit',
                'rent_cents' => $mode('rent_cents'), 'garbage_fee_cents' => $mode('garbage_fee_cents'),
                'deposit_cents' => $mode('deposit_cents'), 'sort' => $i, 'created_at' => now(), 'updated_at' => now(),
            ]);
            DB::table('units')->where('property_id', $g->property_id)->where('type', $g->type)->update(['unit_type_id' => $typeId]);
        }
    }

    public function down(): void
    {
        Schema::table('units', fn (Blueprint $table) => $table->dropConstrainedForeignId('unit_type_id'));
        Schema::dropIfExists('unit_types');
    }
};
