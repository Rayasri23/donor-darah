<?php

namespace App\Services;

class DijkstraService
{
    /**
     * Dijkstra dengan pre-built adjacency list (lebih cepat karena graph sudah dibangun).
     * 
     * @param array  $graph  Adjacency list [node => [neighbor => weight, ...], ...]
     * @param string $start  Node code awal
     * @param string $end    Node code tujuan
     * @param bool   $debug  Jika true, kumpulkan log iterasi untuk verifikasi
     * @return array ['distance' => float, 'path' => array, 'debug_log' => array (opsional)]
     */
    public function shortestPathWithGraph(array $graph, string $start, string $end, bool $debug = false)
    {
        $dist = [];
        $prev = [];
        $visited = [];
        $debugLog = [];
        $iteration = 0;

        $dist[$start] = 0;

        // Gunakan SplPriorityQueue sebagai min-heap
        $queue = new \SplPriorityQueue();
        $queue->setExtractFlags(\SplPriorityQueue::EXTR_BOTH);
        $queue->insert($start, 0);

        while (!$queue->isEmpty()) {
            $top = $queue->extract();
            $u = $top['data'];

            // Skip jika node sudah pernah dikunjungi
            if (isset($visited[$u])) continue;
            $visited[$u] = true;
            $iteration++;

            $currentDist = $dist[$u];

            if ($debug && $iteration <= 200) {
                $iterLog = [
                    'iteration' => $iteration,
                    'node' => $u,
                    'distance_m' => round($currentDist, 2),
                    'relaxations' => [],
                ];
            }

            // Berhenti jika sudah sampai tujuan
            if ($u === $end) {
                if ($debug && $iteration <= 200) {
                    $iterLog['note'] = 'DESTINATION REACHED';
                    $debugLog[] = $iterLog;
                }
                break;
            }

            if (!isset($graph[$u])) {
                if ($debug && $iteration <= 200) {
                    $iterLog['note'] = 'No outgoing edges';
                    $debugLog[] = $iterLog;
                }
                continue;
            }

            foreach ($graph[$u] as $v => $weight) {
                if (isset($visited[$v])) continue;

                $alt = $dist[$u] + $weight;
                $oldDist = $dist[$v] ?? INF;

                // --- AUDIT RUNTIME INJEKSI ---
                if ($u === '5560872389') {
                    \Log::info("DIJKSTRA RUNTIME AUDIT", [
                        'NODE' => $u,
                        'NEIGHBOR' => $v,
                        'weight' => $weight,
                        'alt_cost' => $alt
                    ]);
                }
                // -----------------------------

                if ($alt < $oldDist) {
                    $dist[$v] = $alt;
                    $prev[$v] = $u;
                    // Negatif karena SplPriorityQueue adalah max-heap
                    // → negatif membuatnya jadi min-heap
                    $queue->insert($v, -$alt);

                    if ($debug && $iteration <= 200) {
                        $iterLog['relaxations'][] = [
                            'neighbor' => $v,
                            'edge_weight_m' => round($weight, 2),
                            'old_distance_m' => is_infinite($oldDist) ? 'INF' : round($oldDist, 2),
                            'new_distance_m' => round($alt, 2),
                            'updated' => true,
                        ];
                    }
                } else {
                    if ($debug && $iteration <= 200) {
                        $iterLog['relaxations'][] = [
                            'neighbor' => $v,
                            'edge_weight_m' => round($weight, 2),
                            'candidate_m' => round($alt, 2),
                            'current_best_m' => round($oldDist, 2),
                            'updated' => false,
                        ];
                    }
                }
            }

            if ($debug && $iteration <= 200) {
                $debugLog[] = $iterLog;
            }
        }

        // Reconstruct path
        $path = [];
        $u = $end;
        while ($u !== null) {
            array_unshift($path, $u);
            $u = $prev[$u] ?? null;
        }

        $result = [
            'distance' => $dist[$end] ?? INF,
            'path' => $path,
        ];

        if ($debug) {
            $result['debug_log'] = $debugLog;
            $result['total_iterations'] = $iteration;
            $result['total_nodes_visited'] = count($visited);
        }

        return $result;
    }

    /**
     * Find K shortest (alternative) paths using penalty-based Dijkstra.
     * 
     * Uses in-place graph modification with undo log to avoid memory-heavy copy.
     * Penalizes edges of found paths to force Dijkstra to find different routes.
     * Only penalizes the middle portion of the path to avoid unnatural
     * detours near start/end points.
     */
    public function findKShortestPaths(array &$graph, string $start, string $end, int $k = 3, array $distGraph = null): array
    {
        $routes = [];
        $penaltyFactor = 1.15;
        $undoLog = []; // Track original weights for restoration
        
        $maxAttempts = 30; // Generate up to 30 candidates to ensure wide search space
        $candidates = [];
        $originalGraph = $graph; // Save unpenalized original graph for pure cost ranking

        $mainPath = null;

        for ($i = 0; $i < $maxAttempts; $i++) {
            $result = $this->shortestPathWithGraph($graph, $start, $end);

            // No path found
            if (empty($result['path']) || count($result['path']) < 2 || is_infinite($result['distance'])) {
                break;
            }

            $path = $result['path'];
            $pathLen = count($path) - 1;

            // Calculate Original Cost & True Distance
            $origCost = 0;
            $trueDist = 0;
            for ($j = 0; $j < $pathLen; $j++) {
                $u = $path[$j];
                $v = $path[$j + 1];
                $origCost += $originalGraph[$u][$v] ?? $originalGraph[$v][$u] ?? 0;
                
                if ($distGraph !== null) {
                    $trueDist += $distGraph[$u][$v] ?? $distGraph[$v][$u] ?? 0;
                } else {
                    $trueDist += $originalGraph[$u][$v] ?? $originalGraph[$v][$u] ?? 0;
                }
            }

            if ($i === 0) {
                // First iteration is always the absolute shortest path (Main Route)
                $mainPath = $path;
                $candidates[] = [
                    'path' => $path,
                    'distance' => $trueDist,
                    'cost' => $origCost, // Used for ranking
                    'penalized_cost' => $result['distance'],
                    'overlap_with_main' => 100, // Itself
                    'overlap_ratio' => 1.0
                ];
            } else {
                // Check Overlap with Main Route (Max 85%, Min 3 diff edges)
                $sharedNodes = count(array_intersect($path, $mainPath));
                $sharedEdges = max(0, $sharedNodes - 1);
                $overlapWithMain = $sharedEdges / $pathLen;
                $diffEdges = $pathLen - $sharedEdges;

                if ($overlapWithMain <= 0.85 && $diffEdges >= 3) {
                    
                    // Check Overlap between Alternatives (Max 95%)
                    $isDuplicate = false;
                    foreach ($candidates as $existing) {
                        if ($existing['overlap_with_main'] == 100) continue; // skip comparing with main route here
                        
                        $olNodes = count(array_intersect($path, $existing['path']));
                        $mlNodes = max(count($path), count($existing['path']));
                        
                        if ($mlNodes > 0 && ($olNodes / $mlNodes) > 0.95) {
                            $isDuplicate = true;
                            break;
                        }
                    }

                    if (!$isDuplicate) {
                        $candidates[] = [
                            'path' => $path,
                            'distance' => $trueDist,
                            'cost' => $origCost,
                            'penalized_cost' => $result['distance'],
                            'overlap_with_main' => round($overlapWithMain * 100),
                            'overlap_ratio' => $overlapWithMain
                        ];
                    }
                }
            }

            // Penalize only the MIDDLE portion of the path (skip first/last 10% of edges)
            $skipEdges = max(1, (int)floor($pathLen * 0.10));
            $penaltyStart = $skipEdges;
            $penaltyEnd = $pathLen - $skipEdges;

            for ($j = 0; $j < $pathLen; $j++) {
                if ($j < $penaltyStart || $j >= $penaltyEnd) continue;

                $u = $path[$j];
                $v = $path[$j + 1];

                if (isset($graph[$u][$v])) {
                    if (!isset($undoLog["$u|$v"])) {
                        $undoLog["$u|$v"] = $graph[$u][$v];
                    }
                    $graph[$u][$v] *= $penaltyFactor;
                }
                if (isset($graph[$v][$u])) {
                    if (!isset($undoLog["$v|$u"])) {
                        $undoLog["$v|$u"] = $graph[$v][$u];
                    }
                    $graph[$v][$u] *= $penaltyFactor;
                }
            }
        }

        // Restore original weights from undo log
        foreach ($undoLog as $key => $originalWeight) {
            [$u, $v] = explode('|', $key);
            $graph[$u][$v] = $originalWeight;
        }

        // Rank Candidates
        // 1. originalCost ASC
        // 2. distance ASC
        // 3. overlap ASC
        
        $mainCandidate = array_shift($candidates); // Extract main route
        
        usort($candidates, function($a, $b) {
            if (abs($a['cost'] - $b['cost']) > 0.001) {
                return $a['cost'] <=> $b['cost'];
            }
            if (abs($a['distance'] - $b['distance']) > 0.001) {
                return $a['distance'] <=> $b['distance'];
            }
            return $a['overlap_ratio'] <=> $b['overlap_ratio'];
        });

        // Combine Main + K-1 Alternatives
        if ($mainCandidate) {
            $routes[] = $mainCandidate;
        }
        
        // Return up to $k routes total (including main)
        for ($i = 0; $i < ($k - 1) && $i < count($candidates); $i++) {
            $routes[] = $candidates[$i];
        }

        return $routes;
    }

    /**
     * Dijkstra dari raw edges (backward compatible)
     */
    public function shortestPath(array $nodes, array $edges, string $start, string $end)
    {
        // Build adjacency list dari edges
        $graph = [];
        foreach ($edges as $edge) {
            $from = $edge['from_node_code'];
            $to   = $edge['to_node_code'];
            $w    = $edge['weight'];

            $graph[$from][$to] = $w;

            if (!$edge['one_way']) {
                $graph[$to][$from] = $w;
            }
        }

        return $this->shortestPathWithGraph($graph, $start, $end);
    }
}
