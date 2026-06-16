// EventApiResponse.kt
package com.example.tugasakhirku.network

import com.example.tugasakhirku.models.Event



data class EventApiResponse(
    val status: Boolean,
    val message: String?,
    val data: List<Event>
)








