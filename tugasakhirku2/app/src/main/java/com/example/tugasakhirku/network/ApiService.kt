package com.example.tugasakhirku.network

import com.example.tugasakhirku.models.DonorLocation
import com.example.tugasakhirku.models.Event
import com.example.tugasakhirku.models.DonorModel
import com.example.tugasakhirku.models.StokDarah
import com.example.tugasakhirku.models.RouteResponse
import retrofit2.Call
import retrofit2.http.Body
import retrofit2.http.GET
import retrofit2.http.Headers
import retrofit2.http.Header
import retrofit2.http.POST
import retrofit2.http.PUT
import retrofit2.http.Path
import retrofit2.http.Query
import retrofit2.http.FormUrlEncoded
import retrofit2.http.Field



/* ===============================
   GRAPH RESPONSE
================================ */
data class GraphAreaResponse(
    val status: Boolean,
    val nodes: List<ApiNode>,
    val edges: List<ApiEdge>
)

data class ApiNode(
    val id: Int,
    val node_code: String?,
    val latitude: Double,
    val longitude: Double,
    val label: String?
)

data class ApiEdge(
    val id: Int,
    val from_node_id: Int,
    val to_node_id: Int,
    val from_node_code: String?,
    val to_node_code: String?,
    val length_m: Double?,
    val one_way: Int?,
    val weight: Double?
)



/* ===============================
   API SERVICE
================================ */
interface ApiService {

    /* ---------- AUTH ---------- */

    @Headers("Accept: application/json")
    @POST("register")
    fun register(
        @Body body: RegisterRequest
    ): Call<RegisterResponse>

    @Headers("Accept: application/json")
    @POST("login")
    fun login(
        @Body body: LoginRequest
    ): Call<LoginResponse>

    @Headers("Accept: application/json")
    @POST("forgot-password")
    fun forgotPassword(
        @Body body: com.example.tugasakhirku.network.ForgotPasswordRequest
    ): Call<ApiResponse<Unit>>

    /* ---------- PROFILE ---------- */

    @Headers("Accept: application/json")
    @GET("users/{id}")
    fun getProfile(
        @Header("Authorization") bearer: String,
        @Path("id") userId: Int
    ): Call<ProfilResponse>

    @Headers("Accept: application/json")
    @PUT("users/{id}")
    fun updateProfile(
        @Header("Authorization") bearer: String,
        @Path("id") userId: Int,
        @Body body: ProfilRequest
    ): Call<ProfilResponse>

    @Headers("Accept: application/json")
    @POST("fcm-token")
    fun updateFcmToken(
        @Header("Authorization") bearer: String,
        @Body request: com.example.tugasakhirku.network.FcmTokenRequest
    ): Call<ApiResponse<Unit>>

    /* ---------- DONOR ---------- */

    @Headers("Accept: application/json")
    @GET("users")
    fun getAllDonors(): Call<ApiResponse<List<DonorModel>>>

    @Headers("Accept: application/json")
    @GET("lokasi-donor")
    fun getLokasiDonor(): Call<ApiResponse<List<DonorLocation>>>



    @Headers("Accept: application/json")
    @GET("donors/nearby")
    fun getDonorsNearby(
        @Query("lat") lat: Double,
        @Query("lng") lng: Double,
        @Query("radius") radiusKm: Double = 10.0
    ): Call<ApiResponse<List<DonorModel>>>

    @Headers("Accept: application/json")
    @GET("search-locations")
    fun searchLocations(
        @Query("q") query: String
    ): Call<ApiResponse<List<LocationSuggestionData>>>



    /* ---------- DONATION REQUEST ---------- */

    @Headers("Accept: application/json")
    @POST("donation-requests")
    fun createDonationRequest(
        @Header("Authorization") bearer: String,
        @Body request: DonationRequest
    ): Call<DonationRequestResponse>




    @Headers("Accept: application/json")
    @FormUrlEncoded
    @POST("user-location")
    fun saveUserLocation(
        @Header("Authorization") bearer: String,
        @Field("lat") lat: Double,
        @Field("lng") lng: Double
    ): Call<ApiResponse<Unit>>

    @Headers("Accept: application/json")
    @POST("donation-requests/{id}/respond")
    fun respondDonationRequest(
        @Header("Authorization") bearer: String,
        @Path("id") requestId: Int,
        @Body response: DonationResponseRequest
    ): Call<DonationRequestResponse>

    @Headers("Accept: application/json")
    @GET("donation-requests")
    fun getDonationRequests(
        @Header("Authorization") bearer: String,
        @Query("user_id") userId: Int?
    ): Call<ApiResponse<List<DonationRequestItem>>>

    @Headers("Accept: application/json")
    @GET("donation-requests/{id}")
    fun getDonationRequest(
        @Path("id") requestId: Int,
        @Header("Authorization") bearer: String
    ): Call<ApiResponse<DonationRequestDetails>>

    @Headers("Accept: application/json")
    @PUT("donation-requests/{id}/location")
    fun updateDonorLocation(
        @Header("Authorization") bearer: String,
        @Path("id") requestId: Int,
        @Body request: com.example.tugasakhirku.network.UpdateLocationRequest
    ): Call<ApiResponse<Unit>>

    /* ---------- EVENT ---------- */

    @Headers("Accept: application/json")
    @GET("event")
    fun getEvent(): Call<EventApiResponse>

    /* ---------- GRAPH (DIJKSTRA) ---------- */

    @GET("graph/area")
    suspend fun getGraphArea(
        @Query("lat") lat: Double,
        @Query("lng") lng: Double,
        @Query("radius_m") radiusM: Int = 2000
    ): GraphAreaResponse

    @GET("route/{start}/{end}")
    suspend fun getRoute(
        @Path("start") start: String, // node_code
        @Path("end") end: String      // node_code
    ): RouteResponse

    @GET("route-alternatives")
    suspend fun getAlternativeRoutes(
        @Query("start_lat") startLat: Double,
        @Query("start_lng") startLng: Double,
        @Query("end_lat") endLat: Double,
        @Query("end_lng") endLng: Double,
        @Query("count") count: Int = 2
    ): com.example.tugasakhirku.models.AlternativeRoutesResponse

    @GET("route-by-coordinates")
    suspend fun getRouteByCoordinates(
        @Query("start_lat") startLat: Double,
        @Query("start_lng") startLng: Double,
        @Query("end_lat") endLat: Double,
        @Query("end_lng") endLng: Double
    ): RouteResponse

    /* ---------- STOK DARAH ---------- */

    @Headers("Accept: application/json")
    @GET("stokdarah")
    fun getStokDarah(): Call<ApiResponse<List<com.example.tugasakhirku.models.StokDarah>>>


}