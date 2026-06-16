package com.example.tugasakhirku.network

// ======================
// REQUEST KE BACKEND
// ======================
data class DonationRequest(
    val donor_id: Int,
    val message: String?,
    val location: String?,
    val requester_lat: Double?,
    val requester_lng: Double?,
    val donor_lat: Double?,
    val donor_lng: Double?
)


// ======================
// RESPONSE DONOR (TERIMA / TOLAK)
// ======================
data class DonationResponseRequest(
    val status: String,  // accepted | rejected
    val donor_lat: Double? = null,
    val donor_lng: Double? = null
)

// ======================
// UPDATE LOKASI PENDONOR
// ======================
data class UpdateLocationRequest(
    val donor_lat: Double,
    val donor_lng: Double,
    val route_polyline: String? = null
)

// ======================
// RESPONSE UMUM
// ======================
data class DonationRequestResponse(
    val status: Boolean,
    val message: String,
    val data: DonationData?
)

// ======================
// DATA DONATION REQUEST
// ======================
data class DonationData(
    val id: Int,
    val donor_id: Int,
    val requester_id: Int,
    val requester_name: String?,
    val donor_name: String?,
    val location: String?,
    val latitude: Double?,
    val longitude: Double?,
    val blood_type: String?,
    val message: String?,
    val status: String,   // pending | accepted | rejected
    val created_at: String?
)

// ======================
// DONATION REQUEST DETAILS
// ======================
data class DonationRequestDetails(
    val id: Int,
    val requester_name: String?,
    val requester_contact: String?,
    val donor_name: String?,
    val donor_blood_type: String?,
    val donor_contact: String?,
    val location: String?,
    val requester_lat: Double?,
    val requester_lng: Double?,
    val donor_lat: Double?,
    val donor_lng: Double?,
    val route_polyline: String?
)

// ======================
// LOCATION SUGGESTION
// ======================
data class LocationSuggestionData(
    val id: Int,
    val name: String,
    val address: String,
    val latitude: Double,
    val longitude: Double
)

// ======================
// DONATION REQUEST ITEM (from Index API)
// ======================
data class DonationRequestItem(
    val id: Int,
    val requester_id: Int,
    val donor_id: Int,
    val status: String,
    val message: String?,
    val location: String?,
    val requester_lat: Double?,
    val requester_lng: Double?,
    val created_at: String?,
    val requester: UserRelation?,
    val donor: UserRelation?
)

data class UserRelation(
    val id: Int,
    val name: String?,
    val email: String?,
    val data_pengguna: DataPenggunaRelation?
)

data class DataPenggunaRelation(
    val id: Int,
    val nama: String?,
    val golongan_darah: String?,
    val telepon: String?
)
