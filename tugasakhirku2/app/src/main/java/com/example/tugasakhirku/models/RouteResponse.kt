package com.example.tugasakhirku.models

data class RouteResponse(
    val status: Boolean? = true,
    val distance_m: Double,
    val eta_minutes: Int? = null,
    val path: List<String>,
    val coordinates: List<RouteCoordinate>
)

data class RouteCoordinate(
    val lat: Double,
    val lng: Double
)
