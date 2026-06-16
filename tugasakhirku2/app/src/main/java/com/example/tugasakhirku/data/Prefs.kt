package com.example.tugasakhirku.data

import android.content.Context

class Prefs(context: Context) {
    private val sp = context.getSharedPreferences("app_prefs", Context.MODE_PRIVATE)

    fun saveToken(token: String) = sp.edit().putString("token", token).apply()
    fun getToken(): String? = sp.getString("token", null)

    fun saveUserId(id: Int) = sp.edit().putInt("user_id", id).apply()
    fun getUserId(): Int = sp.getInt("user_id", -1)

    fun saveUserName(name: String) = sp.edit().putString("user_name", name).apply()
    fun getUserName(): String? = sp.getString("user_name", null)

    fun clear() = sp.edit().clear().apply()
}
