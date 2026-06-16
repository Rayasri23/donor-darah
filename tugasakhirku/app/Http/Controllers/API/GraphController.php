<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Services\DijkstraService;
use App\Models\RoadNode;
use App\Models\RoadEdge;

class GraphController extends Controller
{
    /**
     * Simplify coordinates using Douglas-Peucker algorithm.
     * Preserves road shape (turns/curves) much better than step-based sampling.
     * $tolerance in degrees (~0.00005 ≈ 5 meters)
     * 
     * SEMENTARA DINONAKTIFKAN untuk debugging routing.
     * Jika rute tanpa simplification sudah benar mengikuti jalan,
     * maka masalahnya ada di Douglas-Peucker.
     */
    private function simplifyCoordinates(array $coordinates, int $maxPoints = 200): array
    {
        return $coordinates;
    }

    /**
     * Decode Google Encoded Polyline (OSRM format) menjadi array [lat, lng]
     */
    private function decodePolyline(string $encoded): array
    {
        $points = [];
        $index = 0;
        $len = strlen($encoded);
        $lat = 0;
        $lng = 0;

        while ($index < $len) {
            // Decode latitude
            $shift = 0;
            $result = 0;
            do {
                $b = ord($encoded[$index++]) - 63;
                $result |= ($b & 0x1f) << $shift;
                $shift += 5;
            } while ($b >= 0x20);
            $dlat = (($result & 1) ? ~($result >> 1) : ($result >> 1));
            $lat += $dlat;

            // Decode longitude
            $shift = 0;
            $result = 0;
            do {
                $b = ord($encoded[$index++]) - 63;
                $result |= ($b & 0x1f) << $shift;
                $shift += 5;
            } while ($b >= 0x20);
            $dlng = (($result & 1) ? ~($result >> 1) : ($result >> 1));
            $lng += $dlng;

            $points[] = [
                'lat' => $lat / 1e5,
                'lng' => $lng / 1e5
            ];
        }

        return $points;
    }

    /**
     * Ambil rute dari OSRM Public API dengan polyline lengkap.
     * Mengembalikan [coordinates, distance_m, eta_minutes] atau null jika gagal.
     */
    private function getOsrmRoute(float $startLat, float $startLng, float $endLat, float $endLng): ?array
    {
        try {
            $osrmUrl = "http://router.project-osrm.org/route/v1/driving/{$startLng},{$startLat};{$endLng},{$endLat}?overview=full&geometries=polyline";
            $osrmResponse = \Illuminate\Support\Facades\Http::timeout(5)->get($osrmUrl);

            if ($osrmResponse->successful()) {
                $osrmData = $osrmResponse->json();
                if (isset($osrmData['routes'][0])) {
                    $route = $osrmData['routes'][0];
                    $encodedPolyline = $route['geometry'];
                    $coordinates = $this->decodePolyline($encodedPolyline);
                    $distanceM = $route['distance'];
                    $durationSec = $route['duration'];
                    $etaMinutes = max(1, (int) round($durationSec / 60));

                    \Log::info('OSRM route fetched', [
                        'coordinates_count' => count($coordinates),
                        'distance_m' => $distanceM,
                        'eta_minutes' => $etaMinutes
                    ]);

                    return [
                        'coordinates' => $coordinates,
                        'distance_m' => $distanceM,
                        'eta_minutes' => $etaMinutes
                    ];
                }
            }
        } catch (\Exception $e) {
            \Log::warning('OSRM route fetch failed', ['error' => $e->getMessage()]);
        }

        return null;
    }

    private function douglasPeucker(array $points, float $tolerance): array
    {
        $count = count($points);
        if ($count <= 2) return $points;

        $first = $points[0];
        $last  = $points[$count - 1];

        $maxDist = 0;
        $maxIdx  = 0;

        for ($i = 1; $i < $count - 1; $i++) {
            $dist = $this->perpendicularDistanceDeg(
                $points[$i]['lat'], $points[$i]['lng'],
                $first['lat'], $first['lng'],
                $last['lat'], $last['lng']
            );
            if ($dist > $maxDist) {
                $maxDist = $dist;
                $maxIdx = $i;
            }
        }

        if ($maxDist > $tolerance) {
            $left  = $this->douglasPeucker(array_slice($points, 0, $maxIdx + 1), $tolerance);
            $right = $this->douglasPeucker(array_slice($points, $maxIdx), $tolerance);
            array_pop($left);
            return array_merge($left, $right);
        } else {
            return [$first, $last];
        }
    }

    private function perpendicularDistanceDeg($pLat, $pLng, $aLat, $aLng, $bLat, $bLng): float
    {
        $abLat = $bLat - $aLat;
        $abLng = $bLng - $aLng;
        $ab2 = $abLat*$abLat + $abLng*$abLng;
        if ($ab2 < 1e-14) return sqrt(($pLat-$aLat)**2 + ($pLng-$aLng)**2);

        $t = max(0, min(1, (($pLat-$aLat)*$abLat + ($pLng-$aLng)*$abLng) / $ab2));
        $projLat = $aLat + $t * $abLat;
        $projLng = $aLng + $t * $abLng;
        return sqrt(($pLat-$projLat)**2 + ($pLng-$projLng)**2);
    }

    /**
     * Haversine distance in meters
     */
    private function haversineMeters($lat1, $lng1, $lat2, $lng2): float
    {
        $R = 6371000;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat/2)**2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng/2)**2;
        return 2 * $R * atan2(sqrt($a), sqrt(1-$a));
    }

    /**
     * Perpendicular distance from point P to line segment AB (in meters)
     */
    private function pointToSegmentDistance($pLat, $pLng, $aLat, $aLng, $bLat, $bLng): float
    {
        $dAB = $this->haversineMeters($aLat, $aLng, $bLat, $bLng);
        if ($dAB < 0.01) return $this->haversineMeters($pLat, $pLng, $aLat, $aLng);

        $abLat = $bLat - $aLat;
        $abLng = $bLng - $aLng;
        $apLat = $pLat - $aLat;
        $apLng = $pLng - $aLng;

        $t = ($apLat * $abLat + $apLng * $abLng) / ($abLat * $abLat + $abLng * $abLng);
        $t = max(0, min(1, $t));

        $projLat = $aLat + $t * $abLat;
        $projLng = $aLng + $t * $abLng;

        return $this->haversineMeters($pLat, $pLng, $projLat, $projLng);
    }

    /**
     * Hitung titik proyeksi dari point P ke segment AB.
     * Mengembalikan [lat, lng, distance_m] — titik pada jalan yang paling dekat ke P.
     * Digunakan untuk virtual node projection.
     */
    private function pointToSegmentProjection($pLat, $pLng, $aLat, $aLng, $bLat, $bLng): array
    {
        $dAB = $this->haversineMeters($aLat, $aLng, $bLat, $bLng);
        if ($dAB < 0.01) {
            return ['lat' => $aLat, 'lng' => $aLng, 'dist' => $this->haversineMeters($pLat, $pLng, $aLat, $aLng)];
        }

        $abLat = $bLat - $aLat;
        $abLng = $bLng - $aLng;
        $apLat = $pLat - $aLat;
        $apLng = $pLng - $aLng;

        $t = ($apLat * $abLat + $apLng * $abLng) / ($abLat * $abLat + $abLng * $abLng);
        $t = max(0, min(1, $t));

        $projLat = $aLat + $t * $abLat;
        $projLng = $aLng + $t * $abLng;
        $dist = $this->haversineMeters($pLat, $pLng, $projLat, $projLng);

        return ['lat' => $projLat, 'lng' => $projLng, 'dist' => $dist];
    }

    /**
     * Edge-projection map matching: find the nearest road edge to a GPS point
     * and return the best endpoint node code.
     * Much more accurate than nearest-node matching.
     */
    private function findNearestEdge($lat, $lng, array $nodeMap, array $edges, float $maxDistM = 500): ?array
    {
        $bestDist = INF;
        $bestNode = null;

        foreach ($edges as $edge) {
            $fromCode = $edge['from_node_code'];
            $toCode   = $edge['to_node_code'];
            if (!isset($nodeMap[$fromCode]) || !isset($nodeMap[$toCode])) continue;

            $fromNode = $nodeMap[$fromCode];
            $toNode   = $nodeMap[$toCode];

            // Quick bounding-box filter
            $minLat = min($fromNode['lat'], $toNode['lat']) - 0.005;
            $maxLat = max($fromNode['lat'], $toNode['lat']) + 0.005;
            $minLng = min($fromNode['lng'], $toNode['lng']) - 0.005;
            $maxLng = max($fromNode['lng'], $toNode['lng']) + 0.005;
            if ($lat < $minLat || $lat > $maxLat || $lng < $minLng || $lng > $maxLng) continue;

            $dist = $this->pointToSegmentDistance(
                $lat, $lng,
                $fromNode['lat'], $fromNode['lng'],
                $toNode['lat'], $toNode['lng']
            );

            if ($dist < $bestDist) {
                $bestDist = $dist;
                $distFrom = $this->haversineMeters($lat, $lng, $fromNode['lat'], $fromNode['lng']);
                $distTo   = $this->haversineMeters($lat, $lng, $toNode['lat'], $toNode['lng']);
                $bestNode = $distFrom <= $distTo ? $fromCode : $toCode;
            }
        }

        if ($bestDist > $maxDistM) return null;

        return [
            'node_code' => $bestNode,
            'distance'  => $bestDist,
        ];
    }

    /**
     * Build node coordinate map for edge-projection matching
     */
    private function buildNodeMap(array $graph): array
    {
        $nodeMap = [];
        $allCodes = array_keys($graph);
        $chunks = array_chunk($allCodes, 5000);
        foreach ($chunks as $chunk) {
            $rows = RoadNode::whereIn('node_code', $chunk)
                ->select('node_code', 'latitude', 'longitude')
                ->get();
            foreach ($rows as $r) {
                $nodeMap[$r->node_code] = ['lat' => (float)$r->latitude, 'lng' => (float)$r->longitude];
            }
        }
        return $nodeMap;
    }
    /**
     * Load edges from CSV file WITH geometry for accurate route visualization
     * Priority: CSV (has geometry) > Cache > Database
     */
    private function loadEdges(): array
    {
        $cacheFile = storage_path('app/graph_edges_cache.dat');

        // Try multiple possible paths for the CSV file with geometry
        $possiblePaths = [
            storage_path('app/import/edges_kendari.csv'),
            base_path('storage/app/import/edges_kendari.csv'),
            base_path('../tugasakhirku/storage/app/import/edges_kendari.csv'),
            __DIR__ . '/../../../storage/app/import/edges_kendari.csv',
            'C:/xampp/htdocs/tugasakhirku/storage/app/import/edges_kendari.csv',
            'C:/xampp/htdocs/tugas-akhir-ku/storage/app/import/edges_kendari.csv',
        ];

        $csvFileWithGeom = null;
        foreach ($possiblePaths as $path) {
            if (file_exists($path)) {
                $csvFileWithGeom = $path;
                \Log::info('Found CSV with geometry at: ' . $path);
                break;
            }
        }

        // Strategy 1: Load from CSV file that HAS geometry (BEST)
        if ($csvFileWithGeom && file_exists($csvFileWithGeom)) {
            $edges = [];
            $handle = fopen($csvFileWithGeom, 'r');
            $headers = fgetcsv($handle);

            $geomIdx = array_search('geometry', $headers);
            if ($geomIdx === false) $geomIdx = array_search('geometry_json', $headers); // fallback
            $fromIdx = array_search('from_node_code', $headers);
            $toIdx = array_search('to_node_code', $headers);
            $lenIdx = array_search('length_m', $headers);
            $oneWayIdx = array_search('one_way', $headers);
            $weightIdx = array_search('weight', $headers);
            $highwayIdx = array_search('clean_highway', $headers);

            while (($row = fgetcsv($handle)) !== false) {
                $edge = [
                    'from_node_code' => $row[$fromIdx],
                    'to_node_code' => $row[$toIdx],
                    'length_m' => (float)$row[$lenIdx],
                    'one_way' => $row[$oneWayIdx] === 'True' || $row[$oneWayIdx] === 'true' || $row[$oneWayIdx] === '1',
                    'weight' => (float)$row[$weightIdx],
                    'label' => $highwayIdx !== false ? $row[$highwayIdx] : 'unknown',
                    'geometry' => ($geomIdx !== false && isset($row[$geomIdx])) ? $row[$geomIdx] : '[]'
                ];
                $edges[] = $edge;
            }
            fclose($handle);

            // Cache this for faster loading next time
            file_put_contents($cacheFile, serialize($edges));
            \Log::info('Edges loaded from CSV with geometry', ['count' => count($edges)]);
            return $edges;
        }

        // Strategy 2: Use cache file if exists AND CSV hasn't changed
        if (file_exists($cacheFile) && (time() - filemtime($cacheFile)) < 86400) {
            // Invalidate cache if CSV is newer than cache
            $cacheStale = false;
            if ($csvFileWithGeom && file_exists($csvFileWithGeom)) {
                $cacheStale = filemtime($csvFileWithGeom) > filemtime($cacheFile);
            }
            if (!$cacheStale) {
                $cached = file_get_contents($cacheFile);
                $edges = unserialize($cached);
                if ($edges !== false) {
                    \Log::info('Edges loaded from cache', ['count' => count($edges)]);
                    return $edges;
                }
            } else {
                \Log::info('Cache invalidated: CSV is newer than cache file');
            }
        }

        // Strategy 3: Load from database (fallback)
        $edges = \Illuminate\Support\Facades\DB::table('road_edges')
            ->select(
                'from_node_code',
                'to_node_code',
                'weight',
                'one_way',
                'highway_type as label',
                'geometry'
            )->get()
            ->map(function ($item) {
                return (array) $item;
            })->toArray();

        file_put_contents($cacheFile, serialize($edges));
        \Log::info('Edges loaded from DB and cached', ['count' => count($edges)]);

        return $edges;
    }

    /**
     * Build adjacency list dari edges (sekali build, dipakai Dijkstra)
     */
    private function buildGraph(array $edges): array
    {
        $graph = [];
        $filteredCount = 0;
        foreach ($edges as $edge) {
            $from = $edge['from_node_code'];
            $to   = $edge['to_node_code'];
            $w    = (float) $edge['weight'];

            // FIX 1: Skip jalan non-motorized (pejalan kaki, sepeda, trotoar)
            // Jalan ini tidak bisa dilalui kendaraan dan menyebabkan
            // Dijkstra memilih jalur yang secara fisik tidak bisa dilewati mobil.
            $label = strtolower($edge['label'] ?? '');
            if (in_array($label, ['path', 'footway', 'pedestrian', 'track', 'steps', 'cycleway'])) {
                $filteredCount++;
                continue;
            }

            // FIX 2: Gunakan bobot jarak murni (meter) tanpa multiplier.
            $graph[$from][$to] = $w;

            if (!$edge['one_way']) {
                $graph[$to][$from] = $w;
            }
        }
        \Log::info('Graph built', ['edges_included' => count($edges) - $filteredCount, 'edges_filtered_non_motorized' => $filteredCount]);
        return $graph;
    }

    /**
     * @deprecated Tidak lagi digunakan di buildGraph().
     * Multiplier menyebabkan Dijkstra memilih 'cost terendah' bukan 'jarak terpendek',
     * dan distance_m yang dilaporkan ke Android menjadi tidak akurat.
     * Dipertahankan untuk referensi jika di masa depan dibutuhkan sistem dual-weight.
     */
    private function getRoadMultiplier(string $label): float
    {
        if (in_array($label, ['trunk', 'trunk_link'])) return 0.3;
        if (in_array($label, ['primary', 'primary_link'])) return 0.4;
        if (in_array($label, ['secondary', 'secondary_link'])) return 0.5;
        if (in_array($label, ['tertiary', 'tertiary_link'])) return 0.6;
        if (in_array($label, ['residential'])) return 1.0;
        if (in_array($label, ['living_street'])) return 1.2;
        if (in_array($label, ['service', 'unclassified'])) return 2.0;
        if (in_array($label, ['path', 'track', 'footway', 'pedestrian'])) return 5.0;
        return 1.0;
    }

    /**
     * Cari node jalan terbaik dari koordinat GPS menggunakan EDGE PROJECTION.
     * 
     * Pendekatan ini lebih akurat daripada nearest-node karena mencari
     * GARIS JALAN (edge) terdekat, bukan titik (node) terdekat.
     * 
     * Algoritma:
     * 1. Ambil 15 node terdekat sebagai "area pencarian"
     * 2. Load semua edge yang menghubungkan node-node tersebut
     * 3. Untuk setiap edge, hitung jarak tegak lurus (perpendicular) dari
     *    titik GPS ke garis jalan → ini adalah jarak sebenarnya ke jalan
     * 4. Skor setiap edge berdasarkan:
     *    - Jarak tegak lurus ke garis jalan (semakin dekat = semakin baik)
     *    - Panjang edge (edge panjang = jalan utama, edge pendek = jalan internal)
     *    - Degree endpoint (persimpangan lebih baik daripada jalan buntu)
     * 5. Dari edge terbaik, pilih endpoint terdekat sebagai tujuan Dijkstra
     * 
     * Teknik ini adalah standar industri (dipakai Google Maps, OSRM, Valhalla).
     */
    private function findBestRoadNode(float $lat, float $lng, float $maxDistM = 500): ?object
    {
        \Log::info('findBestRoadNode called', ['lat' => $lat, 'lng' => $lng, 'maxDistM' => $maxDistM]);

        // Step 1: Ambil 50 node terdekat sebagai area pencarian
        // (50 node cukup untuk menjangkau jalan utama di luar area luas seperti sekolah/gedung)
        $nearbyNodes = \DB::table('road_nodes')
            ->select('node_code', 'latitude', 'longitude', \DB::raw("
                (6371000 * acos(
                    LEAST(1, GREATEST(-1,
                        cos(radians({$lat})) *
                        cos(radians(latitude)) *
                        cos(radians(longitude) - radians({$lng})) +
                        sin(radians({$lat})) *
                        sin(radians(latitude))
                    ))
                )) AS distance
            "))
            ->having('distance', '<=', $maxDistM)
            ->orderBy('distance')
            ->limit(50)
            ->get();

        if ($nearbyNodes->isEmpty()) {
            // Fallback: ambil node paling dekat tanpa batas jarak
            return \DB::table('road_nodes')
                ->select('node_code', 'latitude', 'longitude', \DB::raw("
                    (6371000 * acos(
                        LEAST(1, GREATEST(-1,
                            cos(radians({$lat})) *
                            cos(radians(latitude)) *
                            cos(radians(longitude) - radians({$lng})) +
                            sin(radians({$lat})) *
                            sin(radians(latitude))
                        ))
                    )) AS distance
                "))
                ->orderBy('distance')
                ->first();
        }

        // Build lookup map: node_code → {lat, lng, distance}
        $nodeMap = [];
        $nodeCodes = [];
        foreach ($nearbyNodes as $n) {
            $nodeMap[$n->node_code] = [
                'lat' => (float) $n->latitude,
                'lng' => (float) $n->longitude,
                'distance' => (float) $n->distance
            ];
            $nodeCodes[] = $n->node_code;
        }

        // Step 2: Load semua edge yang menghubungkan node-node ini
        $edges = \DB::table('road_edges')
            ->select('from_node_code', 'to_node_code', 'length_m', 'label')
            ->where(function($q) use ($nodeCodes) {
                $q->whereIn('from_node_code', $nodeCodes)
                  ->orWhereIn('to_node_code', $nodeCodes);
            })
            ->get();

        // Hitung degree setiap node (dari edge yang sudah di-load)
        $nodeDegree = [];
        foreach ($edges as $edge) {
            $from = $edge->from_node_code;
            $to = $edge->to_node_code;
            $nodeDegree[$from] = ($nodeDegree[$from] ?? 0) + 1;
            $nodeDegree[$to] = ($nodeDegree[$to] ?? 0) + 1;
        }

        // Step 3: Edge projection — cari edge terdekat secara tegak lurus
        $bestEdge = null;
        $bestScore = -INF;
        $bestEndpoint = null;

        foreach ($edges as $edge) {
            $fromCode = $edge->from_node_code;
            $toCode = $edge->to_node_code;

            // Kedua endpoint harus ada di nodeMap
            if (!isset($nodeMap[$fromCode]) || !isset($nodeMap[$toCode])) continue;

            $fromNode = $nodeMap[$fromCode];
            $toNode = $nodeMap[$toCode];
            $edgeLength = (float) $edge->length_m;

            // Hitung jarak tegak lurus dari titik GPS ke garis jalan (edge)
            $perpDist = $this->pointToSegmentDistance(
                $lat, $lng,
                $fromNode['lat'], $fromNode['lng'],
                $toNode['lat'], $toNode['lng']
            );

            // === EDGE SCORING (v6 — Jarak Tegak Lurus Utama + Tiebreaker) ===
            // FIX: Sebelumnya roadPriority terlalu besar (+100 untuk trunk)
            // sehingga jalan utama 200m jauhnya bisa menang atas lorong 5m.
            // Sekarang: jarak tegak lurus (perpDist) adalah faktor UTAMA.
            // Road priority hanya sebagai tiebreaker kecil jika selisih < 30m.

            $label = strtolower($edge->label ?? '');

            // Skip jalan non-motorized dari kandidat snap
            if (in_array($label, ['path', 'footway', 'pedestrian', 'track', 'steps', 'cycleway'])) {
                continue;
            }

            // Road priority hanya untuk tiebreaker (nilai kecil, max 3)
            $roadBonus = 0;
            if (in_array($label, ['trunk', 'trunk_link', 'primary', 'primary_link'])) {
                $roadBonus = 3;
            } elseif (in_array($label, ['secondary', 'secondary_link', 'tertiary', 'tertiary_link'])) {
                $roadBonus = 2;
            } elseif (in_array($label, ['residential', 'living_street'])) {
                $roadBonus = 0;
            } elseif (in_array($label, ['service'])) {
                $roadBonus = -1;
            }

            // Skor utama = negatif jarak tegak lurus (semakin dekat = skor lebih tinggi)
            // Tiebreaker hanya berlaku jika jarak < 30m
            $tiebreaker = ($perpDist < 30) ? $roadBonus : 0;
            $totalScore = -$perpDist + $tiebreaker;

            // Tentukan endpoint terbaik dari edge ini
            $distFrom = $this->haversineMeters($lat, $lng, $fromNode['lat'], $fromNode['lng']);
            $distTo = $this->haversineMeters($lat, $lng, $toNode['lat'], $toNode['lng']);

            $chosenEndpoint = ($distFrom <= $distTo) ? $fromCode : $toCode;
            $chosenDist = min($distFrom, $distTo);

            \Log::debug('Edge candidate scoring (v6)', [
                'edge' => "{$fromCode} → {$toCode}",
                'label' => $label,
                'perp_dist_m' => round($perpDist, 1),
                'score' => round($totalScore, 1),
                'chosen_endpoint' => $chosenEndpoint
            ]);

            if ($totalScore > $bestScore) {
                $bestScore = $totalScore;
                $bestEndpoint = $chosenEndpoint;
                $bestEdge = $edge;
            }
        }

        // Buat object hasil yang kompatibel dengan caller
        if ($bestEndpoint && isset($nodeMap[$bestEndpoint])) {
            $result = new \stdClass();
            $result->node_code = $bestEndpoint;
            $result->latitude = $nodeMap[$bestEndpoint]['lat'];
            $result->longitude = $nodeMap[$bestEndpoint]['lng'];
            $result->distance = $this->haversineMeters(
                $lat, $lng,
                $nodeMap[$bestEndpoint]['lat'],
                $nodeMap[$bestEndpoint]['lng']
            );

            // Hitung titik proyeksi pada edge pemenang (titik di JALAN yang paling dekat ke GPS)
            if ($bestEdge && isset($nodeMap[$bestEdge->from_node_code]) && isset($nodeMap[$bestEdge->to_node_code])) {
                $fromN = $nodeMap[$bestEdge->from_node_code];
                $toN = $nodeMap[$bestEdge->to_node_code];
                $proj = $this->pointToSegmentProjection(
                    $lat, $lng,
                    $fromN['lat'], $fromN['lng'],
                    $toN['lat'], $toN['lng']
                );
                $result->proj_lat = $proj['lat'];
                $result->proj_lng = $proj['lng'];
                $result->proj_dist = $proj['dist'];
            } else {
                $result->proj_lat = $nodeMap[$bestEndpoint]['lat'];
                $result->proj_lng = $nodeMap[$bestEndpoint]['lng'];
                $result->proj_dist = $result->distance;
            }

            \Log::info('Best road node selected (edge-projection)', [
                'node_code' => $result->node_code,
                'distance_m' => round($result->distance, 1),
                'proj_lat' => round($result->proj_lat, 7),
                'proj_lng' => round($result->proj_lng, 7),
                'proj_dist_m' => round($result->proj_dist, 1),
                'score' => round($bestScore, 1),
                'edge' => $bestEdge ? "{$bestEdge->from_node_code} → {$bestEdge->to_node_code}" : 'none',
                'edge_label' => $bestEdge ? ($bestEdge->label ?? 'unknown') : 'none',
                'edge_length_m' => $bestEdge ? round($bestEdge->length_m, 1) : 0,
                'nearby_nodes_count' => $nearbyNodes->count(),
                'edges_evaluated' => $edges->count()
            ]);

            return $result;
        }

        // Final fallback: jika edge projection gagal, kembalikan node terdekat saja
        $first = $nearbyNodes->first();
        if ($first) {
            $result = new \stdClass();
            $result->node_code = $first->node_code;
            $result->latitude = $first->latitude;
            $result->longitude = $first->longitude;
            $result->proj_lat = $first->latitude;
            $result->proj_lng = $first->longitude;
            $result->proj_dist = $first->distance;
            $result->distance = $first->distance;
            return $result;
        }

        return null;
    }

    /**
     * API endpoint: Cari node jalan terdekat dari koordinat GPS.
     * Digunakan oleh admin panel untuk auto-snap marker ke jalan terdekat.
     * 
     * GET /api/nearest-road-node?lat=X&lng=Y
     * 
     * Response: { status, node_code, lat, lng, distance_m }
     */
    public function nearestRoadNode(Request $request)
    {
        $lat = (float) $request->query('lat');
        $lng = (float) $request->query('lng');

        if ($lat == 0 || $lng == 0) {
            return response()->json([
                'status' => false,
                'message' => 'Parameter lat dan lng diperlukan'
            ], 400);
        }

        try {
            $node = $this->findBestRoadNode($lat, $lng);

            if (!$node) {
                return response()->json([
                    'status' => false,
                    'message' => 'Tidak ditemukan node jalan terdekat'
                ], 404);
            }

            // Ambil koordinat lengkap node yang dipilih
            $nodeData = \DB::table('road_nodes')
                ->where('node_code', $node->node_code)
                ->select('latitude', 'longitude')
                ->first();

            return response()->json([
                'status' => true,
                'node_code' => $node->node_code,
                'lat' => (float) $nodeData->latitude,
                'lng' => (float) $nodeData->longitude,
                'distance_m' => round($node->distance, 1),
                'message' => 'Marker di-snap ke jalan terdekat'
            ]);
        } catch (\Throwable $e) {
            \Log::error('Nearest road node error', ['message' => $e->getMessage()]);
            return response()->json([
                'status' => false,
                'message' => 'Error: ' . $e->getMessage()
            ], 500);
        }
    }

    public function route($start, $end)
    {
        try {
        \Log::info('Route request received', ['start' => $start, 'end' => $end]);
        
        // Naikkan memory limit untuk graph besar (57k nodes, 113k edges)
        ini_set('memory_limit', '512M');
        
        // Validate node codes exist
        $startNode = RoadNode::where('node_code', $start)->first();
        $endNode = RoadNode::where('node_code', $end)->first();

        if (!$startNode || !$endNode) {
            \Log::warning('Node not found', [
                'start' => $start, 
                'startExists' => $startNode ? true : false,
                'end' => $end,
                'endExists' => $endNode ? true : false
            ]);
            return response()->json([
                'status' => false,
                'message' => 'Invalid node codes. Start or end node not found.',
                'debug' => [
                    'start' => $start,
                    'start_found' => $startNode ? true : false,
                    'end' => $end,
                    'end_found' => $endNode ? true : false
                ]
            ], 404);
        }

        \Log::info('Nodes found, loading graph data');
        
        // Tambah waktu eksekusi untuk graph besar
        set_time_limit(120);

        // Load edges (dengan cache file) dan build graph
        $edges = $this->loadEdges();
        $graph = $this->buildGraph($edges);

        \Log::info('Graph built', ['nodes_in_graph' => count($graph)]);

        // Run Dijkstra algorithm dengan pre-built graph
        $service = new DijkstraService();
        $result = $service->shortestPathWithGraph($graph, $start, $end);

        // Sanitize distance untuk JSON (INF tidak bisa di-encode)
        $distance = $result['distance'];
        $safeDistance = is_infinite($distance) ? -1 : $distance;

        \Log::info('Dijkstra result', [
            'path_count' => count($result['path']),
            'distance' => $safeDistance,
            'first_node' => $result['path'][0] ?? 'none',
            'last_node' => end($result['path']) ?: 'none'
        ]);

        // Check if path found - path with only end node or INF distance means no path
        if (empty($result['path']) || count($result['path']) < 2 || is_infinite($distance)) {
            \Log::warning('No valid path found', [
                'start' => $start, 
                'end' => $end,
                'path_count' => count($result['path']),
                'distance' => $safeDistance
            ]);
            // Return 200 dengan coordinates kosong supaya Android tidak crash
            // Android akan fallback ke garis lurus
            return response()->json([
                'status' => false,
                'message' => 'No route found between the specified nodes. Graph may be disconnected.',
                'distance_m' => 0,
                'path' => [],
                'coordinates' => [],
                'debug' => [
                    'start' => $start, 
                    'end' => $end,
                    'path_nodes' => count($result['path']),
                    'distance' => $safeDistance
                ]
            ]);
        }

        \Log::info('Path found', ['path_length' => count($result['path']), 'distance' => $result['distance']]);

        // Get coordinates in correct order (batch query instead of N+1)
        $nodeMap = RoadNode::whereIn('node_code', $result['path'])
            ->select('node_code', 'latitude', 'longitude')
            ->get()
            ->keyBy('node_code');

        $orderedCoordinates = [];
        foreach ($result['path'] as $nodeCode) {
            if ($nodeMap->has($nodeCode)) {
                $node = $nodeMap[$nodeCode];
                $orderedCoordinates[] = [
                    'lat' => (float) $node->latitude,
                    'lng' => (float) $node->longitude
                ];
            }
        }

        // Simplify coordinates untuk menghindari response terlalu besar
        $simplifiedCoords = $this->simplifyCoordinates($orderedCoordinates);

        return response()->json([
            'status' => true,
            'distance_m' => $result['distance'],
            'path' => $result['path'],
            'coordinates' => $simplifiedCoords
        ]);

        } catch (\Throwable $e) {
            \Log::error('Route calculation error', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ]);
            return response()->json([
                'status' => false,
                'message' => 'Route calculation error: ' . $e->getMessage(),
                'coordinates' => [],
                'path' => [],
                'distance_m' => 0
            ], 500);
        }
    }
    /**
     * Prevent destination overshoot into internal areas (campus, mall, hospital, large SPBU).
     * Only snaps if internal distance > 50m OR internal edges > 2.
     */
    private function snapToNearestPublicAccess(object $targetNode, array $edges, bool $isLargeDestination = false): object
    {
        if ($isLargeDestination) {
            $internalTypes = ['service', 'driveway', 'parking', 'parking_aisle', 'residential', 'unclassified'];
            $publicTypes = ['primary', 'primary_link', 'secondary', 'secondary_link', 'tertiary', 'tertiary_link', 'trunk', 'trunk_link'];
        } else {
            $internalTypes = ['service', 'driveway', 'parking', 'parking_aisle'];
            $publicTypes = ['primary', 'primary_link', 'secondary', 'secondary_link', 'tertiary', 'tertiary_link', 'residential', 'unclassified', 'trunk', 'trunk_link'];
        }
        
        // Build adjacency list for BFS
        $adj = [];
        foreach ($edges as $edge) {
            $u = $edge['from_node_code'];
            $v = $edge['to_node_code'];
            $adj[$u][] = $edge;
            
            $revEdge = $edge;
            $revEdge['from_node_code'] = $v;
            $revEdge['to_node_code'] = $u;
            $adj[$v][] = $revEdge;
        }

        $startCode = $targetNode->node_code;
        if (!isset($adj[$startCode])) {
            return $targetNode;
        }

        // Cek apakah node benar-benar murni internal
        $allInternal = true;
        $hasAnyValidEdge = false;
        $nonMotorized = ['path', 'footway', 'pedestrian', 'track', 'steps', 'cycleway'];
        
        foreach ($adj[$startCode] as $edge) {
            $label = strtolower($edge['label'] ?? 'unknown');
            if (in_array($label, $nonMotorized)) {
                continue; // Abaikan jalan yang tidak bisa dilalui mobil
            }
            $hasAnyValidEdge = true;
            if (!in_array($label, $internalTypes)) {
                $allInternal = false;
                break;
            }
        }

        if (!$hasAnyValidEdge || !$allInternal) {
            return $targetNode; // Sudah di public access atau campuran
        }

        // BFS untuk mencari jalan publik terdekat
        $queue = [];
        $queue[] = [
            'node' => $startCode,
            'dist' => 0,
            'edge_count' => 0
        ];
        $visited = [$startCode => true];
        
        $nearestPublicNodeCode = null;
        $nearestPublicDist = PHP_INT_MAX;
        $nearestPublicEdgeCount = 0;

        while (!empty($queue)) {
            $curr = array_shift($queue);
            $currNode = $curr['node'];
            
            if (!isset($adj[$currNode])) continue;

            foreach ($adj[$currNode] as $edge) {
                $neighbor = $edge['to_node_code'];
                if (isset($visited[$neighbor])) continue;

                $label = strtolower($edge['label'] ?? 'unknown');
                if (in_array($label, $nonMotorized)) {
                    continue; // Abaikan
                }
                
                $w = (float)($edge['weight'] ?? 0);
                
                $newDist = $curr['dist'] + $w;
                $newEdgeCount = $curr['edge_count'] + 1;

                if (in_array($label, $publicTypes)) {
                    $nearestPublicNodeCode = $neighbor;
                    $nearestPublicDist = $newDist;
                    $nearestPublicEdgeCount = $newEdgeCount;
                    break 2;
                }

                if (in_array($label, $internalTypes)) {
                    $visited[$neighbor] = true;
                    $queue[] = [
                        'node' => $neighbor,
                        'dist' => $newDist,
                        'edge_count' => $newEdgeCount
                    ];
                }
            }
        }

        // Aturan Anti-Agresif: Hanya snap jika jarak > 50m ATAU jumlah edge > 2
        if ($nearestPublicNodeCode) {
            if ($nearestPublicDist > 50 || $nearestPublicEdgeCount > 2) {
                \Log::info('Overshoot prevented. Snapping to public access', [
                    'original_node' => $startCode,
                    'new_node' => $nearestPublicNodeCode,
                    'internal_distance' => $nearestPublicDist,
                    'internal_edges' => $nearestPublicEdgeCount
                ]);
                
                $nodeData = \DB::table('road_nodes')->where('node_code', $nearestPublicNodeCode)->first();
                if ($nodeData) {
                    $newNode = clone $targetNode;
                    $newNode->node_code = $nearestPublicNodeCode;
                    $newNode->latitude = $nodeData->latitude;
                    $newNode->longitude = $nodeData->longitude;
                    $newNode->proj_lat = $nodeData->latitude;
                    $newNode->proj_lng = $nodeData->longitude;
                    return $newNode;
                }
            } else {
                \Log::info('Overshoot check passed, but distance is small (spared small destination / SPBU)', [
                    'original_node' => $startCode,
                    'internal_distance' => $nearestPublicDist,
                    'internal_edges' => $nearestPublicEdgeCount
                ]);
            }
        }

        return $targetNode;
    }


    /**
     * Calculate route by GPS coordinates (finds nearest nodes automatically)
     * Menyisipkan koordinat GPS asli di awal/akhir polyline agar
     * rute secara visual terhubung dari posisi user ke lokasi event.
     */
    public function routeByCoordinates(Request $request)
    {
        $startLat = (float) $request->query('start_lat');
        $startLng = (float) $request->query('start_lng');
        $endLat   = (float) $request->query('end_lat');
        $endLng   = (float) $request->query('end_lng');
        $destinationName = trim(strtolower((string) $request->query('destination_name', '')));

        $isLargeDestination = false;
        $largeKeywords = [
            'rumah sakit', 'rs', 'rsud', 'kampus', 'universitas', 'terminal', 
            'pelabuhan', 'bandara', 'mall', 'pusat perbelanjaan', 'kantor', 
            'kejaksaan', 'gubernur', 'walikota', 'stadion', 'kawasan industri'
        ];
        
        foreach ($largeKeywords as $kw) {
            if ($destinationName !== '' && strpos($destinationName, $kw) !== false) {
                $isLargeDestination = true;
                break;
            }
        }

        \Log::info('RouteByCoordinates request', [
            'start' => [$startLat, $startLng],
            'end' => [$endLat, $endLng],
            'destination_name' => $destinationName,
            'is_large' => $isLargeDestination
        ]);

        // Find nearest node to start point (smart multi-candidate scoring)
        $startNode = $this->findBestRoadNode($startLat, $startLng);

        // HYBRID GATEWAY OVERRIDE
        $gatewayNode = null;
        if ($destinationName !== '') {
            $gateways = \App\Models\DestinationGateway::with('aliases')->where('is_active', true)->get();
            foreach ($gateways as $gw) {
                $isMatch = false;
                if (stripos($destinationName, $gw->destination_name) !== false || 
                    stripos($gw->destination_name, $destinationName) !== false) {
                    $isMatch = true;
                } else {
                    foreach ($gw->aliases as $alias) {
                        if (stripos($destinationName, $alias->alias_name) !== false || 
                            stripos($alias->alias_name, $destinationName) !== false) {
                            $isMatch = true;
                            break;
                        }
                    }
                }
                
                if ($isMatch) {
                    
                    $gatewayNode = (object)[
                        'node_code' => $gw->node_code,
                        'distance' => 0,
                        'latitude' => $gw->latitude,
                        'longitude' => $gw->longitude,
                        'proj_lat' => $gw->latitude, // Gateway exact location
                        'proj_lng' => $gw->longitude
                    ];
                    break;
                }
            }
        }

        if ($gatewayNode) {
            $endNode = $gatewayNode;
        } else {
            // Find nearest node to end point (smart multi-candidate scoring)
            $endNode = $this->findBestRoadNode($endLat, $endLng);
        }

        if (!$startNode || !$endNode) {
            return response()->json([
                'status' => false,
                'message' => 'Could not find nearest road nodes'
            ], 404);
        }

        \Log::info('Nearest nodes found', [
            'start_node' => $startNode->node_code,
            'start_distance' => $startNode->distance,
            'start_proj_lat' => $startNode->proj_lat ?? 'none',
            'start_proj_lng' => $startNode->proj_lng ?? 'none',
            'end_node' => $endNode->node_code,
            'end_distance' => $endNode->distance,
            'end_proj_lat' => $endNode->proj_lat ?? 'none',
            'end_proj_lng' => $endNode->proj_lng ?? 'none'
        ]);

        try {
            ini_set('memory_limit', '512M');
            set_time_limit(120);

            // Load edges WITH geometry from CSV
            $edges = $this->loadEdges();
            
            // Snap the end node to nearest public access if it is inside an internal road
            if (!$gatewayNode) {
                $endNode = $this->snapToNearestPublicAccess($endNode, $edges, $isLargeDestination);
            }
            
            $graph = $this->buildGraph($edges);

            $service = new DijkstraService();
            $result = $service->shortestPathWithGraph($graph, $startNode->node_code, $endNode->node_code);

            $distance = $result['distance'];
            if (empty($result['path']) || count($result['path']) < 2 || is_infinite($distance)) {
                return response()->json([
                    'status' => false,
                    'message' => 'No route found',
                    'distance_m' => 0,
                    'path' => [],
                    'coordinates' => []
                ]);
            }

            $routingEndLat = $endLat;
            $routingEndLng = $endLng;
            if ($gatewayNode) {
                $routingEndLat = $gatewayNode->latitude;
                $routingEndLng = $gatewayNode->longitude;
            }

            // Selalu sediakan local geometry sebagai fallback
            $orderedCoordinates = $this->buildCoordinatesWithGeometry($result['path'], $startNode, $endNode, $edges, $startLat, $startLng, $routingEndLat, $routingEndLng);

            // Gunakan OSRM hanya untuk geometry detail tingkat tinggi
            $osrmResult = $this->getOsrmRoute(
                (float) $startLat,
                (float) $startLng,
                (float) $routingEndLat,
                (float) $routingEndLng
            );

            if ($osrmResult) {
                \Log::info('Using OSRM geometry for high fidelity visual');
                $orderedCoordinates = $osrmResult['coordinates'];
            } else {
                \Log::warning('OSRM failed, using local geometry fallback');
            }

            // Debug: log coordinate summary
            $firstCoord = !empty($orderedCoordinates) ? $orderedCoordinates[0] : null;
            $lastCoord = !empty($orderedCoordinates) ? end($orderedCoordinates) : null;
            \Log::info('Route response', [
                'path_nodes' => count($result['path']),
                'coordinate_count' => count($orderedCoordinates),
                'first_coord' => $firstCoord,
                'last_coord' => $lastCoord,
                'distance_m' => $result['distance']
            ]);

            return response()->json([
                'status' => true,
                'distance_m' => $result['distance'],
                'eta_minutes' => null,
                'path' => $result['path'],
                'coordinates' => $orderedCoordinates,
                'destination' => [
                    'lat' => $endLat,
                    'lng' => $endLng
                ],
                'gateway' => [
                    'active' => $gatewayNode ? true : false,
                    'lat' => $gatewayNode ? $gatewayNode->latitude : null,
                    'lng' => $gatewayNode ? $gatewayNode->longitude : null
                ]
            ]);

        } catch (\Throwable $e) {
            \Log::error('RouteByCoordinates error', ['message' => $e->getMessage()]);
            return response()->json([
                'status' => false,
                'message' => 'Route error: ' . $e->getMessage(),
                'coordinates' => [],
                'path' => [],
                'distance_m' => 0
            ], 500);
        }
    }

    /**
     * Build coordinates from path using geometry from loaded edges.
     * Uses raw GPS coordinates for start/end points so polyline
     * connects precisely to user marker and destination marker.
     *
     * @param float|null $rawStartLat GPS asli pengguna (null = fallback ke proj)
     * @param float|null $rawStartLng GPS asli pengguna
     * @param float|null $rawEndLat   GPS asli tujuan
     * @param float|null $rawEndLng   GPS asli tujuan
     */
    private function buildCoordinatesWithGeometry(
        array $pathNodes, $startNode, $endNode, array $allEdges = [],
        ?float $rawStartLat = null, ?float $rawStartLng = null,
        ?float $rawEndLat = null, ?float $rawEndLng = null
    ): array
    {
        $nodeMap = \App\Models\RoadNode::whereIn('node_code', $pathNodes)
            ->select('node_code', 'latitude', 'longitude')
            ->get()
            ->keyBy('node_code');

        // Build edge geometry map from loaded edges (which have geometry from CSV)
        $edgeGeoms = [];
        foreach ($allEdges as $edge) {
            $from = $edge['from_node_code'];
            $to = $edge['to_node_code'];
            $oneWay = $edge['one_way'] ?? false;

            $geom = [];
            if (isset($edge['geometry']) && $edge['geometry'] && $edge['geometry'] !== '[]') {
                $decoded = json_decode($edge['geometry'], true);
                if ($decoded) {
                    $geom = $decoded;
                }
            }

            $edgeGeoms[$from][$to] = $geom;
            if (!$oneWay) {
                $edgeGeoms[$to][$from] = array_reverse($geom);
            }
        }

        $orderedCoordinates = [];
        // FIX: Titik awal = GPS asli pengguna agar polyline terhubung ke marker
        // Fallback ke proyeksi jika GPS asli tidak tersedia
        $orderedCoordinates[] = [
            'lat' => $rawStartLat ?? (float)$startNode->proj_lat,
            'lng' => $rawStartLng ?? (float)$startNode->proj_lng
        ];

        $geomAddedCount = 0;
        $edgesFoundCount = 0;
        $edgesMissingGeom = 0;

        for ($i = 0; $i < count($pathNodes) - 1; $i++) {
            $currCode = $pathNodes[$i];
            $nextCode = $pathNodes[$i + 1];

            if (isset($edgeGeoms[$currCode][$nextCode]) && !empty($edgeGeoms[$currCode][$nextCode])) {
                $edgesFoundCount++;
                $geom = $edgeGeoms[$currCode][$nextCode];

                // Geometry dari OSM sudah berisi titik awal dan akhir edge,
                // jadi kita HANYA menggunakan geometry tanpa menambahkan node terpisah
                foreach ($geom as $pt) {
                    if (isset($pt['lat']) && isset($pt['lng'])) {
                        $lat = (float) $pt['lat'];
                        $lng = (float) $pt['lng'];
                    } else if (isset($pt[0]) && isset($pt[1])) {
                        // Kendari: lng is ~122, lat is ~-4
                        if (abs($pt[0]) > abs($pt[1])) {
                            $lat = (float) $pt[1];
                            $lng = (float) $pt[0];
                        } else {
                            $lat = (float) $pt[0];
                            $lng = (float) $pt[1];
                        }
                    } else {
                        continue;
                    }
                    $orderedCoordinates[] = [
                        'lat' => $lat,
                        'lng' => $lng
                    ];
                    $geomAddedCount++;
                }
            } else {
                // Fallback: jika geometry tidak ada, gunakan koordinat node
                $edgesMissingGeom++;

                if ($nodeMap->has($currCode)) {
                    $node = $nodeMap[$currCode];
                    $orderedCoordinates[] = [
                        'lat' => (float) $node->latitude,
                        'lng' => (float) $node->longitude
                    ];
                }
                if ($nodeMap->has($nextCode)) {
                    $node = $nodeMap[$nextCode];
                    $orderedCoordinates[] = [
                        'lat' => (float) $node->latitude,
                        'lng' => (float) $node->longitude
                    ];
                }
            }
        }

        // FIX: Titik akhir = GPS asli tujuan agar polyline berhenti tepat di marker
        $orderedCoordinates[] = [
            'lat' => $rawEndLat ?? (float)$endNode->proj_lat,
            'lng' => $rawEndLng ?? (float)$endNode->proj_lng
        ];

        // Hapus koordinat duplikat berurutan
        $cleaned = [$orderedCoordinates[0]];
        for ($i = 1; $i < count($orderedCoordinates); $i++) {
            $prev = $cleaned[count($cleaned) - 1];
            $curr = $orderedCoordinates[$i];
            if (abs($prev['lat'] - $curr['lat']) > 0.0000001 || abs($prev['lng'] - $curr['lng']) > 0.0000001) {
                $cleaned[] = $curr;
            }
        }
        $orderedCoordinates = $cleaned;

        \Log::info('GEOMETRY MERGE RESULT', [
            'path_nodes' => count($pathNodes),
            'edges_with_geometry' => $edgesFoundCount,
            'edges_without_geometry' => $edgesMissingGeom,
            'total_geometry_points' => $geomAddedCount,
            'final_coordinate_count' => count($orderedCoordinates)
        ]);

        return $orderedCoordinates;
    }

   public function area(Request $request)
{
    $lat = $request->query('lat');
    $lng = $request->query('lng');
    $radius = $request->query('radius_m', 2000);

    // ambil node dalam radius
    $nodes = \DB::table('road_nodes')
        ->select(
            'id',
            'node_code',
            'latitude',
            'longitude',
            \DB::raw("
                (6371000 * acos(
                    cos(radians($lat)) *
                    cos(radians(latitude)) *
                    cos(radians(longitude) - radians($lng)) +
                    sin(radians($lat)) *
                    sin(radians(latitude))
                )) AS distance
            ")
        )
        ->having('distance', '<=', $radius)
        ->get();

    $nodeCodes = $nodes->pluck('node_code')->toArray();

    // 🔥 AMBIL EDGE BERDASARKAN NODE_CODE (BUKAN ID)
    $edges = \DB::table('road_edges')
        ->whereIn('from_node_code', $nodeCodes)
        ->orWhereIn('to_node_code', $nodeCodes)
        ->get();

    return response()->json([
        'status' => true,
        'nodes'  => $nodes,
        'edges'  => $edges,
    ]);
}

    /**
     * Calculate alternative routes by GPS coordinates
     */
    public function routeAlternatives(Request $request)
    {
        try {
            ini_set('memory_limit', '1024M');
            set_time_limit(120);

            $startLat = $request->query('start_lat');
            $startLng = $request->query('start_lng');
            $endLat = $request->query('end_lat');
            $endLng = $request->query('end_lng');
            $count = (int) $request->query('count', 3);
            $count = min($count, 5); // Max 5 routes
            $destinationName = trim(strtolower((string) $request->query('destination_name', '')));

            $isLargeDestination = false;
            $largeKeywords = [
                'rumah sakit', 'rs', 'rsud', 'kampus', 'universitas', 'terminal', 
                'pelabuhan', 'bandara', 'mall', 'pusat perbelanjaan', 'kantor', 
                'kejaksaan', 'gubernur', 'walikota', 'stadion', 'kawasan industri'
            ];
            
            foreach ($largeKeywords as $kw) {
                if ($destinationName !== '' && strpos($destinationName, $kw) !== false) {
                    $isLargeDestination = true;
                    break;
                }
            }

            \Log::info('RouteAlternatives request', [
                'start' => [$startLat, $startLng],
                'end' => [$endLat, $endLng],
                'count' => $count,
                'destination_name' => $destinationName,
                'is_large' => $isLargeDestination
            ]);

            // Find nearest nodes using smart multi-candidate scoring
            $startNode = $this->findBestRoadNode((float)$startLat, (float)$startLng);
            
            // HYBRID GATEWAY OVERRIDE
            $gatewayNode = null;
            if ($destinationName !== '') {
                $gateways = \App\Models\DestinationGateway::with('aliases')->where('is_active', true)->get();
                foreach ($gateways as $gw) {
                    $isMatch = false;
                    if (stripos($destinationName, $gw->destination_name) !== false || 
                        stripos($gw->destination_name, $destinationName) !== false) {
                        $isMatch = true;
                    } else {
                        foreach ($gw->aliases as $alias) {
                            if (stripos($destinationName, $alias->alias_name) !== false || 
                                stripos($alias->alias_name, $destinationName) !== false) {
                                $isMatch = true;
                                break;
                            }
                        }
                    }

                    if ($isMatch) {
                        
                        $gatewayNode = (object)[
                            'node_code' => $gw->node_code,
                            'distance' => 0,
                            'latitude' => $gw->latitude,
                            'longitude' => $gw->longitude,
                            'proj_lat' => $gw->latitude, // Gateway exact location
                            'proj_lng' => $gw->longitude
                        ];
                        break;
                    }
                }
            }

            if ($gatewayNode) {
                $endNode = $gatewayNode;
            } else {
                $endNode = $this->findBestRoadNode((float)$endLat, (float)$endLng);
            }

            if (!$startNode || !$endNode) {
                return response()->json([
                    'status' => false,
                    'message' => 'Could not find nearest road nodes',
                    'routes' => [],
                    'count' => 0
                ], 404);
            }

            \Log::info('Nearest nodes found for alternatives', [
                'start_node' => $startNode->node_code,
                'end_node' => $endNode->node_code
            ]);

            // Load edges WITH geometry from CSV
            $edges = $this->loadEdges();
            
            // Snap the end node to nearest public access if it is inside an internal road
            if (!$gatewayNode) {
                $endNode = $this->snapToNearestPublicAccess($endNode, $edges, $isLargeDestination);
            }
            
            $graph = $this->buildGraph($edges);

            // Find K shortest paths
            $service = new DijkstraService();
            $kPaths = $service->findKShortestPaths($graph, $startNode->node_code, $endNode->node_code, $count);

            if (empty($kPaths)) {
                return response()->json([
                    'status' => false,
                    'message' => 'No routes found',
                    'routes' => [],
                    'count' => 0
                ]);
            }

            // Collect all node codes from all paths for batch query
            $allNodeCodes = [];
            foreach ($kPaths as $pathResult) {
                $allNodeCodes = array_merge($allNodeCodes, $pathResult['path']);
            }
            $allNodeCodes = array_unique($allNodeCodes);

            $nodeMap = \App\Models\RoadNode::whereIn('node_code', $allNodeCodes)
                ->select('node_code', 'latitude', 'longitude')
                ->get()
                ->keyBy('node_code');

            $routingEndLat = $endLat;
            $routingEndLng = $endLng;
            if ($gatewayNode) {
                $routingEndLat = $gatewayNode->latitude;
                $routingEndLng = $gatewayNode->longitude;
            }

            // Gunakan koordinat GPS mentah pengguna agar OSRM menggunakan algoritma snapping native-nya
            $osrmResult = $this->getOsrmRoute(
                (float) $startLat,
                (float) $startLng,
                (float) $routingEndLat,
                (float) $routingEndLng
            );

            // Build response
            $routes = [];

            // Rute alternatif dari Dijkstra (menggunakan geometry dari CSV)
            foreach ($kPaths as $index => $pathResult) {
                // Gunakan OSRM geometry HANYA untuk rute utama (index 0) jika tersedia
                if ($index === 0 && $osrmResult) {
                    \Log::info('Using OSRM geometry for primary alternative route');
                    $finalCoords = $osrmResult['coordinates'];
                } else {
                    $finalCoords = $this->buildCoordinatesWithGeometry($pathResult['path'], $startNode, $endNode, $edges, (float)$startLat, (float)$startLng, (float)$routingEndLat, (float)$routingEndLng);
                    $finalCoords = $this->simplifyCoordinates($finalCoords);
                }
                
                // Hitung ETA dari jarak
                $etaMinutes = null;
                if ($osrmResult && isset($osrmResult['distance_m']) && $osrmResult['distance_m'] > 0) {
                    $etaMinutes = max(1, (int) round(($pathResult['distance'] / $osrmResult['distance_m']) * $osrmResult['eta_minutes']));
                } else {
                    // Fallback kasar: 30 km/jam
                    $etaMinutes = max(1, (int) round(($pathResult['distance'] / 1000) / 30 * 60));
                }

                $routes[] = [
                    'route_index' => count($routes),
                    'distance_m' => $pathResult['distance'], // Mutlak dari Dijkstra
                    'eta_minutes' => $etaMinutes,
                    'path' => $pathResult['path'],
                    'coordinates' => $finalCoords
                ];
            }

            \Log::info('Alternative routes found', ['count' => count($routes)]);

            return response()->json([
                'status' => true,
                'routes' => $routes,
                'count' => count($routes),
                'destination' => [
                    'lat' => $endLat,
                    'lng' => $endLng
                ],
                'gateway' => [
                    'active' => $gatewayNode ? true : false,
                    'lat' => $gatewayNode ? $gatewayNode->latitude : null,
                    'lng' => $gatewayNode ? $gatewayNode->longitude : null
                ]
            ]);

        } catch (\Throwable $e) {
            \Log::error('Alternative routes error', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ]);
            return response()->json([
                'status' => false,
                'message' => 'Route calculation error: ' . $e->getMessage(),
                'routes' => [],
                'count' => 0
            ], 500);
        }
    }

    /**
     * Debug route: menjalankan Dijkstra dengan logging detail.
     * Mengembalikan iterasi per-node, edge yang dilewati, dan perbandingan bobot.
     * 
     * GET /api/graph/debug-route?start_lat=X&start_lng=Y&end_lat=X2&end_lng=Y2
     */
    public function debugRoute(Request $request)
    {
        try {
            ini_set('memory_limit', '512M');
            set_time_limit(120);

            $startLat = (float) $request->query('start_lat');
            $startLng = (float) $request->query('start_lng');
            $endLat   = (float) $request->query('end_lat');
            $endLng   = (float) $request->query('end_lng');

            $startNode = $this->findBestRoadNode($startLat, $startLng);
            $endNode   = $this->findBestRoadNode($endLat, $endLng);

            if (!$startNode || !$endNode) {
                return response()->json(['status' => false, 'message' => 'Nodes not found'], 404);
            }

            $edges = $this->loadEdges();
            $graph = $this->buildGraph($edges);

            // Build edge label map for debug output
            $edgeLabelMap = [];
            foreach ($edges as $edge) {
                $key = $edge['from_node_code'] . '|' . $edge['to_node_code'];
                $edgeLabelMap[$key] = $edge['label'] ?? 'unnamed';
                if (!$edge['one_way']) {
                    $reverseKey = $edge['to_node_code'] . '|' . $edge['from_node_code'];
                    $edgeLabelMap[$reverseKey] = $edge['label'] ?? 'unnamed';
                }
            }

            $service = new DijkstraService();
            $result = $service->shortestPathWithGraph($graph, $startNode->node_code, $endNode->node_code, true);

            // Build edge detail for path
            $edgeDetails = [];
            $totalDistance = 0;
            $path = $result['path'];
            for ($i = 0; $i < count($path) - 1; $i++) {
                $u = $path[$i];
                $v = $path[$i + 1];
                $weight = $graph[$u][$v] ?? $graph[$v][$u] ?? 0;
                $labelKey = $u . '|' . $v;
                $label = $edgeLabelMap[$labelKey] ?? ($edgeLabelMap[$v . '|' . $u] ?? 'unnamed');
                $totalDistance += $weight;
                $edgeDetails[] = [
                    'step' => $i + 1,
                    'from' => $u,
                    'to' => $v,
                    'weight_m' => round($weight, 2),
                    'cumulative_m' => round($totalDistance, 2),
                    'road_name' => $label,
                ];
            }

            return response()->json([
                'status' => true,
                'start_node' => [
                    'node_code' => $startNode->node_code,
                    'snap_distance_m' => round($startNode->distance, 1),
                ],
                'end_node' => [
                    'node_code' => $endNode->node_code,
                    'snap_distance_m' => round($endNode->distance, 1),
                ],
                'result' => [
                    'total_distance_m' => round($result['distance'], 2),
                    'total_distance_km' => round($result['distance'] / 1000, 3),
                    'path_node_count' => count($result['path']),
                ],
                'edge_details' => $edgeDetails,
                'debug_log' => $result['debug_log'] ?? [],
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'status' => false,
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ], 500);
        }
    }

}
