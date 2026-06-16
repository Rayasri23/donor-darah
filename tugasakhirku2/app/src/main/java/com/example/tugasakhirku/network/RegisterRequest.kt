// LoginRequest.kt
package com.example.tugasakhirku.network

data class RegisterRequest(
    val name: String,
    val tempat_lahir: String?,
    val tanggal_lahir: String?,
    val jenis_kelamin: String?,
    val golongan_darah: String?,
    val email: String,
    val telepon: String?,
    val alamat: String,
    val kelurahan: String,
    val kecamatan: String,
    val provinsi: String,
    val kota_kab: String,
    val password: String,
    val password_confirmation: String
)

