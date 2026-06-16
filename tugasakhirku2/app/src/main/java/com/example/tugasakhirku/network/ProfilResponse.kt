package com.example.tugasakhirku.network

data class ProfilResponse(
    val status: Boolean,
    val message: String?,
    val data: ProfilData?
)

data class ProfilData(
    val id: Int,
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
    val provinsi: String?
)
