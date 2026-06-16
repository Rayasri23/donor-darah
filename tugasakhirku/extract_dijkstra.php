<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;
use App\Services\DijkstraService;

function getSubgraph($targetNodeCode, $radiusNodes = 6) {
    // Get edges coming into the target node, and so on, to build a small graph of ~6 nodes
    $nodes = [$targetNodeCode];
    $edges = [];
    $queue = [$targetNodeCode];
    $visited = [$targetNodeCode => true];
    
    while(count($queue) > 0 && count($nodes) < $radiusNodes) {
        $curr = array_shift($queue);
        // Find edges where target is $curr
        $incoming = DB::select("SELECT from_node_code, to_node_code, length_m as weight FROM road_edges WHERE to_node_code = ? LIMIT 3", [$curr]);
        foreach($incoming as $e) {
            $edges[] = [
                'from' => $e->from_node_code,
                'to' => $e->to_node_code,
                'weight' => round($e->weight, 2)
            ];
            if (!isset($visited[$e->from_node_code])) {
                $visited[$e->from_node_code] = true;
                $nodes[] = $e->from_node_code;
                $queue[] = $e->from_node_code;
            }
        }
    }
    
    return [
        'nodes' => $nodes,
        'edges' => $edges
    ];
}

// 1. RSUD Bahteramas gateway node
$gwBahteramas = DB::selectOne("SELECT node_code FROM destination_gateways WHERE destination_name LIKE '%Bahteramas%'");
if ($gwBahteramas) {
    echo "=== Kasus 1: RSUD Bahteramas ===\n";
    $sub1 = getSubgraph($gwBahteramas->node_code, 6);
    echo "Target Node: {$gwBahteramas->node_code}\n";
    print_r($sub1);
}

// 2. RSUD Kota Kendari
$gwKota = DB::selectOne("SELECT node_code FROM destination_gateways WHERE destination_name LIKE '%Kota Kendari%'");
if ($gwKota) {
    echo "=== Kasus 2: RSUD Kota Kendari ===\n";
    $sub2 = getSubgraph($gwKota->node_code, 6);
    echo "Target Node: {$gwKota->node_code}\n";
    print_r($sub2);
}

// 3. RS PMI (or some other hospital)
$gwPMI = DB::selectOne("SELECT node_code FROM destination_gateways WHERE destination_name LIKE '%PMI%' OR destination_name LIKE '%UTD%' LIMIT 1");
if ($gwPMI) {
    echo "=== Kasus 3: PMI / UTD ===\n";
    $sub3 = getSubgraph($gwPMI->node_code, 6);
    echo "Target Node: {$gwPMI->node_code}\n";
    print_r($sub3);
}

// 10 test cases
$pois = DB::select("SELECT name, latitude, longitude FROM osm_locations WHERE type='hospital' OR type='clinic' LIMIT 10");
echo "\n=== 10 KASUS ===\n";
foreach($pois as $p) {
    echo "{$p->name}|{$p->latitude},{$p->longitude}\n";
}

