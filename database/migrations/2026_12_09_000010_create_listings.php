<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Public listings of empty houses, built from live RentDesk data.
 * A unit is listed only when nobody lives in it (or the tenant has given notice), so listings can't go stale.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Estates/towns people search by. The platform admin opens an area once it has enough houses.
        Schema::create('areas', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80);           // Ruaka
            $table->string('town', 80)->nullable(); // Kiambu
            $table->string('slug', 100)->unique();
            $table->boolean('is_live')->default(false);
            $table->decimal('lat', 10, 7)->nullable();
            $table->decimal('lng', 10, 7)->nullable();
            $table->timestamps();
        });

        Schema::table('properties', function (Blueprint $table) {
            $table->foreignId('area_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('lat', 10, 7)->nullable();
            $table->decimal('lng', 10, 7)->nullable();
            $table->string('directions', 300)->nullable();        // "Opposite Naivas, second gate"
            $table->string('location_mode', 12)->default('exact'); // exact | approximate (exact shared after a viewing is booked)
            $table->text('listing_description')->nullable();
            $table->json('amenities')->nullable();                // ["Borehole", "Parking", "CCTV"]
            $table->boolean('listings_enabled')->default(true);   // landlord switch
            $table->timestamp('listing_approved_at')->nullable(); // used when the admin requires approval
            $table->timestamp('admin_hidden_at')->nullable();
            $table->string('admin_hidden_reason', 300)->nullable();
        });

        Schema::table('units', function (Blueprint $table) {
            $table->string('listing_key', 12)->nullable()->unique(); // public URL: /houses/{key}
            $table->boolean('listing_enabled')->default(true);       // landlord can keep one unit off the site
            $table->timestamp('listed_since')->nullable();           // when it last became available
            $table->timestamp('admin_hidden_at')->nullable();
            $table->string('admin_hidden_reason', 300)->nullable();
            $table->timestamp('featured_until')->nullable();
        });

        // Existing units get their public key; empty ones count as listed from today.
        foreach (DB::table('units')->select('id', 'status')->get() as $u) {
            DB::table('units')->where('id', $u->id)->update([
                'listing_key' => Str::lower(Str::random(10)),
                'listed_since' => $u->status === 'vacant' ? now() : null,
            ]);
        }

        // Photos per unit type (or the property itself when unit_type_id is null).
        Schema::create('listing_photos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained()->cascadeOnDelete();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->foreignId('unit_type_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('path');
            $table->string('caption', 120)->nullable();
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });

        // "Book a viewing" from the public page
        Schema::create('listing_enquiries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained()->cascadeOnDelete();
            $table->foreignId('unit_id')->constrained()->cascadeOnDelete();
            $table->string('name', 120);
            $table->string('phone', 15);
            $table->date('preferred_date')->nullable();
            $table->string('message', 1000)->nullable();
            $table->string('status', 16)->default('new'); // new, contacted, viewing, closed
            $table->timestamp('responded_at')->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamps();
            $table->index(['account_id', 'status']);
        });

        // "Report this listing" from the public page, reviewed by the platform admin
        Schema::create('listing_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained()->cascadeOnDelete();
            $table->foreignId('unit_id')->constrained()->cascadeOnDelete();
            $table->string('reason', 30);   // taken, wrong_price, wrong_photos, wrong_location, scam, other
            $table->string('details', 1000)->nullable();
            $table->string('phone', 15)->nullable();
            $table->string('status', 12)->default('open'); // open, resolved, dismissed
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('resolved_at')->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamps();
        });

        // Setup visits: onboarding, photo shoot and map pin
        Schema::create('onboarding_visits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained()->cascadeOnDelete();
            $table->foreignId('property_id')->nullable()->constrained()->nullOnDelete();
            $table->date('scheduled_for')->nullable();
            $table->string('assigned_to', 120)->nullable();
            $table->string('status', 12)->default('requested'); // requested, scheduled, done, cancelled
            $table->boolean('setup_done')->default(false);
            $table->boolean('shoot_done')->default(false);
            $table->boolean('pin_done')->default(false);
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        // Platform-wide switches (listing approval, stale days...)
        Schema::create('platform_settings', function (Blueprint $table) {
            $table->string('key', 60)->primary();
            $table->json('value')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('platform_settings');
        Schema::dropIfExists('onboarding_visits');
        Schema::dropIfExists('listing_reports');
        Schema::dropIfExists('listing_enquiries');
        Schema::dropIfExists('listing_photos');
        Schema::table('units', function (Blueprint $table) {
            $table->dropUnique(['listing_key']);
            $table->dropColumn(['listing_key', 'listing_enabled', 'listed_since', 'admin_hidden_at', 'admin_hidden_reason', 'featured_until']);
        });
        Schema::table('properties', function (Blueprint $table) {
            $table->dropConstrainedForeignId('area_id');
            $table->dropColumn(['lat', 'lng', 'directions', 'location_mode', 'listing_description', 'amenities', 'listings_enabled', 'listing_approved_at', 'admin_hidden_at', 'admin_hidden_reason']);
        });
        Schema::dropIfExists('areas');
    }
};
