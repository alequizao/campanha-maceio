<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\City;
use App\Models\Section;
use App\Models\State;
use App\Models\Zone;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class GeographyController extends Controller
{
    public function states()
    {
        return Cache::remember('api.states', 3600,
            fn() => State::orderBy('name')->get(['id','uf','name','region']));
    }

    public function showState(int $id)
    {
        return response()->json(State::findOrFail($id));
    }

    public function cities(Request $r)
    {
        $q = City::query()->select(['id','state_id','tse_code','name','is_capital']);
        if ($state = $r->integer('state_id')) $q->where('state_id', $state);
        if ($search = trim((string) $r->input('q', ''))) {
            $q->where('name', 'like', '%'.$search.'%');
        }
        return response()->json($q->orderBy('name')->paginate($r->integer('per_page', 50)));
    }

    public function showCity(int $id)
    {
        $c = City::with('state:id,uf,name')->findOrFail($id);
        return response()->json($c);
    }

    public function zones(Request $r)
    {
        $q = Zone::query();
        if ($city = $r->integer('city_id')) $q->where('city_id', $city);
        return response()->json($q->orderBy('number')->paginate($r->integer('per_page', 50)));
    }

    public function sections(Request $r)
    {
        $q = Section::query();
        if ($zone = $r->integer('zone_id')) $q->where('zone_id', $zone);
        return response()->json($q->orderBy('number')->paginate($r->integer('per_page', 100)));
    }

    public function showSection(int $id)
    {
        return response()->json(Section::with(['zone.city.state','pollingPlace','ballotBoxes'])->findOrFail($id));
    }
}
