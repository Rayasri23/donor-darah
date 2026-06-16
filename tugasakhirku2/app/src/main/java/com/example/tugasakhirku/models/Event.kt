package com.example.tugasakhirku.models

import java.io.Serializable


data class Event(
    val id: Int,
    val nama: String,
    val penyelenggara: String? = null,
    val tanggal: String,
    val waktu: String,
    val lokasi: String? = null,
    val lokasi_nama: String? = null,
    val latitude: Double? = null,
    val longitude: Double? = null
) : Serializable
