<?php

namespace App\Http\Controllers;

use App\Models\Area;
use App\Models\Plan;
use App\Services\ListingService;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** The public home page: what RentDesk does for landlords, plus the houses that are empty right now. */
class LandingController extends Controller
{
    public function __invoke(ListingService $listings): View
    {
        $public = $listings->publicQuery();

        // Areas with how many houses are empty in each, busiest first
        $areaCounts = (clone $public)->reorder()->select('properties.area_id', DB::raw('count(*) as n'))
            ->groupBy('properties.area_id')->pluck('n', 'properties.area_id');
        $areas = Area::where('is_live', true)->whereIn('id', $areaCounts->keys())->get()
            ->each(fn ($a) => $a->setAttribute('empty_count', (int) $areaCounts[$a->id]))
            ->sortByDesc('empty_count')->values();

        $latest = $listings->hydrate((clone $public)->orderByDesc('units.featured_until')->orderByDesc('units.listed_since')->limit(6)->get());

        return view('landing', [
            'houses' => $latest,
            'emptyCount' => (int) $areaCounts->sum(),
            'areas' => $areas,
            'plans' => Plan::where('is_active', true)->orderByRaw('price_cents = 0')->orderBy('price_cents')->get(),
        ]);
    }
}
