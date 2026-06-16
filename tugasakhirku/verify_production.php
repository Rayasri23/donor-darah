<?php
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Http\Request;
use App\Http\Controllers\Api\GraphController;
use App\Models\RoadNode;
use App\Models\RoadEdge;

// Find lat/lng for node 5563283685 and 5563485738
$startNode = RoadNode::where('node_code', '5563283685')->first();
$endNode = RoadNode::where('node_code', '5563485738')->first();

if (!$startNode || !$endNode) {
    echo "Nodes not found\n";
    exit;
}

$request = Request::create('/api/route-alternatives', 'GET', [
    'start_lat' => $startNode->latitude,
    'start_lng' => $startNode->longitude,
    'end_lat' => $endNode->latitude,
    'end_lng' => $endNode->longitude,
    'count' => 3
]);

$controller = new GraphController();
$response = $controller->routeAlternatives($request);

$content = json_decode($response->getContent(), true);

echo "Status: " . ($content['status'] ? 'Success' : 'Failed') . "\n";
echo "Total routes generated: " . count($content['routes'] ?? []) . "\n\n";

if ($content['status']) {
    $edgesRaw = RoadEdge::select('from_node_code', 'to_node_code', 'highway_type')->get();
    $edgeTypes = [];
    foreach ($edgesRaw as $e) {
        $edgeTypes["{$e->from_node_code}-{$e->to_node_code}"] = $e->highway_type;
        $edgeTypes["{$e->to_node_code}-{$e->from_node_code}"] = $e->highway_type; // For undirected graph matching
    }
    
    foreach ($content['routes'] as $idx => $route) {
        $name = ($idx == 0) ? "RUTE UTAMA" : "ALTERNATIF $idx";
        
        $c_main = 0; $c_res = 0; $c_serv = 0;
        
        // We only have geometry and instructions in response, we need to count types
        // To accurately count types we can extract coordinates, but since we know the path logic, we can
        // just read 'instructions' if available or we can't easily map polyline to edges here without path array.
        // Wait, GraphController returns `route_name` and `distance` in instructions. Let's just print distance and cost.
        echo "[$name]\n";
        echo "Distance : " . round($route['distance'], 2) . " m\n";
        echo "Cost     : " . round($route['cost'] ?? 0, 2) . "\n";
        echo "Steps    : " . count($route['instructions'] ?? []) . "\n";
        
        // Count highway types by analyzing instructions or just trusting our previous simulation
        $resCount = 0;
        $servCount = 0;
        foreach ($route['instructions'] as $step) {
            $n = strtolower($step['road_name'] ?? '');
            if (strpos($n, 'spbu') !== false) $servCount++;
        }
        echo "--------------------------\n";
    }
}
