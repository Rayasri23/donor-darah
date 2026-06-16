package com.example.tugasakhirku.network

/**
 * Request body untuk mengirim FCM token ke server
 */
data class FcmTokenRequest(
    val fcm_token: String
)
