package com.example.tugasakhirku.models

import java.io.Serializable

data class LocationSuggestion(
    val name: String,
    val address: String,
    val latitude: Double,
    val longitude: Double
) : Serializable

