package com.example.tugasakhirku.ui.stokdarah

import androidx.lifecycle.LiveData
import androidx.lifecycle.MutableLiveData
import androidx.lifecycle.ViewModel

class StokdarahViewModel : ViewModel() {
    private val _text = MutableLiveData<String>().apply {

    }
    val text: LiveData<String> = _text
}
