package com.example.tugasakhirku.routing

import java.util.PriorityQueue

fun dijkstra(
    start: String,
    end: String,
    graph: Map<String, List<GraphEdge>>
): List<String> {

    val dist = mutableMapOf<String, Double>()
    val prev = mutableMapOf<String, String?>()

    graph.keys.forEach {
        dist[it] = Double.POSITIVE_INFINITY
        prev[it] = null
    }
    dist[start] = 0.0

    val pq = PriorityQueue(compareBy<Pair<String, Double>> { it.second })
    pq.add(start to 0.0)

    while (pq.isNotEmpty()) {
        val (u, _) = pq.poll()
        if (u == end) break

        for (edge in graph[u] ?: emptyList()) {
            val alt = dist[u]!! + edge.weight
            if (alt < (dist[edge.to] ?: Double.POSITIVE_INFINITY)) {
                dist[edge.to] = alt
                prev[edge.to] = u
                pq.add(edge.to to alt)
            }
        }
    }

    val path = mutableListOf<String>()
    var cur: String? = end
    while (cur != null) {
        path.add(0, cur)
        cur = prev[cur]
    }

    return if (path.firstOrNull() == start) path else emptyList()
}
