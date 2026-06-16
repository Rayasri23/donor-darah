package com.example.tugasakhirku.routing

import com.example.tugasakhirku.network.ApiEdge
import com.example.tugasakhirku.network.ApiNode

fun buildNodeMap(apiNodes: List<ApiNode>): Map<String, GraphNode> {
    val m = mutableMapOf<String, GraphNode>()
    apiNodes.forEach { n ->
        val code = n.node_code ?: return@forEach
        m[code] = GraphNode(
            id = n.id,
            nodeCode = code,
            lat = n.latitude,
            lng = n.longitude
        )
    }
    return m
}

fun buildAdjacency(apiEdges: List<ApiEdge>): MutableMap<String, MutableList<GraphEdge>> {
    val graph = mutableMapOf<String, MutableList<GraphEdge>>()

    apiEdges.forEach { e ->
        val from = e.from_node_code ?: return@forEach
        val to = e.to_node_code ?: return@forEach
        val weight = e.weight ?: e.length_m ?: 0.0

        graph.getOrPut(from) { mutableListOf() }
            .add(GraphEdge(from, to, weight))

        // If not one-way, add reverse edge
        if (e.one_way != 1) {
            graph.getOrPut(to) { mutableListOf() }
                .add(GraphEdge(to, from, weight))
        }
    }
    return graph
}
