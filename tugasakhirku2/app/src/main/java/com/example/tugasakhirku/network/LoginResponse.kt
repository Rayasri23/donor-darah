// LoginResponse.kt
package com.example.tugasakhirku.network

import com.example.tugasakhirku.models.UserData


data class LoginResponse(
    val status: Boolean,
    val message: String,
    val data: UserData?
)






