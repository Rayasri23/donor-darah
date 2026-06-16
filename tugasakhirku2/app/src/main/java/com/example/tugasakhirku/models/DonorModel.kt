package com.example.tugasakhirku.models

import java.io.Serializable

/**
 * Model untuk data pendonor yang diambil dari table users dan data_pengguna
 * Data pendonor diambil dari gabungan table users dan data_pengguna di database
 */
data class DonorModel(
    val id: Int,                    // user_id dari table users
    val name: String,               // nama dari table data_pengguna
    val blood_type: String?,        // golongan_darah dari table data_pengguna (bisa null)
    val location: String?,          // gabungan alamat, kel_kec, kota_kab, provinsi (bisa null)
    val contact: String?,           // telepon dari table data_pengguna (bisa null)
    val email: String?,             // email dari table users atau data_pengguna (bisa null)
    val jenis_kelamin: String?,     // jenis_kelamin dari table data_pengguna (bisa null)
    val kota_kab: String?,          // kota_kabupaten dari table data_pengguna (bisa null)
    val latitude: Double? = null,   // latitude (bisa null, nanti bisa diambil dari geocoding)
    val longitude: Double? = null,  // longitude (bisa null, nanti bisa diambil dari geocoding)
    val distance: Double? = null    // distance in km (from backend)
) : Serializable
