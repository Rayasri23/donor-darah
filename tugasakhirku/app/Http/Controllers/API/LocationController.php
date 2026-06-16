<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\RoadEdge;
use App\Models\RoadNode;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LocationController extends Controller
{
    /**
     * Search lokasi di Kendari (jalan, node, dll)
     * Menggunakan road_edges untuk nama jalan
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function searchLocations(Request $request)
    {
        $query = $request->input('q', '');
        
        if (strlen($query) < 2) {
            return response()->json([
                'status' => true,
                'message' => 'Query terlalu pendek',
                'data' => []
            ]);
        }
        
        // Keyword aliasing: map common terms to abbreviations used in labels
        $searchTerms = [$query];
        $aliases = [
            'rumah sakit' => ['RS ', 'RS.', 'RSUD', 'RSIA', 'RSU '],
            'puskesmas' => ['Puskesmas'],
            'apotek' => ['Apotek', 'Kimia Farma'],
            'klinik' => ['Klinik'],
            'universitas' => ['Universitas', 'Univ.', 'UHO', 'Unhalu'],
            'sekolah' => ['SD ', 'SMP ', 'SMA ', 'SMK ', 'Sekolah'],
        ];
        
        $queryLower = strtolower($query);
        foreach ($aliases as $keyword => $abbrevs) {
            if (str_contains($queryLower, $keyword)) {
                $searchTerms = array_merge($searchTerms, $abbrevs);
            }
        }
        
        // 1. Search POI dari road_nodes (rumah sakit, bank, hotel, taman, dll)
        $pois = DB::table('road_nodes')
            ->whereNotNull('label')
            ->where('label', '!=', '')
            ->where(function($q) use ($searchTerms) {
                foreach ($searchTerms as $term) {
                    $q->orWhere('label', 'like', "%{$term}%");
                }
            })
            ->select('label', 'latitude', 'longitude')
            ->limit(10)
            ->get();
        
        // Format POI results
        $poiSuggestions = $pois->map(function($poi, $index) {
            return [
                'id' => $index + 1,
                'name' => $poi->label,
                'address' => $poi->label . ', Kendari',
                'latitude' => (float) $poi->latitude,
                'longitude' => (float) $poi->longitude,
                'type' => 'poi'
            ];
        });
        
        // 2. Search nama jalan dari road_edges (existing)
        $remainingLimit = max(0, 10 - $poiSuggestions->count());
        $roadSuggestions = collect();
        
        if ($remainingLimit > 0) {
            $roads = DB::table('road_edges')
                ->join('road_nodes', 'road_edges.from_node_code', '=', 'road_nodes.node_code')
                ->where('road_edges.label', 'like', "%{$query}%")
                ->whereNotNull('road_edges.label')
                ->where('road_edges.label', '!=', '')
                ->whereRaw('road_edges.label NOT REGEXP \'^No\\\\.[0-9]+$\'')
                ->whereRaw('road_edges.label NOT REGEXP \'^[0-9]+$\'')
                ->whereRaw('CHAR_LENGTH(road_edges.label) >= 5')
                ->select(
                    'road_edges.label',
                    DB::raw('AVG(road_nodes.latitude) as latitude'),
                    DB::raw('AVG(road_nodes.longitude) as longitude')
                )
                ->groupBy('road_edges.label')
                ->limit($remainingLimit)
                ->get();
            
            $poiNames = $poiSuggestions->pluck('name')->map(fn($n) => strtolower($n));
            
            $roadSuggestions = $roads->filter(function($road) use ($poiNames) {
                return !$poiNames->contains(strtolower($road->label));
            })->values()->map(function($road, $index) use ($poiSuggestions) {
                return [
                    'id' => $poiSuggestions->count() + $index + 1,
                    'name' => $road->label,
                    'address' => $road->label . ', Kendari',
                    'latitude' => (float) $road->latitude,
                    'longitude' => (float) $road->longitude,
                    'type' => 'road'
                ];
            });
        }
        
        // 3. Gabungkan: POI dulu, lalu jalan
        $combined = $poiSuggestions->merge($roadSuggestions)->take(10);
        
        return response()->json([
            'status' => true,
            'message' => 'Success',
            'data' => $combined->values()
        ]);
    }
    
    /**
     * Get unique road/street names from road_edges
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function getRoadNames(Request $request)
    {
        $query = $request->input('q', '');
        
        // Get unique road names from edges
        $roads = DB::table('road_edges')
            ->join('road_nodes', 'road_edges.from_node_code', '=', 'road_nodes.node_code')
            ->whereNotNull('road_edges.label')
            ->where('road_edges.label', '!=', '')
            ->where('road_edges.label', 'like', "%{$query}%")
            ->whereRaw('CHAR_LENGTH(road_edges.label) >= 5')
            ->select(
                'road_edges.label',
                DB::raw('AVG(road_nodes.latitude) as latitude'),
                DB::raw('AVG(road_nodes.longitude) as longitude')
            )
            ->groupBy('road_edges.label')
            ->orderBy('road_edges.label')
            ->limit(20)
            ->get();
        
        // Format hasil
        $groupedRoads = $roads->map(function($road, $index) {
            return [
                'id' => $index + 1,
                'name' => $road->label,
                'address' => $road->label . ', Kendari',
                'latitude' => (float) $road->latitude,
                'longitude' => (float) $road->longitude,
                'type' => 'street'
            ];
        });
        
        return response()->json([
            'status' => true,
            'message' => 'Success',
            'data' => $groupedRoads->values()
        ]);
    }
}
