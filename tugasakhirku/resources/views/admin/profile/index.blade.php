@extends('admin.main')

@section('content')
<div class="content-wrapper">
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0">Profil Saya</h1>
                </div>
            </div>
        </div>
    </div>

    <section class="content">
        <div class="container-fluid">
            <!-- Modern Profile Card -->
            <div class="profile-card-premium">
                <div class="profile-header-gradient"></div>
                <div class="profile-body-content">
                    
                    <div class="profile-avatar-section">
                        <div class="avatar-ring"></div>
                        <img src="@if($user->profile_photo_path) {{ asset('storage/'.$user->profile_photo_path) }} @else {{ asset('admin/dist/img/user2-160x160.jpg') }} @endif" class="profile-avatar-img" alt="User Image">
                        <div class="status-indicator"></div>
                    </div>

                    <div class="profile-identity text-center mt-3 mb-5">
                        <h2 class="profile-name">{{ $user->name }}</h2>
                        <span class="profile-role-badge">Super Administrator</span>
                        <p class="profile-join-date mt-2 text-muted"><i class="far fa-calendar-alt mr-1"></i> Bergabung sejak {{ $user->created_at->format('M Y') }}</p>
                    </div>

                    <!-- Info Grid -->
                    <div class="profile-info-grid">
                        <div class="info-item">
                            <div class="info-icon"><i class="far fa-envelope"></i></div>
                            <div class="info-details">
                                <label>Alamat Email</label>
                                <p>{{ $user->email }}</p>
                            </div>
                        </div>

                        <div class="info-item">
                            <div class="info-icon"><i class="fas fa-at"></i></div>
                            <div class="info-details">
                                <label>Username</label>
                                <p>{{ $user->username ?? '-' }}</p>
                            </div>
                        </div>

                        <div class="info-item">
                            <div class="info-icon"><i class="fas fa-phone-alt"></i></div>
                            <div class="info-details">
                                <label>Nomor Telepon</label>
                                <p>{{ $user->phone ?? '-' }}</p>
                            </div>
                        </div>

                        <div class="info-item">
                            <div class="info-icon text-success"><i class="fas fa-shield-alt"></i></div>
                            <div class="info-details">
                                <label>Status Akses</label>
                                <p class="text-success font-weight-bold">Administrator Penuh</p>
                            </div>
                        </div>
                    </div>

                    <div class="profile-action-area text-center mt-5 pt-4 border-top">
                        <a href="{{ route('admin.profile.edit') }}" class="btn btn-premium-edit">
                            <i class="fas fa-user-edit mr-2"></i> Edit Profil
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>

<style>
/* PREMIUM SHOW PROFILE STYLES */
.profile-card-premium {
    background: #ffffff;
    border-radius: 20px;
    box-shadow: 0 10px 40px rgba(0,0,0,0.08);
    overflow: hidden;
    position: relative;
    max-width: 900px;
    margin: 0 auto 30px auto;
    font-family: 'Outfit', sans-serif;
}

.profile-header-gradient {
    height: 180px;
    background: linear-gradient(135deg, #ed3237 0%, #9c0c10 100%);
    position: relative;
}
.profile-header-gradient::after {
    content: '';
    position: absolute;
    inset: 0;
    background-image: radial-gradient(circle at 20% 20%, rgba(255,255,255,0.1) 0%, transparent 40%);
}

.profile-body-content {
    padding: 0 40px 40px 40px;
    position: relative;
}

.profile-avatar-section {
    position: relative;
    width: 160px;
    height: 160px;
    margin: -80px auto 0 auto;
    z-index: 10;
}
.avatar-ring {
    position: absolute;
    inset: -6px;
    border-radius: 50%;
    border: 3px solid #ffffff;
    box-shadow: 0 8px 25px rgba(0,0,0,0.15);
    background: #ffffff;
    z-index: -1;
}
.profile-avatar-img {
    width: 100%;
    height: 100%;
    border-radius: 50%;
    object-fit: cover;
    border: 4px solid #ffffff;
}
.status-indicator {
    position: absolute;
    bottom: 8px;
    right: 8px;
    width: 20px;
    height: 20px;
    background: #10b981;
    border: 4px solid #ffffff;
    border-radius: 50%;
}

.profile-name {
    font-weight: 700;
    font-size: 1.8rem;
    color: #1e293b;
    margin-bottom: 8px;
}
.profile-role-badge {
    display: inline-block;
    background: #fef2f2;
    color: #ef4444;
    padding: 6px 16px;
    border-radius: 30px;
    font-size: 0.85rem;
    font-weight: 600;
    border: 1px solid #fee2e2;
}

.profile-info-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 25px;
    margin-top: 20px;
}
.info-item {
    display: flex;
    align-items: center;
    padding: 15px 20px;
    background: #f8fafc;
    border-radius: 15px;
    border: 1px solid #f1f5f9;
    transition: transform 0.2s;
}
.info-item:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(0,0,0,0.05);
}
.info-icon {
    width: 45px;
    height: 45px;
    background: #ffffff;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.2rem;
    color: #64748b;
    margin-right: 18px;
    box-shadow: 0 4px 10px rgba(0,0,0,0.04);
}
.info-details label {
    margin: 0;
    font-size: 0.8rem;
    color: #94a3b8;
    font-weight: 500;
}
.info-details p {
    margin: 4px 0 0 0;
    font-size: 1rem;
    color: #334155;
    font-weight: 600;
}

.btn-premium-edit {
    background: #ef4444;
    color: #ffffff;
    padding: 12px 35px;
    border-radius: 30px;
    font-weight: 600;
    font-size: 1rem;
    display: inline-flex;
    align-items: center;
    box-shadow: 0 8px 20px rgba(239, 68, 68, 0.25);
    transition: all 0.3s ease;
}
.btn-premium-edit:hover {
    background: #dc2626;
    color: #ffffff;
    transform: translateY(-2px);
    box-shadow: 0 10px 25px rgba(239, 68, 68, 0.35);
}

@media (max-width: 768px) {
    .profile-info-grid {
        grid-template-columns: 1fr;
    }
}
</style>

@if(session('success'))
<script>
document.addEventListener("DOMContentLoaded", function() {
    if(typeof Swal !== 'undefined') {
        Swal.fire({
            icon: 'success',
            title: 'Berhasil!',
            text: "{{ session('success') }}",
            toast: true,
            position: 'top-end',
            showConfirmButton: false,
            timer: 4000,
            timerProgressBar: true
        });
    }
});
</script>
@endif
@endsection
