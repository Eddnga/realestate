<?php

namespace App\Http\Controllers;

use App\Models\Property;
use App\Services\AnalyticsService;
use App\Services\PlatformAnalyticsService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AnalyticsController extends Controller
{
    public function landlord(Request $request, AnalyticsService $analytics): View
    {
        $months = in_array($request->integer('months'), [6, 12, 24], true) ? $request->integer('months') : 12;
        $properties = Property::orderBy('name')->get(['id', 'name']);
        $property = $request->filled('property') ? $properties->firstWhere('id', $request->integer('property')) : null;

        return view('analytics.index', $analytics->build($months, $property?->id) + [
            'months' => $months,
            'properties' => $properties,
            'property' => $property,
        ]);
    }

    public function admin(Request $request, PlatformAnalyticsService $analytics): View
    {
        $months = in_array($request->integer('months'), [6, 12, 24], true) ? $request->integer('months') : 12;

        return view('analytics.platform', $analytics->build($months) + ['months' => $months]);
    }
}
