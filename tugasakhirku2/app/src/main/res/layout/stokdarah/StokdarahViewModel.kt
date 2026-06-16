package com.example.skripsiraya.ui.stokdarah

import androidx.lifecycle.LiveData
import androidx.lifecycle.MutableLiveData
import androidx.lifecycle.ViewModel

class StokdarahViewModel : ViewModel() {
    private val _text = MutableLiveData<String>().apply {
        value = "This is stok darah Fragment"
    }
    val text: LiveData<String> = _text
}
