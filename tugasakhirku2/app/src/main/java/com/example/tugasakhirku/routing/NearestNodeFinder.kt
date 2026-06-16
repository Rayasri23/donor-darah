package com.example.tugasakhirku.routing

import android.util.Log
import com.example.tugasakhirku.network.ApiNode

fun findNearestNodeCode(
    userLat: Double,
    userLng: Double,
    nodes: List<ApiNode>
): String? {
    if (nodes.isEmpty()) {
        Log.w("NearestNodeFinder", "Node list is empty!")
        return null
    }

    var minDist = Double.MAX_VALUE
    var nearest: String? = null

    for (n in nodes) {
        if (n.node_code == null) continue

        val d = haversineMeters(
            userLat, userLng,
            n.latitude, n.longitude
        )
        if (d < minDist) {
            minDist = d
            nearest = n.node_code
        }
    }

    Log.d("NearestNodeFinder", "Nearest node for ($userLat, $userLng): $nearest (${minDist.toInt()}m)")
    return nearest
}
