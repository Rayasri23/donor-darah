package com.example.tugasakhirku.models

data class UserData(
    val id: Int,
    val name: String,
    val email: String,
    val username: String?,
    val role: String,
    val token: String
)