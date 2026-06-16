package com.example.tugasakhirku.routing

data class GraphNode(
    val id: Int,
    val nodeCode: String,
    val lat: Double,
    val lng: Double
)

data class GraphEdge(
    val from: String,
    val to: String,
    val weight: Double
)
