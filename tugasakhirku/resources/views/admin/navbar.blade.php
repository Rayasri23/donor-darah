<!-- Navbar -->
<nav class="main-header navbar navbar-expand navbar-white navbar-light">
  <!-- Left navbar links -->
  <ul class="navbar-nav">
    <li class="nav-item">
      <a class="nav-link" data-widget="pushmenu" href="#" role="button"><i class="fas fa-bars"></i></a>
    </li>
  </ul>

  <!-- Right navbar links -->
  <ul class="navbar-nav ml-auto">
    
    <!-- Custom Elegant User Dropdown -->
    <li class="nav-item dropdown user-profile-dropdown">
      <a class="nav-link" data-toggle="dropdown" href="#" aria-expanded="false">
        <div class="user-info-text d-none d-md-block">
          <span class="user-name">@auth {{ Auth::user()->name }} @else Admin @endauth</span>
          <span class="user-role">Administrator</span>
        </div>
        <div class="user-avatar">
          <img id="navbar-avatar-img" src="@auth @if(Auth::user()->profile_photo_path) {{ asset('storage/'.Auth::user()->profile_photo_path) }}?v={{ Auth::user()->updated_at->timestamp }} @else {{ asset('admin/dist/img/user2-160x160.jpg') }} @endif @else {{ asset('admin/dist/img/user2-160x160.jpg') }} @endauth" alt="User Photo">
        </div>
      </a>
      <div class="dropdown-menu dropdown-menu-right">
        <div class="dropdown-header">
          <h6>Informasi Akun</h6>
        </div>
        <a href="javascript:void(0)" class="dropdown-item" onclick="openProfileModal()">
          <i class="fas fa-user-circle"></i> Profile Saya
        </a>
        <a href="#" class="dropdown-item">
          <i class="fas fa-key"></i> Ganti Password
        </a>
        <div class="dropdown-divider my-0"></div>
        
        <!-- Form LOGOUT Laravel Standard -->
        <form action="{{ route('logout') }}" method="POST" style="margin:0;">
          @csrf
          <button type="submit" class="dropdown-item dropdown-item-danger" style="width: 100%; background: none; border: none; cursor: pointer; text-align: left;">
            <i class="fas fa-sign-out-alt"></i> Keluar
          </button>
        </form>
      </div>
    </li>
  </ul>
</nav>
<!-- /.navbar -->