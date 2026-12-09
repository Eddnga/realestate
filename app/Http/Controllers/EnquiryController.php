<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\ListingEnquiry;
use App\Models\Unit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Viewing requests from the public listing pages. Landlords see all; caretakers see their properties. */
class EnquiryController extends Controller
{
    public function index(Request $request): View
    {
        $propertyIds = $request->user()->visiblePropertyIds(app(\App\Support\CurrentAccount::class)->role());
        $status = $request->query('status', 'open');

        $enquiries = ListingEnquiry::with('unit.property', 'unit.unitType')
            ->whereIn('unit_id', Unit::when($propertyIds !== null, fn ($q) => $q->whereIn('property_id', $propertyIds))->select('id'))
            ->when($status === 'open', fn ($q) => $q->whereIn('status', ['new', 'contacted', 'viewing']))
            ->when(in_array($status, array_keys(ListingEnquiry::STATUSES), true), fn ($q) => $q->where('status', $status))
            ->latest()->paginate(30)->withQueryString();

        return view('listings.enquiries', ['enquiries' => $enquiries, 'status' => $status]);
    }

    public function update(Request $request, int $enquiry): RedirectResponse
    {
        $propertyIds = $request->user()->visiblePropertyIds(app(\App\Support\CurrentAccount::class)->role());
        $e = ListingEnquiry::whereIn('unit_id', Unit::when($propertyIds !== null, fn ($q) => $q->whereIn('property_id', $propertyIds))->select('id'))->findOrFail($enquiry);
        $data = $request->validate(['status' => ['required', Rule::in(array_keys(ListingEnquiry::STATUSES))]]);

        $e->update($data + ['responded_at' => $e->responded_at ?? ($data['status'] !== 'new' ? now() : null)]);

        return back()->with('status', "Marked {$e->name}'s request as ".strtolower(ListingEnquiry::STATUSES[$data['status']]).'.');
    }
}
