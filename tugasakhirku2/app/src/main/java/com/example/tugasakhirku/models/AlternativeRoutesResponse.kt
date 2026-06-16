package com.example.tugasakhirku.models

data class AlternativeRoutesResponse(
    val status: Boolean,
    val routes: List<AlternativeRoute>,
    val count: Int
)

data class AlternativeRoute(
    val route_index: Int,
    val distance_m: Double,
    val eta_minutes: Int? = null,
    val path: List<String>,
    val coordinates: List<RouteCoordinate>
)
