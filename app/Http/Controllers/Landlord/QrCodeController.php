<?php

namespace App\Http\Controllers\Landlord;

use App\Http\Controllers\Controller;
use App\Models\Property;
use App\Models\Unit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

/** QR codes for paying rent: one per property (asks the house number) and one per house. */
class QrCodeController extends Controller
{
    public function index(Request $request): View
    {
        $properties = Property::with(['units' => fn ($q) => $q->with('activeLease')->orderBy('code')])->orderBy('name')->get();
        $selected = $properties->firstWhere('id', $request->integer('property')) ?? $properties->first();

        return view('qr.index', compact('properties', 'selected'));
    }

    /** A sheet of stickers to print: the property QR plus one per house. */
    public function print(int $property): View
    {
        $property = Property::with(['units' => fn ($q) => $q->orderBy('code')])->findOrFail($property);

        return view('qr.print', ['property' => $property, 'account' => app(\App\Support\CurrentAccount::class)->account()]);
    }

    /** New link for one house (e.g. a sticker was misused); the old QR stops working. */
    public function resetUnit(int $unit): RedirectResponse
    {
        $unit = Unit::findOrFail($unit);
        $unit->resetPayToken();

        return back()->with('status', "New QR for {$unit->code}. Print and replace its sticker; the old one no longer works.");
    }

    public function resetProperty(int $property): RedirectResponse
    {
        $property = Property::findOrFail($property);
        $property->forceFill(['qr_token' => Str::random(16)])->save();

        return back()->with('status', "New property QR for {$property->name}. Replace the sticker at the gate.");
    }
}
