package com.example.tugasakhirku.network

data class ProfilRequest(
    val name: String,
    val email: String,
    val telepon: String?,
    val tempat_lahir: String?,
    val tanggal_lahir: String?,
    val jenis_kelamin: String?,
    val golongan_darah: String?,
    val alamat: String?,
    val kelurahan: String?,
    val kecamatan: String?,
    val kota_kab: String?,
    val provinsi: String?,
    val password: String? = null,
    val password_confirmation: String? = null
)

