@extends('partials.layouts.master')

@section('title', 'Dashboard | ' . getAppSettings('app_name', 'NoSurat'))

@section('css')
    @include('partials.head-css')
    <!-- ApexCharts -->
    <link rel="stylesheet" href="{{ asset('assets/libs/apexcharts/apexcharts.css') }}">
    <style>
        .stat-card {
            background: linear-gradient(135deg, var(--bg-start) 0%, var(--bg-end) 100%);
            border-radius: 16px;
            padding: 24px;
            color: white;
            position: relative;
            overflow: hidden;
        }
        .stat-card::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 100%;
            height: 200%;
            background: rgba(255,255,255,0.1);
            border-radius: 50%;
        }
        .stat-card.primary { --bg-start: #667eea; --bg-end: #764ba2; }
        .stat-card.success { --bg-start: #11998e; --bg-end: #38ef7d; }
        .stat-card.warning { --bg-start: #f093fb; --bg-end: #f5576c; }
        .stat-card.info { --bg-start: #4facfe; --bg-end: #00f2fe; }
        .stat-card .stat-icon {
            font-size: 48px;
            opacity: 0.3;
            position: absolute;
            right: 20px;
            top: 20px;
        }
        .stat-card .stat-value {
            font-size: 2.5rem;
            font-weight: 700;
            line-height: 1;
        }
        .stat-card .stat-label {
            opacity: 0.9;
            font-size: 14px;
        }
        .letter-number-badge {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 6px 12px;
            border-radius: 8px;
            font-family: monospace;
            font-weight: 600;
            font-size: 12px;
        }
        .status-badge {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        .status-draft { background: #fef3c7; color: #92400e; }
        .status-pending { background: #dbeafe; color: #1e40af; }
        .status-approved { background: #d1fae5; color: #065f46; }
        .status-rejected { background: #fee2e2; color: #991b1b; }
    </style>
@endsection

@section('content')
    @include('partials.top-wrapper')
    @include('partials.title-meta', ['title' => 'Dashboard', 'subtitle' => 'Dashboard Surat'])
    
    <div class="row g-4 mb-4">
        <!-- Total Surat -->
        <div class="col-lg-3 col-md-6">
            <div class="stat-card primary">
                <i class="ri-file-text-line stat-icon"></i>
                <div class="stat-value">{{ $stats['total'] ?? 0 }}</div>
                <div class="stat-label mt-2">Total Surat</div>
            </div>
        </div>
        
        <!-- Bulan Ini -->
        <div class="col-lg-3 col-md-6">
            <div class="stat-card success">
                <i class="ri-calendar-check-line stat-icon"></i>
                <div class="stat-value">{{ $stats['this_month'] ?? 0 }}</div>
                <div class="stat-label mt-2">Surat Bulan Ini</div>
            </div>
        </div>
        
        <!-- Menunggu Persetujuan -->
        <div class="col-lg-3 col-md-6">
            <div class="stat-card warning">
                <i class="ri-time-line stat-icon"></i>
                <div class="stat-value">{{ $stats['pending'] ?? 0 }}</div>
                <div class="stat-label mt-2">Menunggu Persetujuan</div>
            </div>
        </div>
        
        <!-- Disetujui -->
        <div class="col-lg-3 col-md-6">
            <div class="stat-card info">
                <i class="ri-checkbox-circle-line stat-icon"></i>
                <div class="stat-value">{{ $stats['approved'] ?? 0 }}</div>
                <div class="stat-label mt-2">Disetujui</div>
            </div>
        </div>
    </div>
    
    <div class="row g-4">
        <!-- Chart Section -->
        <div class="col-lg-8">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0">
                        <i class="ri-bar-chart-2-line me-2 text-primary"></i>
                        Statistik Surat per Bulan
                    </h5>
                    <span class="badge bg-primary-subtle text-primary">{{ date('Y') }}</span>
                </div>
                <div class="card-body">
                    <div id="monthlyChart" style="height: 320px;"></div>
                </div>
            </div>
        </div>
        
        <!-- Letter Type Distribution -->
        <div class="col-lg-4">
            <div class="card h-100">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="ri-pie-chart-2-line me-2 text-primary"></i>
                        Distribusi Jenis Surat
                    </h5>
                </div>
                <div class="card-body d-flex flex-column">
                    <div id="letterTypeChart" style="height: 200px; flex-shrink: 0;"></div>
                    @if(isset($letterTypeStats) && count($letterTypeStats) > 0)
                    <div class="mt-3 flex-grow-1">
                        @foreach($letterTypeStats as $type)
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="d-flex align-items-center gap-2">
                                <span class="rounded-circle d-inline-block" style="width: 10px; height: 10px; background: {{ $type['color'] ?? '#667eea' }}"></span>
                                {{ $type['name'] }}
                            </span>
                            <span class="fw-bold">{{ number_format($type['count']) }}</span>
                        </div>
                        @endforeach
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
    
    <!-- Recent Letters Table -->
    <div class="row mt-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0">
                        <i class="ri-history-line me-2 text-primary"></i>
                        Surat Terbaru
                    </h5>
                    <a href="{{ route('user.letters.index') }}" class="btn btn-sm btn-primary">
                        <i class="ri-eye-line me-1"></i> Lihat Semua
                    </a>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Nomor Surat</th>
                                    <th>Perihal</th>
                                    <th>Jenis</th>
                                    <th>Status</th>
                                    <th>Tanggal</th>
                                    <th class="text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($recentLetters ?? [] as $letter)
                                <tr>
                                    <td>
                                        <span class="letter-number-badge">{{ $letter->letter_number ?? '-' }}</span>
                                    </td>
                                    <td>
                                        <div class="fw-medium">{{ Str::limit($letter->subject, 40) }}</div>
                                        <small class="text-muted">{{ $letter->creator->name ?? 'N/A' }}</small>
                                    </td>
                                    <td>
                                        <span class="badge" style="background: {{ $letter->letterType->color ?? '#6c757d' }}20; color: {{ $letter->letterType->color ?? '#6c757d' }}">
                                            {{ $letter->letterType->code ?? '-' }}
                                        </span>
                                    </td>
                                    <td>
                                        @php
                                            $statusClass = match($letter->status ?? 'draft') {
                                                'draft' => 'status-draft',
                                                'pending' => 'status-pending',
                                                'approved' => 'status-approved',
                                                'rejected' => 'status-rejected',
                                                default => 'bg-secondary-subtle text-secondary'
                                            };
                                            $statusLabel = match($letter->status ?? 'draft') {
                                                'draft' => 'Draft',
                                                'pending' => 'Pending',
                                                'approved' => 'Disetujui',
                                                'rejected' => 'Ditolak',
                                                default => ucfirst($letter->status ?? 'Draft')
                                            };
                                        @endphp
                                        <span class="status-badge {{ $statusClass }}">{{ $statusLabel }}</span>
                                    </td>
                                    <td>
                                        <span class="text-muted">{{ $letter->created_at?->format('d M Y') ?? '-' }}</span>
                                    </td>
                                    <td class="text-center">
                                        <a href="{{ route('user.letters.show', $letter->id) }}" class="btn btn-sm btn-light-primary" title="Lihat">
                                            <i class="ri-eye-line"></i>
                                        </a>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="6" class="text-center py-5">
                                        <div class="text-muted">
                                            <i class="ri-file-text-line fs-1 d-block mb-2"></i>
                                            Belum ada surat. <a href="{{ route('user.letters.create') }}" class="text-primary">Buat surat baru</a>
                                        </div>
                                    </td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    @include('partials.bottom-wrapper')
@endsection

@section('js')
    <script src="{{ asset('assets/libs/apexcharts/apexcharts.min.js') }}"></script>
    @php
        $chartMonthlyData = $monthlyStats ?? [0,0,0,0,0,0,0,0,0,0,0,0];
        $chartTypeLabels = isset($letterTypeStats) && count($letterTypeStats) > 0 
            ? array_column($letterTypeStats, 'name') 
            : ['SKP', 'SPT', 'MEM', 'SPK'];
        $chartTypeData = isset($letterTypeStats) && count($letterTypeStats) > 0 
            ? array_column($letterTypeStats, 'count') 
            : [0, 0, 0, 0];
        $chartTypeColors = isset($letterTypeStats) && count($letterTypeStats) > 0 
            ? array_column($letterTypeStats, 'color') 
            : ['#667eea', '#38ef7d', '#f5576c', '#4facfe'];
    @endphp
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Monthly Chart
            var monthlyData = {!! json_encode($chartMonthlyData) !!};
            var monthlyOptions = {
                series: [{
                    name: 'Jumlah Surat',
                    data: monthlyData
                }],
                chart: {
                    type: 'area',
                    height: 320,
                    toolbar: { show: false },
                    sparkline: { enabled: false }
                },
                colors: ['#667eea'],
                fill: {
                    type: 'gradient',
                    gradient: {
                        shadeIntensity: 1,
                        type: 'vertical',
                        opacityFrom: 0.7,
                        opacityTo: 0.1,
                        stops: [0, 100]
                    }
                },
                stroke: {
                    curve: 'smooth',
                    width: 3
                },
                dataLabels: { enabled: false },
                xaxis: {
                    categories: ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'],
                    axisBorder: { show: false },
                    axisTicks: { show: false }
                },
                yaxis: {
                    min: 0,
                    forceNiceScale: true
                },
                grid: {
                    borderColor: '#f1f1f1',
                    strokeDashArray: 3
                },
                tooltip: {
                    y: { formatter: function(val) { return val + ' surat'; } }
                }
            };
            var monthlyChart = new ApexCharts(document.querySelector("#monthlyChart"), monthlyOptions);
            monthlyChart.render();
            
            // Letter Type Donut Chart
            var typeLabels = {!! json_encode($chartTypeLabels) !!};
            var typeData = {!! json_encode($chartTypeData) !!};
            var typeColors = {!! json_encode($chartTypeColors) !!};
            
            var typeOptions = {
                series: typeData.length > 0 && typeData.some(v => v > 0) ? typeData : [1],
                chart: {
                    type: 'donut',
                    height: 200
                },
                labels: typeData.length > 0 && typeData.some(v => v > 0) ? typeLabels : ['Belum ada data'],
                colors: typeData.length > 0 && typeData.some(v => v > 0) ? typeColors : ['#e5e7eb'],
                legend: { show: false },
                plotOptions: {
                    pie: {
                        donut: {
                            size: '70%',
                            labels: {
                                show: true,
                                name: { show: true },
                                value: { show: true, fontSize: '24px', fontWeight: 700 },
                                total: {
                                    show: true,
                                    label: 'Total',
                                    formatter: function(w) {
                                        return w.globals.seriesTotals.reduce((a, b) => a + b, 0);
                                    }
                                }
                            }
                        }
                    }
                },
                dataLabels: { enabled: false },
                stroke: { width: 0 }
            };
            var typeChart = new ApexCharts(document.querySelector("#letterTypeChart"), typeOptions);
            typeChart.render();
        });
    </script>
@endsection
