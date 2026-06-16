<?php
$data = json_decode(file_get_contents('tapak_kuda_edges.json'), true);
foreach($data as $e) { 
    echo "{$e['id']} {$e['type']} {$e['name']} len:{$e['length']} mult:{$e['mult']} cost:{$e['cost']} cross:{$e['cross_spbu']}\n"; 
}
