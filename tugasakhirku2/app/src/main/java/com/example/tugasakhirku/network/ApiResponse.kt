package com.example.tugasakhirku.network

data class ApiResponse<T>(
    val status: Boolean,
    val message: String,
    val data: T
)
