package com.example.tugasakhirku.network

import com.example.tugasakhirku.models.UserData

data class RegisterResponse(
    val status: Boolean,
    val message: String,
    val data: UserData?
)

