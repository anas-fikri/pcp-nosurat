@extends('partials.layouts.master')

@section('title', 'Laporan Surat | NoSurat v4.0')
@section('sub-title', 'Administrasi')
@section('pagetitle', 'Laporan')

@section('content')
<div class="reports-index">
    {{-- Header --}}
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
        <div>
            <h4 class="mb-1">Laporan Surat</h4>
            <p class="text-muted mb-0">Statistik dan analisis penomoran surat</p>
        </div>
        <a href="{{ route('admin.reports.export', request()->all()) }}" class="btn btn-gradient-success">
            <i class="ri-file-excel-2-line me-1"></i> Export Excel
        </a>
    </div>

    {{-- Filters --}}
    <div class="card card-modern mb-4">
        <div class="card-body">
            <form method="GET" class="row g-3 align-items-end">
                <div class="col-lg-3 col-md-6">
                    <label class="form-label">Tanggal Mulai</label>
                    <input type="date" name="start_date" class="form-control form-control-modern" 
                           value="{{ $startDate }}">
                </div>
                <div class="col-lg-3 col-md-6">
                    <label class="form-label">Tanggal Akhir</label>
                    <input type="date" name="end_date" class="form-control form-control-modern" 
                           value="{{ $endDate }}">
                </div>
                <div class="col-lg-4 col-md-6">
                    <label class="form-label">Departemen</label>
                    <select name="department_id" class="form-select form-select-modern">
                        <option value="">Semua Departemen</option>
                        @foreach($departments as $dept)
                        <option value="{{ $dept->id }}" {{ $departmentId == $dept->id ? 'selected' : '' }}>
                            {{ $dept->full_path }}
                        </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-lg-2 col-md-6">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="ri-filter-3-line me-1"></i> Filter
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- Summary Cards --}}
    <div class="row mb-4">
        <div class="col-lg-3 col-md-6 mb-3 mb-lg-0">
            <div class="card stat-card stat-card-primary h-100">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="stat-icon bg-primary bg-opacity-10">
                            <i class="ri-file-text-line text-primary"></i>
                        </div>
                        <div class="ms-3">
                            <h3 class="mb-0 fw-bold counter">{{ $summary['total'] }}</h3>
                            <p class="text-muted mb-0">Total Surat</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 mb-3 mb-lg-0">
            <div class="card stat-card stat-card-success h-100">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="stat-icon bg-success bg-opacity-10">
                            <i class="ri-calendar-check-line text-success"></i>
                        </div>
                        <div class="ms-3">
                            <h3 class="mb-0 fw-bold counter">{{ $summary['this_month'] ?? 0 }}</h3>
                            <p class="text-muted mb-0">Bulan Ini</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 mb-3 mb-lg-0">
            <div class="card stat-card stat-card-warning h-100">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="stat-icon bg-warning bg-opacity-10">
                            <i class="ri-file-copy-line text-warning"></i>
                        </div>
                        <div class="ms-3">
                            <h3 class="mb-0 fw-bold counter">{{ is_countable($letterTypeDistribution) ? count($letterTypeDistribution) : 0 }}</h3>
                            <p class="text-muted mb-0">Jenis Surat</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6">
            <div class="card stat-card stat-card-info h-100">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="stat-icon bg-info bg-opacity-10">
                            <i class="ri-building-line text-info"></i>
                        </div>
                        <div class="ms-3">
                            <h3 class="mb-0 fw-bold counter">{{ is_countable($departmentStats) ? count($departmentStats) : 0 }}</h3>
                            <p class="text-muted mb-0">Departemen</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        {{-- Monthly Trend Chart --}}
        <div class="col-lg-8 mb-4">
            <div class="card card-modern h-100">
                <div class="card-header bg-transparent border-0">
                    <h5 class="mb-0"><i class="ri-line-chart-line me-2 text-primary"></i>Tren Bulanan {{ now()->year }}</h5>
                </div>
                <div class="card-body">
                    <canvas id="monthlyTrendChart" height="200"></canvas>
                </div>
            </div>
        </div>

        {{-- Status Distribution --}}
        <div class="col-lg-4 mb-4">
            <div class="card card-modern h-100">
                <div class="card-header bg-transparent border-0">
                    <h5 class="mb-0"><i class="ri-pie-chart-line me-2 text-primary"></i>Jenis Surat</h5>
                </div>
                <div class="card-body">
                    <canvas id="letterTypeChart" height="200"></canvas>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        {{-- Department Stats --}}
        <div class="col-lg-7 mb-4">
            <div class="card card-modern h-100">
                <div class="card-header bg-transparent border-0">
                    <h5 class="mb-0"><i class="ri-team-line me-2 text-primary"></i>Statistik per Departemen</h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-modern mb-0">
                            <thead>
                                <tr>
                                    <th class="ps-4">Departemen</th>
                                    <th class="text-center">Total</th>
                                    <th class="text-center">Draft</th>
                                    <th class="text-center">Disetujui</th>
                                    <th class="text-center">Selesai</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($departmentStats as $stat)
                                <tr>
                                    <td class="ps-4">
                                        <div class="d-flex align-items-center gap-2">
                                            <div class="avatar avatar-sm avatar-gradient-primary">
                                                <i class="ri-team-line"></i>
                                            </div>
                                            <strong>{{ $stat->department_name }}</strong>
                                        </div>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-primary-subtle text-primary rounded-pill px-3">{{ $stat->total_letters }}</span>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-secondary-subtle text-secondary rounded-pill px-3">{{ $stat->draft_count }}</span>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-info-subtle text-info rounded-pill px-3">{{ $stat->approved_count }}</span>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-success-subtle text-success rounded-pill px-3">{{ $stat->signed_count }}</span>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="5" class="text-center py-4 text-muted">
                                        <i class="ri-inbox-line fs-3 d-block mb-2"></i>
                                        Belum ada data surat
                                    </td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        {{-- Top Users --}}
        <div class="col-lg-5 mb-4">
            <div class="card card-modern h-100">
                <div class="card-header bg-transparent border-0">
                    <h5 class="mb-0"><i class="ri-trophy-line me-2 text-warning"></i>Top 5 Pembuat Surat</h5>
                </div>
                <div class="card-body">
                    @forelse($topUsers as $index => $userData)
                    <div class="d-flex align-items-center mb-3 pb-3 {{ !$loop->last ? 'border-bottom' : '' }}">
                        <div class="rank-badge rank-{{ $index + 1 }}">{{ $index + 1 }}</div>
                        <div class="ms-3 flex-grow-1">
                            <h6 class="mb-0">{{ $userData->fromUser?->name ?? 'Unknown' }}</h6>
                            <small class="text-muted">{{ $userData->fromUser?->username ?? '-' }}</small>
                        </div>
                        <div class="text-end">
                            <h5 class="mb-0 text-primary">{{ $userData->letter_count }}</h5>
                            <small class="text-muted">surat</small>
                        </div>
                    </div>
                    @empty
                    <div class="text-center py-4 text-muted">
                        <i class="ri-user-line fs-3 d-block mb-2"></i>
                        Belum ada data
                    </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>

<style>
/* Stat Cards */
.stat-card {
    border: none;
    border-radius: 16px;
    transition: all 0.3s ease;
    overflow: hidden;
}
.stat-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
}
.stat-card-primary::before { background: linear-gradient(90deg, #667eea 0%, #764ba2 100%); }
.stat-card-success::before { background: linear-gradient(90deg, #11998e 0%, #38ef7d 100%); }
.stat-card-warning::before { background: linear-gradient(90deg, #f093fb 0%, #f5576c 100%); }
.stat-card-info::before { background: linear-gradient(90deg, #4facfe 0%, #00f2fe 100%); }
.stat-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 15px 35px rgba(102, 126, 234, 0.15);
}
.stat-icon {
    width: 56px;
    height: 56px;
    border-radius: 14px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.5rem;
}

/* Card Modern */
.card-modern {
    border: none;
    border-radius: 20px;
    box-shadow: 0 5px 20px rgba(0,0,0,0.05);
}

/* Table Modern */
.table-modern thead th {
    background: linear-gradient(180deg, #f8fafc 0%, #f1f5f9 100%);
    border: none;
    font-weight: 600;
    font-size: 0.8rem;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    color: #64748b;
    padding: 1rem 0.75rem;
}
.table-modern tbody td {
    padding: 1rem 0.75rem;
    vertical-align: middle;
    border-bottom: 1px solid #f1f5f9;
}

/* Avatar */
.avatar-sm {
    width: 36px;
    height: 36px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
}
.avatar-gradient-primary {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
}

/* Rank Badge */
.rank-badge {
    width: 36px;
    height: 36px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
    font-size: 0.9rem;
}
.rank-1 { background: linear-gradient(135deg, #fbbf24 0%, #f59e0b 100%); color: white; }
.rank-2 { background: linear-gradient(135deg, #94a3b8 0%, #64748b 100%); color: white; }
.rank-3 { background: linear-gradient(135deg, #cd7f32 0%, #b8860b 100%); color: white; }
.rank-4, .rank-5 { background: #e2e8f0; color: #64748b; }

/* Button Gradient */
.btn-gradient-success {
    background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
    border: none;
    color: white;
    padding: 0.6rem 1.25rem;
    border-radius: 10px;
    font-weight: 500;
    transition: all 0.3s ease;
}
.btn-gradient-success:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(17, 153, 142, 0.35);
    color: white;
}

/* Form Modern */
.form-control-modern, .form-select-modern {
    border-radius: 10px;
    border-color: #e5e7eb;
    padding: 0.65rem 1rem;
}
.form-control-modern:focus, .form-select-modern:focus {
    border-color: #667eea;
    box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
}
</style>
@endsection

@section('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// Monthly Trend Chart
const monthlyData = @json($monthlyTrend);
const months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Ags', 'Sep', 'Okt', 'Nov', 'Des'];
const monthlyValues = months.map((_, i) => monthlyData[i + 1]?.total || 0);

new Chart(document.getElementById('monthlyTrendChart'), {
    type: 'line',
    data: {
        labels: months,
        datasets: [{
            label: 'Jumlah Surat',
            data: monthlyValues,
            borderColor: '#667eea',
            backgroundColor: 'rgba(102, 126, 234, 0.1)',
            fill: true,
            tension: 0.4,
            pointBackgroundColor: '#667eea',
            pointBorderColor: '#fff',
            pointBorderWidth: 2,
            pointRadius: 5,
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: true,
        aspectRatio: 2.5,
        plugins: {
            legend: { display: false }
        },
        scales: {
            y: {
                beginAtZero: true,
                ticks: { stepSize: 1 }
            }
        }
    }
});

// Letter Type Distribution Chart
const letterTypeData = @json($letterTypeDistribution);
console.log('Letter Type Data:', letterTypeData); // Debug log

// Prepare data - handle both empty and populated cases
let letterTypeLabels = [];
let letterTypeValues = [];
let letterTypeColors = ['#667eea', '#38ef7d', '#f093fb', '#4facfe', '#ff6b6b', '#feca57', '#48dbfb', '#ff9ff3'];

if (letterTypeData && letterTypeData.length > 0) {
    letterTypeLabels = letterTypeData.map(item => item.letter_type?.code || item.letter_type?.name || 'Unknown');
    letterTypeValues = letterTypeData.map(item => item.count || 0);
} else {
    // Default data jika kosong
    letterTypeLabels = ['Belum ada data'];
    letterTypeValues = [1];
    letterTypeColors = ['#e2e8f0'];
}

new Chart(document.getElementById('letterTypeChart'), {
    type: 'doughnut',
    data: {
        labels: letterTypeLabels,
        datasets: [{
            data: letterTypeValues,
            backgroundColor: letterTypeColors.slice(0, letterTypeLabels.length),
            borderWidth: 0,
            hoverOffset: 10
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: true,
        aspectRatio: 1.2,
        cutout: '65%',
        plugins: {
            legend: {
                position: 'bottom',
                labels: {
                    padding: 15,
                    usePointStyle: true,
                }
            }
        }
    }
});
</script>
@endsection
