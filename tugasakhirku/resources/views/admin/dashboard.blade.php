@extends('admin.main')
@section('title', 'Dashboard')

@section('content')

  <!-- Content Header (Page header) -->
  <div class="content-header">
    <div class="container-fluid">
      <div class="row mb-2">
        <div class="col-sm-8">
          <!-- RESTORED DASHBOARD HEADING -->
          <h1 class="font-weight-bold"
            style="color: #2c3e50; font-family: 'Outfit', sans-serif; font-size: 1.75rem; letter-spacing: -0.5px;">Dashboard
          </h1>
          <div class="header-accent-bar" style="background: #e63946;"></div>
          
          <!-- REFINED CLEAN PREMIUM WELCOME (ULTRA-CLEAN & LEGA) -->
          <div class="welcome-clean-premium mt-4 animated-fade-up-soft">
            <p class="welcome-label-clean">Selamat Datang,</p>
            <div class="admin-identity-clean mt-1">
              <h2 class="admin-title-clean">
                ADMIN PALANG MERAH INDONESIA
              </h2>
              <div class="admin-subtitle-clean-row">
                <span class="admin-subtitle-clean">Provinsi Sulawesi Tenggara</span>
                <div class="admin-subtitle-accent-dot"></div>
              </div>
            </div>
          </div>
        </div><!-- /.col -->
        <div class="col-sm-4">
          <ol class="breadcrumb float-sm-right">
            <li class="breadcrumb-item"><a href="#">Home</a></li>
            <li class="breadcrumb-item active">Dashboard</li>
          </ol>
        </div><!-- /.col -->
      </div><!-- /.row -->
    </div><!-- /.container-fluid -->
  </div>
  <!-- /.content-header -->

  <!-- Main content -->
  <section class="content">
    <div class="container-fluid">
      <!-- STAT CARDS (STABLE) -->
      <div class="row">
        <div class="col-lg-4 col-12">
          <div class="stat-card-new stat-red shadow-pmi">
            <div class="stat-content">
              <p class="stat-label">Kantong Darah</p>
              <h3 class="stat-value counter" data-target="{{ $totalStokDarah }}">0</h3>
            </div>
            <div class="stat-icon-box">
              <img src="admin/dist/img/Darah ikon.png" alt="darahIcon">
            </div>
          </div>
        </div>

        <div class="col-lg-4 col-12">
          <div class="stat-card-new stat-turquoise shadow-pmi">
            <div class="stat-content">
              <p class="stat-label">Total Event</p>
              <h3 class="stat-value counter" data-target="{{ $totalEvent }}">0</h3>
            </div>
            <div class="stat-icon-box">
              <img src="admin/dist/img/event ikon.png" alt="eventIcon">
            </div>
          </div>
        </div>

        <div class="col-lg-4 col-12">
          <div class="stat-card-new stat-navy shadow-pmi">
            <div class="stat-content">
              <p class="stat-label">Total Pengguna</p>
              <h3 class="stat-value counter" data-target="{{ $totalPengguna }}">0</h3>
            </div>
            <div class="stat-icon-box">
              <img src="admin/dist/img/pengguna ikon.png" alt="penggunaIcon">
            </div>
          </div>
        </div>
      </div>

      <!-- NEW SECTIONS -->
      <div class="row mt-4">
        <!-- QUICK ACTION SECTION -->
        <div class="col-12 mb-4">
          <div class="panel-pmi-soft shadow-pmi quick-actions-refined">
            <div class="quick-actions-premium-header">
              <div class="qa-header-left">
                <div class="qa-icon-box-premium bg-pmi-maroon-gradient shadow-pmi-maroon">
                  <i class="fas fa-bolt"></i>
                </div>
                <div class="qa-title-group">
                  <h6 class="qa-title-text">Quick Actions</h6>
                  <span class="qa-subtitle-text">Akses cepat manajemen sistem</span>
                </div>
              </div>
              <div class="qa-header-accent"></div>
            </div>
            <div class="panel-body-pmi-refined-final d-flex flex-wrap">
              <a href="{{ route('stokdarah.index') }}" class="btn-pmi-action-refined-final">
                <i class="fas fa-tint"></i> <span>Kelola Stok</span>
              </a>
              <a href="{{ route('event.index') }}" class="btn-pmi-action-refined-final">
                <i class="fas fa-calendar-alt"></i> <span>Kelola Event</span>
              </a>
              <a href="{{ route('datapengguna.index') }}" class="btn-pmi-action-refined-final">
                <i class="fas fa-users"></i> <span>Data Pengguna</span>
              </a>
            </div>
          </div>
        </div>

        <!-- DASHBOARD INSIGHTS -->
        <div class="col-lg-4 col-md-6 mb-4">
          <div class="insight-pmi-box-premium-final shadow-pmi">
            <div class="insight-premium-content">
              <div class="insight-label-group">
                <p class="insight-label-text">Donor Bulan Ini</p>
                <span class="insight-subtitle-text">Total partisipasi donor</span>
              </div>
              <h3 class="insight-value-text counter" data-target="{{ $totalDonorBulanIni }}">0</h3>
              <div class="insight-accent-bar bg-pmi-pink-accent"></div>
            </div>
            <div class="insight-icon-premium-final bg-pmi-pink-soft-gradient">
              <i class="fas fa-user-check"></i>
            </div>
          </div>
        </div>
        
        <div class="col-lg-4 col-md-6 mb-4">
          <div class="insight-pmi-box-premium-final shadow-pmi">
            <div class="insight-premium-content">
              <div class="insight-label-group">
                <p class="insight-label-text">Stok Tertinggi</p>
                <span class="insight-subtitle-text">Berdasarkan golongan darah</span>
              </div>
              <h3 class="insight-value-text">Gol. {{ $stokTertinggi ? $stokTertinggi->golongan_darah : '-' }}</h3>
              <div class="insight-accent-bar bg-pmi-navy-accent"></div>
            </div>
            <div class="insight-icon-premium-final bg-pmi-navy-soft-gradient">
              <i class="fas fa-chart-line"></i>
            </div>
          </div>
        </div>
        
        <div class="col-lg-4 col-md-12 mb-4">
          <div class="insight-pmi-box-premium-final shadow-pmi">
            <div class="insight-premium-content">
              <div class="insight-label-group">
                <p class="insight-label-text">Event Aktif</p>
                <span class="insight-subtitle-text">Event yang sedang berjalan</span>
              </div>
              <h3 class="insight-value-text counter" data-target="{{ $eventAktif }}">0</h3>
              <div class="insight-accent-bar bg-pmi-turquoise-accent"></div>
            </div>
            <div class="insight-icon-premium-final bg-pmi-turquoise-soft-gradient">
              <i class="fas fa-flag"></i>
            </div>
          </div>
        </div>

        <!-- LEFT COLUMN: Blood Type Stats & Upcoming Events -->
        <div class="col-lg-8">
          <!-- Blood Type Stats Card -->
          <div class="card card-pmi-soft mb-4 shadow-pmi animated-fade-in">
            <div class="card-header-pmi-premium">
              <div class="header-title-wrap">
                <div class="header-icon-premium bg-gradient-maroon shadow-maroon">
                  <i class="fas fa-vial"></i>
                </div>
                <div class="header-text-wrap">
                  <h3 class="card-title-premium">Statistik Golongan Darah</h3>
                  <p class="card-subtitle-premium">Distribusi stok kantong darah real-time</p>
                </div>
              </div>
              <div class="header-accent-gradient"></div>
            </div>
            <div class="card-body-pmi-soft">
              <div class="row">
                @foreach($statsGolongan as $stat)
                  <div class="col-md-6 mb-4 blood-stat-item">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                      <div class="d-flex align-items-center">
                        <div class="blood-type-label mr-2">{{ $stat['gol'] }}</div>
                        <span class="label-pmi-text">Golongan {{ $stat['gol'] }}</span>
                      </div>
                      <div class="text-right">
                        <span class="value-pmi-text counter" data-target="{{ $stat['jumlah'] }}">0</span> <small class="text-muted">Kantong</small>
                        <div class="percentage-label">{{ $stat['persen'] }}%</div>
                      </div>
                    </div>
                    <div class="progress-pmi-animated">
                      <div class="progress-bar-pmi-animated bg-pmi-gradient" style="--target-width: {{ $stat['persen'] }}%"></div>
                    </div>
                  </div>
                @endforeach
              </div>
            </div>
          </div>

          <!-- Upcoming Events Card -->
          <div class="card card-pmi-soft shadow-pmi event-premium-section">
            <div class="card-header-pmi-premium">
              <div class="header-title-wrap">
                <div class="header-icon-premium bg-gradient-navy shadow-navy">
                  <i class="fas fa-calendar-check"></i>
                </div>
                <div class="header-text-wrap">
                  <h3 class="card-title-premium">Event Mendatang</h3>
                  <p class="card-subtitle-premium">Jadwal donor darah yang akan datang</p>
                </div>
              </div>
              <div class="header-accent-gradient accent-navy"></div>
            </div>
            <div class="card-body-pmi-soft">
              @if(count($upcomingEvents) > 0)
                <div class="event-modern-list">
                  @foreach($upcomingEvents as $event)
                    <div class="event-modern-item animated-slide-up" style="--stagger: {{ $loop->index }}">
                      <div class="event-date-box">
                        <span class="day">{{ \Carbon\Carbon::parse($event->tanggal)->format('d') }}</span>
                        <span class="month">{{ \Carbon\Carbon::parse($event->tanggal)->format('M') }}</span>
                      </div>
                      <div class="event-info">
                        <h4 class="event-name">{{ $event->nama }}</h4>
                        <div class="event-meta">
                          <span class="meta-item"><i class="fas fa-map-marker-alt"></i> {{ Str::limit($event->lokasi_nama, 40) }}</span>
                          <span class="meta-item ml-3"><i class="far fa-clock"></i> {{ \Carbon\Carbon::parse($event->tanggal)->format('H:i') }} WIB</span>
                        </div>
                      </div>
                      <div class="event-status">
                        <span class="badge-status-pmi">Aktif</span>
                      </div>
                    </div>
                  @endforeach
                </div>
              @else
                <div class="empty-state-premium-box p-5 text-center">
                  <div class="empty-illustration floating-slow">
                    <div class="calendar-base">
                      <i class="fas fa-calendar-alt"></i>
                      <div class="calendar-glow"></div>
                    </div>
                  </div>
                  <h4 class="empty-title mt-4">Belum Ada Event Mendatang</h4>
                  <p class="empty-subtitle">Event donor darah baru akan muncul secara otomatis di sini jika sudah dijadwalkan.</p>
                  <div class="mt-4">
                    <a href="{{ route('event.index') }}" class="btn-pmi-empty"><i class="fas fa-plus-circle mr-2"></i> Jadwalkan Event</a>
                  </div>
                </div>
              @endif
            </div>
          </div>
        </div>

        <!-- RIGHT COLUMN -->
        <div class="col-lg-4">
          <div class="card card-pmi-soft shadow-pmi h-100 animated-fade-in" style="animation-delay: 0.2s;">
            <div class="card-header-pmi-premium">
              <div class="header-title-wrap">
                <div class="header-icon-premium bg-gradient-gray shadow-gray">
                  <i class="fas fa-history"></i>
                </div>
                <div class="header-text-wrap">
                  <h3 class="card-title-premium">Aktivitas Terbaru</h3>
                  <p class="card-subtitle-premium">Log aktivitas sistem terbaru</p>
                </div>
              </div>
              <div class="header-accent-gradient accent-gray"></div>
            </div>
            <div class="card-body-pmi-soft">
              <div class="timeline-pmi-legacy">
                @forelse($recentActivities as $activity)
                  <div class="timeline-pmi-row-legacy activity-item-animated" style="--stagger: {{ $loop->index }}">
                    <div class="timeline-pmi-dot-legacy pulse-dot"></div>
                    <div class="timeline-pmi-content-legacy">
                      <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="activity-pmi-type-legacy">{{ $activity['type'] }}</span>
                        <span class="activity-pmi-time-legacy"><i class="far fa-clock mr-1"></i>{{ $activity['time']->diffForHumans(null, true) }}</span>
                      </div>
                      <p class="activity-pmi-title-legacy">{{ $activity['title'] }}</p>
                    </div>
                  </div>
                @empty
                  <p class="text-center text-muted p-3">Belum ada aktivitas</p>
                @endforelse
              </div>
            </div>
          </div>
        </div>
      </div>

    </div><!-- /.container-fluid -->
  </section>

  <style>
    /* SOFT PMI HARMONIOUS COLOR SYSTEM */
    :root {
      --pmi-maroon: #b91c1c;
      --pmi-maroon-soft: #fef2f2;
      --pmi-navy: #1e293b;
      --pmi-navy-soft: #eff6ff;
      --pmi-turquoise-soft: #f0fdfa;
      --pmi-turquoise: #0d9488;
      --pmi-pink-soft: #fff1f2;
      --pmi-gray-light: #f8fafc;
      --pmi-border: #f1f5f9;
    }

    /* REFINED CLEAN PREMIUM WELCOME (FULLY ISOLATED) */
    .welcome-clean-premium { position: relative; padding-left: 2px; }
    
    @keyframes fadeUpSoft { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }
    .animated-fade-up-soft { animation: fadeUpSoft 0.7s cubic-bezier(0.4, 0, 0.2, 1) both; }
    
    .welcome-label-clean {
      font-size: 0.85rem; color: #94a3b8; font-weight: 600;
      font-family: 'Outfit', sans-serif; letter-spacing: 0.5px;
      text-transform: uppercase; margin: 0;
    }
    
    .admin-title-clean {
      font-size: 1.4rem; color: var(--pmi-navy); font-weight: 800;
      font-family: 'Outfit', sans-serif; letter-spacing: -0.5px;
      margin: 4px 0 0 0; line-height: 1.2;
    }
    
    .admin-subtitle-clean-row { display: flex; align-items: center; margin-top: 5px; }
    
    .admin-subtitle-clean {
      font-size: 0.95rem; font-weight: 600; color: var(--pmi-maroon);
      font-family: 'Outfit', sans-serif; letter-spacing: 0.5px;
    }
    
    .admin-subtitle-accent-dot {
      width: 5px; height: 5px; background: var(--pmi-maroon);
      border-radius: 50%; margin-left: 10px; opacity: 0.5;
    }

    /* MAINTAINED STYLES (STABLE) */
    .header-accent-bar { height: 4px; width: 50px; margin-top: 8px; border-radius: 10px; }
    .card-header-pmi-premium { padding: 22px 25px; position: relative; background: #fff; border-bottom: 1px solid var(--pmi-border); border-radius: 16px 16px 0 0 !important; overflow: hidden; display: flex; align-items: center; justify-content: space-between; }
    .header-title-wrap { display: flex; align-items: center; gap: 18px; position: relative; z-index: 2; }
    .header-icon-premium { width: 44px; height: 44px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 1.1rem; color: #fff; transition: 0.3s; }
    .card-header-pmi-premium:hover .header-icon-premium { transform: scale(1.1) rotate(-5deg); }
    .bg-gradient-maroon { background: linear-gradient(135deg, #e11d48, #b91c1c); }
    .bg-gradient-navy { background: linear-gradient(135deg, #3b82f6, #1e3a8a); }
    .bg-gradient-gray { background: linear-gradient(135deg, #94a3b8, #475569); }
    .shadow-maroon { box-shadow: 0 8px 20px rgba(185, 28, 28, 0.15); }
    .shadow-navy { box-shadow: 0 8px 20px rgba(30, 58, 138, 0.15); }
    .shadow-gray { box-shadow: 0 8px 20px rgba(71, 85, 105, 0.15); }
    .card-title-premium { font-size: 1.1rem; font-weight: 800; color: var(--pmi-navy); margin: 0; font-family: 'Outfit', sans-serif; letter-spacing: -0.2px; }
    .card-subtitle-premium { font-size: 0.75rem; color: #94a3b8; margin: 2px 0 0 0; font-weight: 500; }
    .header-accent-gradient { position: absolute; bottom: 0; left: 0; height: 3px; width: 60px; background: var(--pmi-maroon); border-radius: 0 20px 20px 0; transition: width 0.5s ease; }
    .card-header-pmi-premium:hover .header-accent-gradient { width: 100px; }
    .accent-navy { background: #3b82f6; }
    .accent-gray { background: #64748b; }

    /* PREMIUM INSIGHT CARDS (STABLE) */
    .insight-pmi-box-premium-final { background: #ffffff; border-radius: 18px; padding: 24px 28px; display: flex; align-items: center; justify-content: space-between; border: 1px solid var(--pmi-border); transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1); position: relative; overflow: hidden; min-height: 125px; }
    .insight-pmi-box-premium-final:hover { transform: translateY(-6px); box-shadow: 0 15px 30px rgba(0,0,0,0.06) !important; border-color: #e2e8f0; }
    .insight-premium-content { flex: 1; z-index: 2; position: relative; }
    .insight-label-text { font-size: 0.85rem; color: #64748b; font-weight: 700; margin: 0; font-family: 'Outfit', sans-serif; text-transform: uppercase; letter-spacing: 0.5px; }
    .insight-subtitle-text { font-size: 0.72rem; color: #94a3b8; font-weight: 500; }
    .insight-value-text { font-size: 1.65rem; font-weight: 800; color: var(--pmi-navy); margin: 0; font-family: 'Outfit', sans-serif; letter-spacing: -0.5px; }
    .insight-accent-bar { height: 3px; width: 35px; border-radius: 10px; margin-top: 10px; transition: width 0.4s ease; }
    .insight-pmi-box-premium-final:hover .insight-accent-bar { width: 60px; }
    .bg-pmi-pink-accent { background: #e11d48; }
    .bg-pmi-navy-accent { background: #3b82f6; }
    .bg-pmi-turquoise-accent { background: var(--pmi-turquoise); }
    .insight-icon-premium-final { width: 58px; height: 58px; border-radius: 16px; display: flex; align-items: center; justify-content: center; font-size: 1.45rem; transition: 0.4s; z-index: 2; }
    .insight-pmi-box-premium-final:hover .insight-icon-premium-final { transform: scale(1.15) rotate(8deg); }
    .bg-pmi-pink-soft-gradient { background: linear-gradient(135deg, var(--pmi-pink-soft) 0%, #ffe4e6 100%); color: #e11d48; }
    .bg-pmi-navy-soft-gradient { background: linear-gradient(135deg, var(--pmi-navy-soft) 0%, #dbeafe 100%); color: #3b82f6; }
    .bg-pmi-turquoise-soft-gradient { background: linear-gradient(135deg, var(--pmi-turquoise-soft) 0%, #ccfbf1 100%); color: var(--pmi-turquoise); }

    /* QUICK ACTIONS PREMIUM HEADER (STABLE) */
    .quick-actions-premium-header { padding: 20px 25px; background: #fff; border-bottom: 1px solid var(--pmi-border); display: flex; align-items: center; justify-content: space-between; position: relative; overflow: hidden; }
    .qa-header-left { display: flex; align-items: center; gap: 15px; z-index: 2; }
    .qa-icon-box-premium { width: 40px; height: 40px; border-radius: 10px; display: flex; align-items: center; justify-content: center; color: #fff; font-size: 1rem; transition: 0.3s; }
    .quick-actions-premium-header:hover .qa-icon-box-premium { transform: scale(1.1) rotate(10deg); }
    .bg-pmi-maroon-gradient { background: linear-gradient(135deg, #e11d48, #b91c1c); }
    .shadow-pmi-maroon { box-shadow: 0 5px 15px rgba(185, 28, 28, 0.15); }
    .qa-title-text { margin: 0; font-family: 'Outfit', sans-serif; font-weight: 800; color: var(--pmi-navy); font-size: 1rem; letter-spacing: -0.2px; }
    .qa-subtitle-text { font-size: 0.75rem; color: #94a3b8; font-weight: 500; margin-top: 1px; }
    .qa-header-accent { position: absolute; bottom: 0; left: 0; height: 3px; width: 45px; background: var(--pmi-maroon); border-radius: 0 10px 10px 0; transition: 0.5s ease; }
    .quick-actions-premium-header:hover .qa-header-accent { width: 75px; }

    /* REFINED QUICK ACTIONS BODY & BUTTONS (MAINTAINED) */
    .quick-actions-refined { background: #fff; border-radius: 16px; overflow: hidden; }
    .panel-body-pmi-refined-final { padding: 22px; gap: 18px; }
    .btn-pmi-action-refined-final { flex: 1; min-width: 170px; height: 52px; display: flex; align-items: center; justify-content: center; background: #fff; border: 1.5px solid #f1f5f9; border-radius: 12px; color: #475569; font-weight: 700; font-size: 0.9rem; transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1); text-decoration: none !important; padding: 0 15px; }
    .btn-pmi-action-refined-final i { color: var(--pmi-maroon); font-size: 1.2rem; margin-right: 15px; transition: transform 0.3s; }
    .btn-pmi-action-refined-final:hover { background: var(--pmi-navy); color: #fff; border-color: var(--pmi-navy); transform: translateY(-4px); box-shadow: 0 10px 20px rgba(30, 41, 59, 0.15); }
    .btn-pmi-action-refined-final:hover i { color: #fff; transform: scale(1.1); }

    .stat-card-new { background: #ffffff; border-radius: 16px; border: 1px solid var(--pmi-border); min-height: 150px; display: flex; align-items: center; justify-content: space-between; padding: 0 30px; position: relative; margin-bottom: 20px; transition: 0.3s; }
    .stat-card-new:hover { transform: translateY(-5px); box-shadow: 0 15px 30px rgba(0,0,0,0.08) !important; }
    .stat-label { color: #64748b; font-family: 'Outfit', sans-serif; font-size: 0.95rem; font-weight: 500; margin-bottom: 5px; }
    .stat-value { color: #1e293b; font-family: 'Outfit', sans-serif; font-weight: 700; font-size: 2.1rem; line-height: 1; }
    .stat-icon-box { width: 62px; height: 62px; border-radius: 16px; display: flex; align-items: center; justify-content: center; }
    .stat-red .stat-icon-box { background: var(--pmi-maroon-soft); }
    .stat-turquoise .stat-icon-box { background: var(--pmi-turquoise-soft); }
    .stat-navy .stat-icon-box { background: var(--pmi-gray-light); }

    .event-modern-list { display: flex; flex-direction: column; gap: 15px; }
    .event-modern-item { display: flex; align-items: center; padding: 15px; background: #fff; border: 1px solid var(--pmi-border); border-radius: 15px; transition: 0.3s; cursor: pointer; }
    .event-modern-item:hover { transform: translateY(-4px); box-shadow: 0 8px 25px rgba(0,0,0,0.05); }
    .event-date-box { width: 55px; height: 55px; border-radius: 12px; background: var(--pmi-maroon-soft); display: flex; flex-direction: column; align-items: center; justify-content: center; margin-right: 20px; }
    .event-date-box .day { font-size: 1.2rem; font-weight: 800; color: var(--pmi-maroon); line-height: 1; }
    .event-date-box .month { font-size: 0.7rem; font-weight: 700; color: var(--pmi-maroon); text-transform: uppercase; }
    .event-name { font-size: 1rem; font-weight: 700; color: var(--pmi-navy); }
    .badge-status-pmi { background: var(--pmi-turquoise-soft); color: var(--pmi-turquoise); padding: 4px 12px; border-radius: 20px; font-weight: 700; font-size: 0.7rem; }

    .shadow-pmi { box-shadow: 0 4px 20px rgba(0, 0, 0, 0.03) !important; }
    .card-pmi-soft { background: #fff; border-radius: 16px; border: 1px solid var(--pmi-border); }
    .card-body-pmi-soft { padding: 25px; }

    .timeline-pmi-legacy { padding-left: 15px; position: relative; }
    .timeline-pmi-row-legacy { position: relative; padding-bottom: 25px; }
    .timeline-pmi-row-legacy::before { content: ''; position: absolute; left: -16px; top: 10px; bottom: 0; width: 1.5px; background: var(--pmi-border); }
    .timeline-pmi-row-legacy:last-child::before { display: none; }
    .timeline-pmi-dot-legacy { position: absolute; left: -21px; top: 10px; width: 10px; height: 10px; border-radius: 50%; background: #fff; border: 2.5px solid var(--pmi-maroon); z-index: 2; transition: 0.3s; }
    .activity-pmi-type-legacy { font-size: 0.7rem; font-weight: 700; color: var(--pmi-maroon); background: var(--pmi-maroon-soft); padding: 2px 8px; border-radius: 5px; }
    .activity-pmi-time-legacy { font-size: 0.7rem; color: #94a3b8; font-weight: 600; }
    .activity-pmi-title-legacy { margin-top: 5px; font-size: 0.85rem; color: #475569; font-weight: 500; }
    .activity-item-animated { opacity: 0; transform: translateY(10px); animation: fadeIn 0.5s ease-out forwards; animation-delay: calc(var(--stagger) * 0.1s + 0.3s); }
    .activity-item-animated:hover { background: rgba(248, 250, 252, 0.8); transform: translateX(8px); }
    @keyframes fadeIn { to { opacity: 1; transform: translateY(0); } }
    .pulse-dot::after { content: ''; position: absolute; width: 100%; height: 100%; border-radius: 50%; border: 1px solid var(--pmi-maroon); animation: dotPulse 2s infinite; }
    @keyframes dotPulse { 0% { transform: scale(1); opacity: 0.8; } 100% { transform: scale(2.5); opacity: 0; } }

    .blood-stat-item { padding: 10px; border-radius: 12px; transition: 0.3s; }
    .blood-stat-item:hover { background: var(--pmi-gray-light); transform: translateX(5px); }
    .blood-type-label { width: 32px; height: 32px; border-radius: 8px; background: var(--pmi-maroon); color: #fff; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 0.8rem; }
    .percentage-label { font-size: 0.75rem; font-weight: 700; color: var(--pmi-maroon); background: var(--pmi-maroon-soft); padding: 2px 8px; border-radius: 20px; display: inline-block; }
    .progress-pmi-animated { height: 8px; background: #f1f5f9; border-radius: 20px; overflow: hidden; position: relative; }
    .progress-bar-pmi-animated { height: 100%; border-radius: 20px; width: 0; transition: width 1.5s cubic-bezier(0.1, 0.5, 0.5, 1); }
    .bg-pmi-gradient { background: linear-gradient(90deg, #e11d48, #b91c1c); }
    
    @keyframes pulse { 0% { transform: scale(1); } 50% { transform: scale(1.05); } 100% { transform: scale(1); } }
    .pulse-animation { animation: pulse 2s infinite ease-in-out; }
    .pulse-slow { animation: pulse 4s infinite ease-in-out; }
    .animated-fade-in { animation: fadeIn 0.8s ease-out both; }
    @keyframes slideUp { from { opacity: 0; transform: translateY(15px); } to { opacity: 1; transform: translateY(0); } }
    .animated-slide-up { opacity: 0; animation: slideUp 0.6s ease-out forwards; animation-delay: calc(var(--stagger) * 0.15s + 0.3s); }
    @keyframes floatingSlow { 0% { transform: translateY(0); } 50% { transform: translateY(-12px); } 100% { transform: translateY(0); } }
    .floating-slow { animation: floatingSlow 4s infinite ease-in-out; }
  </style>

  <script>
    document.addEventListener('DOMContentLoaded', function() {
      const progressBars = document.querySelectorAll('.progress-bar-pmi-animated');
      setTimeout(() => {
        progressBars.forEach(bar => {
          const targetWidth = bar.style.getPropertyValue('--target-width');
          bar.style.width = targetWidth;
        });
      }, 300);

      const counters = document.querySelectorAll('.counter');
      counters.forEach(counter => {
        const target = +counter.getAttribute('data-target');
        const duration = 1500; 
        const increment = target / (duration / 16); 
        const updateCount = () => {
          const count = +counter.innerText;
          if (count < target) {
            counter.innerText = Math.ceil(count + increment);
            setTimeout(updateCount, 16);
          } else {
            counter.innerText = target;
          }
        };
        updateCount();
      });
    });
  </script>

@endsection