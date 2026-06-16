package com.example.tugasakhirku.routing

import kotlin.math.*

fun haversineMeters(
    lat1: Double, lng1: Double,
    lat2: Double, lng2: Double
): Double {
    val R = 6371000.0
    val dLat = Math.toRadians(lat2 - lat1)
    val dLng = Math.toRadians(lng2 - lng1)

    val a = sin(dLat / 2).pow(2) +
            cos(Math.toRadians(lat1)) *
            cos(Math.toRadians(lat2)) *
            sin(dLng / 2).pow(2)

    return 2 * R * atan2(sqrt(a), sqrt(1 - a))
}
