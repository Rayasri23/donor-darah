<?php

$query = '[out:json];
node(5560872385);
way(bn);
out geom;';

$options = [
    'http' => [
        'header'  => "Content-type: application/x-www-form-urlencoded\r\nUser-Agent: Antigravity-Audit/1.0\r\n",
        'method'  => 'POST',
        'content' => http_build_query(['data' => $query]),
    ],
];
$context  = stream_context_create($options);
$result = file_get_contents('https://overpass-api.de/api/interpreter', false, $context);
if ($result === FALSE) {
    echo "Error querying Overpass API";
} else {
    file_put_contents('osm_way.json', $result);
    echo "OSM data saved.";
}
