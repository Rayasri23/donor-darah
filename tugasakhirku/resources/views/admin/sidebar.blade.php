<!-- Main Sidebar Container -->
<aside class="main-sidebar sidebar-dark-primary">
  <!-- Brand Logo -->
  <a href="#" class="brand-link">
    <img src="{{ asset('admin/dist/img/logo.png') }}" alt="AdminPMI Logo" class="brand-image">
  </a>

  <!-- Sidebar -->
  <div class="sidebar">
    <!-- Sidebar Menu -->
    <nav class="mt-2">
      <ul class="nav nav-pills nav-sidebar flex-column" data-widget="treeview" role="menu" data-accordion="false">
        
        <!-- Menu Dashboard -->
        <li class="nav-item">
          <a href="{{ route('dashboard') }}" class="nav-link {{ request()->is('dashboard') ? 'active' : '' }}">
            <i class="nav-icon fas fa-th-large"></i>
            <p>Dashboard</p>
          </a>
        </li>

        <!-- Menu Stok Darah -->
        <li class="nav-item">
          <a href="{{ route('stokdarah.index') }}" class="nav-link {{ request()->is('stokdarah') ? 'active' : '' }}">
            <i class="nav-icon fas fa-tint"></i>
            <p>Stok Darah</p>
          </a>
        </li>

        <!-- Menu Event -->
        <li class="nav-item">
          <a href="{{ route('event.index') }}" class="nav-link {{ request()->is('event') ? 'active' : '' }}">
            <i class="nav-icon fas fa-calendar-alt"></i>
            <p>Event</p>
          </a>
        </li>

        <!-- Menu Data Pengguna -->
        <li class="nav-item">
          <a href="{{ route('datapengguna.index') }}" class="nav-link {{ request()->is('datapengguna') ? 'active' : '' }}">
            <i class="nav-icon fas fa-users"></i>
            <p>Data Pengguna</p>
          </a>
        </li>

        <!-- Logout -->
        <li class="nav-item">
          <a href="#" class="nav-link" onclick="event.preventDefault(); confirmLogout();">
            <i class="nav-icon fas fa-sign-out-alt"></i>
            <p>Logout</p>
          </a>
          <form action="{{ route('logout') }}" method="POST" id="logout-form-side" style="display: none;">
            @csrf
          </form>
        </li>

      </ul>
    </nav>
  </div>
</aside>
