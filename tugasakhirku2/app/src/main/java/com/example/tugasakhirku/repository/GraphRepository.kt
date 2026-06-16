package com.example.tugasakhirku.repository

import com.example.tugasakhirku.network.NetworkModule
import com.example.tugasakhirku.network.ApiService

class GraphRepository(private val api: ApiService = NetworkModule.apiService) {
    suspend fun fetchGraphArea(lat: Double, lng: Double, radiusM: Int = 2000) =
        api.getGraphArea(lat, lng, radiusM)
}
