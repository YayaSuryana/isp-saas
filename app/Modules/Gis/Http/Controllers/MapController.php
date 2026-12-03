<?php

namespace App\Modules\Gis\Http\Controllers;

use App\Modules\Gis\Http\Requests\NearestRequest;
use App\Modules\Gis\Services\CustomerLocations;
use App\Modules\Gis\Services\GisMap;
use App\Modules\Gis\Services\OdpSearch;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

/**
 * Network GIS map (decisions GIS-A to GIS-D): ODC, ODP, and customer
 * markers, and the nearest ODP with a free port for a prospective
 * customer. The search form also works without JavaScript (?lat=&lng=).
 */
class MapController
{
    public function __construct(
        private GisMap $map,
        private OdpSearch $search,
    ) {}

    public function index(Request $request): View
    {
        $rules = new NearestRequest;
        $point = Validator::make($request->query(), $rules->rules(), $rules->messages());
        $searched = $request->has(['lat', 'lng']);

        return view('gis::index', [
            'stats' => $this->map->stats(),
            'extent' => $this->map->extent(),
            'radius' => $this->search->radius(),
            'lat' => $searched ? (string) $request->query('lat') : '',
            'lng' => $searched ? (string) $request->query('lng') : '',
            'results' => $searched && ! $point->fails() ? $this->search->nearest((float) $request->query('lat'), (float) $request->query('lng')) : null,
            'pointErrors' => $searched ? $point->errors() : null,
        ]);
    }

    public function features(Request $request): JsonResponse
    {
        $bbox = array_map('trim', explode(',', (string) $request->query('bbox')));
        $valid = count($bbox) === 4 && array_filter($bbox, fn (string $value): bool => is_numeric($value)) === $bbox;

        if (! $valid || abs((float) $bbox[1]) > 90 || abs((float) $bbox[3]) > 90) {
            return response()->json(['message' => 'bbox harus west,south,east,north dalam derajat.'], 422);
        }

        $box = array_map('floatval', $bbox);
        $box[0] = max(-180.0, $box[0]);
        $box[2] = min(180.0, $box[2]);

        return response()->json($this->map->features($box));
    }

    public function nearest(NearestRequest $request, CustomerLocations $locations): JsonResponse
    {
        $customerId = $request->integer('customer') ?: null;
        $current = $customerId === null ? null : ($locations->of($customerId)['odpId'] ?? null);
        $results = $this->search->nearest(
            (float) $request->validated('lat'),
            (float) $request->validated('lng'),
            exceptCustomerId: $customerId,
            keepOdpId: $current,
        );

        return response()->json([
            'results' => array_map(fn ($result): array => $result->toArray(), $results),
            'html' => view('gis::partials.nearest', [
                'results' => $results,
                'radius' => $this->search->radius(),
                'selectable' => $request->boolean('selectable'),
                'selected' => $request->filled('selected') ? $request->integer('selected') : null,
                'current' => $current,
            ])->render(),
        ]);
    }
}
