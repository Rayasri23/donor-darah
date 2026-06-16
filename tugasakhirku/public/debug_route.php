<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$startLat = -3.9587755;
$startLng = 122.5078885;
$endLat = -3.9628107;
$endLng = 122.5419783;

$request = Illuminate\Http\Request::create('/api/route-alternatives', 'GET', [
    'start_lat' => $startLat, 'start_lng' => $startLng,
    'end_lat' => $endLat, 'end_lng' => $endLng, 'count' => 2
]);

$controller = app()->make(App\Http\Controllers\API\GraphController::class);
$response = $controller->routeAlternatives($request);
$json = json_decode($response->getContent(), true);

$route0 = json_encode($json['routes'][0]['coordinates']);
$route1 = json_encode($json['routes'][1]['coordinates'] ?? []);
?>
<!DOCTYPE html>
<html>
<head>
<title>Route Debug Map</title>
<style>
#map { height: 600px; width: 100%; }
body { font-family: Arial; margin: 10px; }
</style>
</head>
<body>
<h2>Route Debug - <?= count($json['routes'][0]['coordinates']) ?> titik (Rute 0), <?= count($json['routes'][1]['coordinates'] ?? []) ?> titik (Rute 1)</h2>
<div id="map"></div>
<script>
function initMap() {
    var map = new google.maps.Map(document.getElementById('map'), {
        zoom: 14, center: {lat: <?=$startLat?>, lng: <?=$startLng?>}
    });
    var route0 = <?=$route0?>;
    var route1 = <?=$route1?>;
    
    // Route 0 - green
    new google.maps.Polyline({
        path: route0, geodesic: true, strokeColor: '#4CAF50', strokeWeight: 5, map: map
    });
    // Route 1 - blue
    if (route1.length > 0) {
        new google.maps.Polyline({
            path: route1, geodesic: true, strokeColor: '#2196F3', strokeWeight: 4, map: map
        });
    }
    // Start marker
    new google.maps.Marker({position: {lat: <?=$startLat?>, lng: <?=$startLng?>}, map: map, label: 'S'});
    // End marker
    new google.maps.Marker({position: {lat: <?=$endLat?>, lng: <?=$endLng?>}, map: map, label: 'E'});
    
    // Fit bounds
    var bounds = new google.maps.LatLngBounds();
    route0.forEach(function(c) { bounds.extend(c); });
    map.fitBounds(bounds);
}
</script>
<script src="https://maps.googleapis.com/maps/api/js?key=AIzaSyBKFjKqlqAGCGaDkSSqi-gIdK41n7lJFkk&callback=initMap" async defer></script>
</body>
</html>
