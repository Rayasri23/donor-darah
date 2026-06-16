<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use App\Services\DijkstraService;

/**
 * Unit Test Algoritma Dijkstra - Backend (PHP/Laravel)
 * Pengujian untuk Skripsi - BAB IV Hasil dan Pembahasan
 *
 * Jalankan: php artisan test --filter=DijkstraServiceTest
 *
 * Metrik yang diuji:
 * 1. Correctness - Jalur terpendek benar
 * 2. Optimality - Jarak optimal
 * 3. K-Shortest Paths - Rute alternatif
 * 4. Edge Cases - Kasus khusus
 * 5. Performance - Waktu eksekusi
 */
class DijkstraServiceTest extends TestCase
{
    private DijkstraService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new DijkstraService();
    }

    /**
     * Helper: Build adjacency list dari edge list
     */
    private function buildGraph(array $edges, bool $bidirectional = true): array
    {
        $graph = [];
        foreach ($edges as [$from, $to, $weight]) {
            $graph[$from][$to] = $weight;
            if ($bidirectional) {
                $graph[$to][$from] = $weight;
            }
        }
        return $graph;
    }

    // ============================================================
    // TEST 1: Graph Sederhana - Jalur Terpendek
    // ============================================================
    /**
     * Graph:
     *   A --10-- B --10-- C
     *   |                  |
     *   25                 5
     *   |                  |
     *   D ------15------- E
     *
     * Jalur A→E: A→B→C→E = 10+10+5 = 25 (terpendek)
     */
    public function test_1_simple_graph_shortest_path(): void
    {
        $graph = $this->buildGraph([
            ['A', 'B', 10],
            ['B', 'C', 10],
            ['A', 'D', 25],
            ['C', 'E', 5],
            ['D', 'E', 15],
        ]);

        $result = $this->service->shortestPathWithGraph($graph, 'A', 'E');

        $this->assertEquals(['A', 'B', 'C', 'E'], $result['path']);
        $this->assertEquals(25, $result['distance']);
    }

    // ============================================================
    // TEST 2: Graph Linear
    // ============================================================
    public function test_2_linear_graph(): void
    {
        $graph = $this->buildGraph([
            ['N1', 'N2', 5],
            ['N2', 'N3', 3],
            ['N3', 'N4', 7],
        ]);

        $result = $this->service->shortestPathWithGraph($graph, 'N1', 'N4');

        $this->assertEquals(['N1', 'N2', 'N3', 'N4'], $result['path']);
        $this->assertEquals(15, $result['distance']);
    }

    // ============================================================
    // TEST 3: Multiple Paths - Pilih Terpendek
    // ============================================================
    public function test_3_multiple_paths_choose_shortest(): void
    {
        $graph = $this->buildGraph([
            ['A', 'B', 1],
            ['B', 'D', 1],
            ['A', 'C', 1],
            ['C', 'D', 5],
        ]);

        $result = $this->service->shortestPathWithGraph($graph, 'A', 'D');

        $this->assertEquals(['A', 'B', 'D'], $result['path']);
        $this->assertEquals(2, $result['distance']);
    }

    // ============================================================
    // TEST 4: Start = End
    // ============================================================
    public function test_4_start_equals_end(): void
    {
        $graph = $this->buildGraph([
            ['A', 'B', 10],
        ]);

        $result = $this->service->shortestPathWithGraph($graph, 'A', 'A');

        $this->assertEquals(['A'], $result['path']);
        $this->assertEquals(0, $result['distance']);
    }

    // ============================================================
    // TEST 5: Disconnected Graph
    // ============================================================
    public function test_5_disconnected_graph(): void
    {
        $graph = $this->buildGraph([
            ['A', 'B', 5],
            ['C', 'D', 5],
        ]);

        $result = $this->service->shortestPathWithGraph($graph, 'A', 'D');

        // Jika tidak ada jalur, distance harus INF
        $this->assertTrue(is_infinite($result['distance']));
    }

    // ============================================================
    // TEST 6: Graph Directed (One-Way)
    // ============================================================
    public function test_6_directed_graph(): void
    {
        $graph = $this->buildGraph([
            ['A', 'B', 5],
            ['B', 'C', 3],
            ['C', 'A', 10],
        ], bidirectional: false);

        $result = $this->service->shortestPathWithGraph($graph, 'A', 'C');

        $this->assertEquals(['A', 'B', 'C'], $result['path']);
        $this->assertEquals(8, $result['distance']);
    }

    // ============================================================
    // TEST 7: Graph Kompleks - Verifikasi Optimalitas
    // ============================================================
    /**
     * Graph:
     *   A --1-- B --4-- E
     *   |       |       |
     *   3       2       1
     *   |       |       |
     *   C --1-- D --1-- F
     *
     * Jalur A→F:
     *   A→B→E→F = 1+4+1 = 6
     *   A→B→D→F = 1+2+1 = 4 ← TERPENDEK
     *   A→C→D→F = 3+1+1 = 5
     */
    public function test_7_complex_graph_optimality(): void
    {
        $graph = $this->buildGraph([
            ['A', 'B', 1],
            ['B', 'E', 4],
            ['E', 'F', 1],
            ['A', 'C', 3],
            ['C', 'D', 1],
            ['B', 'D', 2],
            ['D', 'F', 1],
        ]);

        $result = $this->service->shortestPathWithGraph($graph, 'A', 'F');

        $this->assertEquals(['A', 'B', 'D', 'F'], $result['path']);
        $this->assertEquals(4, $result['distance']);
    }

    // ============================================================
    // TEST 8: Konsistensi Bolak-Balik (Undirected)
    // ============================================================
    public function test_8_bidirectional_consistency(): void
    {
        $graph = $this->buildGraph([
            ['A', 'B', 10],
            ['B', 'C', 5],
            ['A', 'C', 20],
            ['C', 'D', 8],
        ]);

        $forward = $this->service->shortestPathWithGraph($graph, 'A', 'D');
        $backward = $this->service->shortestPathWithGraph($graph, 'D', 'A');

        $this->assertEquals($forward['distance'], $backward['distance']);
        $this->assertEquals($forward['path'], array_reverse($backward['path']));
    }

    // ============================================================
    // TEST 9: K-Shortest Paths - Rute Alternatif
    // ============================================================
    public function test_9_k_shortest_paths(): void
    {
        $graph = $this->buildGraph([
            ['A', 'B', 1],
            ['B', 'E', 1],  // Rute 1: A→B→E = 2
            ['A', 'C', 2],
            ['C', 'E', 2],  // Rute 2: A→C→E = 4
            ['A', 'D', 3],
            ['D', 'E', 3],  // Rute 3: A→D→E = 6
        ]);

        $routes = $this->service->findKShortestPaths($graph, 'A', 'E', 3);

        $this->assertGreaterThanOrEqual(1, count($routes), 'Harus ada minimal 1 rute');
        $this->assertLessThanOrEqual(3, count($routes), 'Maksimal 3 rute');

        // Rute pertama harus yang terpendek
        $this->assertEquals(2, $routes[0]['distance']);

        // Rute harus terurut berdasarkan jarak
        for ($i = 1; $i < count($routes); $i++) {
            $this->assertGreaterThanOrEqual(
                $routes[$i - 1]['distance'],
                $routes[$i]['distance'],
                'Rute harus terurut ascending'
            );
        }
    }

    // ============================================================
    // TEST 10: Performance - Grid 50x50 (2500 nodes)
    // ============================================================
    public function test_10_performance_large_grid(): void
    {
        $size = 50;
        $graph = [];

        for ($i = 0; $i < $size; $i++) {
            for ($j = 0; $j < $size; $j++) {
                $node = "N" . ($i * $size + $j);
                if ($j < $size - 1) {
                    $right = "N" . ($i * $size + $j + 1);
                    $graph[$node][$right] = 1.0;
                    $graph[$right][$node] = 1.0;
                }
                if ($i < $size - 1) {
                    $down = "N" . (($i + 1) * $size + $j);
                    $graph[$node][$down] = 1.0;
                    $graph[$down][$node] = 1.0;
                }
            }
        }

        $start = microtime(true);
        $result = $this->service->shortestPathWithGraph($graph, 'N0', 'N' . ($size * $size - 1));
        $elapsed = (microtime(true) - $start) * 1000;

        $this->assertNotEmpty($result['path']);
        $this->assertEquals(98, $result['distance']); // 50+50-2 = 98 edges
        $this->assertEquals(99, count($result['path'])); // 99 nodes

        echo "\nGrid 50x50 (2500 nodes): {$elapsed}ms\n";
        $this->assertLessThan(1000, $elapsed, 'Harus selesai dalam 1 detik');
    }

    // ============================================================
    // TEST 11: Performance - Random Graph 5000 nodes
    // ============================================================
    public function test_11_performance_random_5000(): void
    {
        srand(42);
        $nodeCount = 5000;
        $graph = [];

        // Chain untuk memastikan connected
        for ($i = 0; $i < $nodeCount - 1; $i++) {
            $w = rand(1, 100);
            $graph["N$i"]["N" . ($i + 1)] = $w;
            $graph["N" . ($i + 1)]["N$i"] = $w;
        }

        // Random edges
        for ($i = 0; $i < 15000; $i++) {
            $from = "N" . rand(0, $nodeCount - 1);
            $to = "N" . rand(0, $nodeCount - 1);
            if ($from !== $to) {
                $w = rand(1, 100);
                $graph[$from][$to] = $w;
                $graph[$to][$from] = $w;
            }
        }

        $start = microtime(true);
        $result = $this->service->shortestPathWithGraph($graph, 'N0', 'N' . ($nodeCount - 1));
        $elapsed = (microtime(true) - $start) * 1000;

        $this->assertNotEmpty($result['path']);
        $this->assertFalse(is_infinite($result['distance']));

        echo "\nRandom graph 5000 nodes: {$elapsed}ms, distance: {$result['distance']}, path: " . count($result['path']) . " nodes\n";
        $this->assertLessThan(5000, $elapsed, 'Harus selesai dalam 5 detik');
    }

    // ============================================================
    // TEST 12: Simulasi Node Code Format (seperti data real)
    // ============================================================
    public function test_12_real_node_code_format(): void
    {
        $graph = $this->buildGraph([
            ['N0000001', 'N0000002', 150.5],
            ['N0000002', 'N0000003', 200.3],
            ['N0000003', 'N0000004', 180.7],
            ['N0000001', 'N0000005', 500.0],
            ['N0000005', 'N0000004', 100.0],
        ]);

        $result = $this->service->shortestPathWithGraph($graph, 'N0000001', 'N0000004');

        // Via N2,N3: 150.5+200.3+180.7 = 531.5
        // Via N5: 500+100 = 600
        $this->assertEquals(['N0000001', 'N0000002', 'N0000003', 'N0000004'], $result['path']);
        $this->assertEqualsWithDelta(531.5, $result['distance'], 0.01);
    }

    // ============================================================
    // TEST 13: shortestPath() dari raw edges (backward compatible)
    // ============================================================
    public function test_13_shortest_path_from_raw_edges(): void
    {
        $nodes = []; // Not used in current implementation
        $edges = [
            ['from_node_code' => 'A', 'to_node_code' => 'B', 'weight' => 10, 'one_way' => false],
            ['from_node_code' => 'B', 'to_node_code' => 'C', 'weight' => 5, 'one_way' => false],
            ['from_node_code' => 'A', 'to_node_code' => 'C', 'weight' => 20, 'one_way' => false],
        ];

        $result = $this->service->shortestPath($nodes, $edges, 'A', 'C');

        $this->assertEquals(['A', 'B', 'C'], $result['path']);
        $this->assertEquals(15, $result['distance']);
    }

    // ============================================================
    // TEST 14: One-Way Edge dari raw edges
    // ============================================================
    public function test_14_one_way_raw_edges(): void
    {
        $edges = [
            ['from_node_code' => 'A', 'to_node_code' => 'B', 'weight' => 5, 'one_way' => true],
            ['from_node_code' => 'B', 'to_node_code' => 'C', 'weight' => 3, 'one_way' => true],
        ];

        // A→C harus bisa (A→B→C)
        $result1 = $this->service->shortestPath([], $edges, 'A', 'C');
        $this->assertEquals(['A', 'B', 'C'], $result1['path']);

        // C→A tidak bisa (one-way)
        $result2 = $this->service->shortestPath([], $edges, 'C', 'A');
        $this->assertTrue(is_infinite($result2['distance']));
    }

    // ============================================================
    // TEST 15: K-Shortest Paths - Tidak Boleh Duplikat
    // ============================================================
    public function test_15_k_shortest_no_duplicates(): void
    {
        $graph = $this->buildGraph([
            ['A', 'B', 1],
            ['B', 'C', 1],
            ['C', 'F', 1],  // Rute 1: A→B→C→F = 3
            ['A', 'D', 2],
            ['D', 'E', 2],
            ['E', 'F', 2],  // Rute 2: A→D→E→F = 6
            ['B', 'E', 3],  // Extra edge
        ]);

        $routes = $this->service->findKShortestPaths($graph, 'A', 'F', 3);

        // Check no duplicate paths
        $pathStrings = [];
        foreach ($routes as $route) {
            $pathStr = implode('->', $route['path']);
            $this->assertNotContains($pathStr, $pathStrings, "Rute duplikat: $pathStr");
            $pathStrings[] = $pathStr;
        }
    }
}
