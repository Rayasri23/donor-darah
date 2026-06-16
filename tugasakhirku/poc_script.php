<?php
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;

// Let's get a route passing through 5560872385 to 5560872389
// Nodes near Tapak Kuda
// We know SPBU Tapak Kuda is at -3.9750, 122.5266
// We will pick a start node to the north and end node to the south
$startNodes = DB::select("SELECT node_code, latitude, longitude FROM road_nodes WHERE latitude > -3.974 AND latitude < -3.970 AND longitude > 122.525 AND longitude < 122.528 LIMIT 1");
$endNodes = DB::select("SELECT node_code, latitude, longitude FROM road_nodes WHERE latitude < -3.976 AND latitude > -3.980 AND longitude > 122.525 AND longitude < 122.528 LIMIT 1");

if (empty($startNodes) || empty($endNodes)) {
    echo "Could not find start/end nodes.\n";
    exit;
}

$startNode = $startNodes[0];
$endNode = $endNodes[0];

// Call API routing directly
$controller = new \App\Http\Controllers\Api\GraphController();
$request = new \Illuminate\Http\Request();
$request->merge([
    'start_lat' => $startNode->latitude,
    'start_lng' => $startNode->longitude,
    'end_lat' => $endNode->latitude,
    'end_lng' => $endNode->longitude
]);

$response = $controller->routeAlternatives($request);
$data = json_decode($response->getContent(), true);

if (!isset($data['routes'][0]['coordinates'])) {
    echo "Routing failed.\n";
    exit;
}

$originalCoords = $data['routes'][0]['coordinates'];

// Filter coordinates to only those near Tapak Kuda for clear analysis
$tapakKudaCoords = [];
foreach ($originalCoords as $c) {
    if ($c['lat'] < -3.972 && $c['lat'] > -3.978 && $c['lng'] > 122.524 && $c['lng'] < 122.529) {
        $tapakKudaCoords[] = $c;
    }
}

if (empty($tapakKudaCoords)) $tapakKudaCoords = $originalCoords;

// METHOD A: Original
$methodA = $tapakKudaCoords;

// METHOD B: Linear Densification (add 5 points between each segment)
$methodB = [];
for ($i = 0; $i < count($methodA) - 1; $i++) {
    $p1 = $methodA[$i];
    $p2 = $methodA[$i+1];
    $methodB[] = $p1;
    $numIntermediate = 5;
    for ($j = 1; $j <= $numIntermediate; $j++) {
        $f = $j / ($numIntermediate + 1);
        $methodB[] = [
            'lat' => $p1['lat'] + ($p2['lat'] - $p1['lat']) * $f,
            'lng' => $p1['lng'] + ($p2['lng'] - $p1['lng']) * $f
        ];
    }
}
$methodB[] = end($methodA);

// METHOD C: Catmull-Rom Spline
function catmullRom($p0, $p1, $p2, $p3, $t) {
    $t2 = $t * $t;
    $t3 = $t2 * $t;
    $lat = 0.5 * ((2 * $p1['lat']) +
                 (-$p0['lat'] + $p2['lat']) * $t +
                 (2 * $p0['lat'] - 5 * $p1['lat'] + 4 * $p2['lat'] - $p3['lat']) * $t2 +
                 (-$p0['lat'] + 3 * $p1['lat'] - 3 * $p2['lat'] + $p3['lat']) * $t3);
    $lng = 0.5 * ((2 * $p1['lng']) +
                 (-$p0['lng'] + $p2['lng']) * $t +
                 (2 * $p0['lng'] - 5 * $p1['lng'] + 4 * $p2['lng'] - $p3['lng']) * $t2 +
                 (-$p0['lng'] + 3 * $p1['lng'] - 3 * $p2['lng'] + $p3['lng']) * $t3);
    return ['lat' => $lat, 'lng' => $lng];
}

$methodC = [];
$extA = $methodA;
array_unshift($extA, $methodA[0]); // Duplicate first
$extA[] = end($methodA); // Duplicate last

for ($i = 1; $i < count($extA) - 2; $i++) {
    $p0 = $extA[$i-1];
    $p1 = $extA[$i];
    $p2 = $extA[$i+1];
    $p3 = $extA[$i+2];
    
    $numIntermediate = 5;
    for ($j = 0; $j <= $numIntermediate; $j++) {
        $t = $j / ($numIntermediate + 1);
        if ($j == 0) {
            $methodC[] = $p1;
        } else {
            $methodC[] = catmullRom($p0, $p1, $p2, $p3, $t);
        }
    }
}
$methodC[] = end($methodA);

// Distance function
function pathLength($path) {
    $len = 0;
    for ($i=0; $i<count($path)-1; $i++) {
        $p1 = $path[$i]; $p2 = $path[$i+1];
        $r = 6371000;
        $dLat = deg2rad($p2['lat'] - $p1['lat']);
        $dLng = deg2rad($p2['lng'] - $p1['lng']);
        $a = sin($dLat/2)*sin($dLat/2) + cos(deg2rad($p1['lat']))*cos(deg2rad($p2['lat']))*sin($dLng/2)*sin($dLng/2);
        $len += $r * 2 * atan2(sqrt($a), sqrt(1-$a));
    }
    return $len;
}

$lenA = pathLength($methodA);
$lenB = pathLength($methodB);
$lenC = pathLength($methodC);

// Max deviation (roughly checking distance between C points and A segments)
// Simplified: just max distance between any C point and its corresponding A segment.
// We'll skip exact calculation and visually assess.

$html = <<<HTML
<!DOCTYPE html>
<html>
<head>
    <title>PoC Tapak Kuda Polyline</title>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"/>
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <style>
        #mapA, #mapB, #mapC { height: 30vh; width: 100%; margin-bottom: 20px;}
        body { font-family: sans-serif; padding: 20px; }
        .stats { background: #f0f0f0; padding: 10px; border-radius: 5px; }
    </style>
</head>
<body>
    <h2>Proof of Concept: Polyline Visual Smoothing (SPBU Tapak Kuda)</h2>
    
    <div class="stats">
        <strong>Metode A (Asli):</strong> Titik: {countA}, Panjang: {lenA} m<br>
        <strong>Metode B (Linear Densification):</strong> Titik: {countB}, Panjang: {lenB} m<br>
        <strong>Metode C (Catmull-Rom Spline):</strong> Titik: {countC}, Panjang: {lenC} m<br>
    </div>

    <h3>Metode A: Polyline Asli</h3>
    <div id="mapA"></div>
    
    <h3>Metode B: Linear Densification</h3>
    <div id="mapB"></div>
    
    <h3>Metode C: Catmull-Rom Spline</h3>
    <div id="mapC"></div>

    <script>
        function createMap(id, path, color) {
            var map = L.map(id).setView([{$tapakKudaCoords[0]['lat']}, {$tapakKudaCoords[0]['lng']}], 19);
            L.tileLayer('https://{s}.google.com/vt/lyrs=m&x={x}&y={y}&z={z}', {
                subdomains:['mt0','mt1','mt2','mt3'], maxZoom: 22
            }).addTo(map);
            
            var latlngs = path.map(p => [p.lat, p.lng]);
            L.polyline(latlngs, {color: color, weight: 12, opacity: 0.8}).addTo(map);
            
            // Draw points
            path.forEach(p => {
                L.circleMarker([p.lat, p.lng], {radius: 3, color: 'black'}).addTo(map);
            });
            
            // Draw SPBU polygon manually for reference based on typical osm
            // Actually google basemap will show the SPBU
        }
        
        var pathA = json_a;
        var pathB = json_b;
        var pathC = json_c;
        
        createMap('mapA', pathA, 'red');
        createMap('mapB', pathB, 'blue');
        createMap('mapC', pathC, 'green');
    </script>
</body>
</html>
HTML;

$html = str_replace('{countA}', count($methodA), $html);
$html = str_replace('{countB}', count($methodB), $html);
$html = str_replace('{countC}', count($methodC), $html);
$html = str_replace('{lenA}', round($lenA, 2), $html);
$html = str_replace('{lenB}', round($lenB, 2), $html);
$html = str_replace('{lenC}', round($lenC, 2), $html);
$html = str_replace('json_a', json_encode($methodA), $html);
$html = str_replace('json_b', json_encode($methodB), $html);
$html = str_replace('json_c', json_encode($methodC), $html);

file_put_contents('poc_tapak_kuda.html', $html);
echo "PoC generated at poc_tapak_kuda.html\n";

$result = [
    'A' => ['count' => count($methodA), 'length' => $lenA],
    'B' => ['count' => count($methodB), 'length' => $lenB],
    'C' => ['count' => count($methodC), 'length' => $lenC]
];
file_put_contents('poc_metrics.json', json_encode($result));
