@extends('partials.layouts.master')

@section('title', 'Admin Dashboard | NoSurat v4.0')
@section('sub-title', 'Admin Dashboard')
@section('pagetitle', 'Admin Dashboard')

@section('content')
<div class="admin-dashboard">
    {{-- Statistics Cards --}}
    <div class="row mb-4">
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="card stat-card gradient-primary h-100">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <p class="stat-label mb-2">Organisasi</p>
                            <h2 class="stat-value mb-0">{{ $stats['organizations'] ?? 0 }}</h2>
                        </div>
                        <div class="stat-icon">
                            <i class="ri-building-line"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="card stat-card gradient-success h-100">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <p class="stat-label mb-2">Departemen</p>
                            <h2 class="stat-value mb-0">{{ $stats['departments'] ?? 0 }}</h2>
                        </div>
                        <div class="stat-icon">
                            <i class="ri-team-line"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="card stat-card gradient-info h-100">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <p class="stat-label mb-2">Users</p>
                            <h2 class="stat-value mb-0">{{ $stats['users'] ?? 0 }}</h2>
                        </div>
                        <div class="stat-icon">
                            <i class="ri-user-line"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="card stat-card gradient-warning h-100">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <p class="stat-label mb-2">Total Surat</p>
                            <h2 class="stat-value mb-0">{{ $stats['letters'] ?? 0 }}</h2>
                        </div>
                        <div class="stat-icon">
                            <i class="ri-file-text-line"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Quick Actions --}}
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Aksi Cepat</h5>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-lg-3 col-md-6">
                            <a href="{{ route('admin.organizations.create') }}" class="btn btn-soft-primary w-100 py-3">
                                <i class="ri-building-line fs-4 d-block mb-2"></i>
                                Tambah Organisasi
                            </a>
                        </div>
                        <div class="col-lg-3 col-md-6">
                            <a href="{{ route('admin.departments.create') }}" class="btn btn-soft-success w-100 py-3">
                                <i class="ri-team-line fs-4 d-block mb-2"></i>
                                Tambah Departemen
                            </a>
                        </div>
                        <div class="col-lg-3 col-md-6">
                            <a href="{{ route('admin.branches.create') }}" class="btn btn-soft-info w-100 py-3">
                                <i class="ri-map-pin-line fs-4 d-block mb-2"></i>
                                Tambah Cabang
                            </a>
                        </div>
                        <div class="col-lg-3 col-md-6">
                            <a href="{{ route('admin.letter-types.create') }}" class="btn btn-soft-warning w-100 py-3">
                                <i class="ri-file-list-3-line fs-4 d-block mb-2"></i>
                                Tambah Jenis Surat
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- System Info --}}
    <div class="row">
        <div class="col-lg-6">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Informasi Sistem</h5>
                </div>
                <div class="card-body">
                    <ul class="list-group list-group-flush">
                        <li class="list-group-item d-flex justify-content-between">
                            <span>Versi Aplikasi</span>
                            <span class="badge bg-primary">v4.0</span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between">
                            <span>Laravel Version</span>
                            <span class="text-muted">{{ app()->version() }}</span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between">
                            <span>PHP Version</span>
                            <span class="text-muted">{{ phpversion() }}</span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between">
                            <span>User</span>
                            <span class="text-muted">{{ auth()->user()->name ?? 'Guest' }}</span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between">
                            <span>Role</span>
                            <span class="badge bg-success">
                                @if(auth()->user()->isSuperAdmin())
                                    Super Admin
                                @elseif(auth()->user()->isAdmin())
                                    Admin
                                @else
                                    User
                                @endif
                            </span>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Format Penomoran Surat</h5>
                </div>
                <div class="card-body">
                    <div class="alert alert-info">
                        <h6 class="alert-heading">Format:</h6>
                        <code class="fs-6">{nomor urut}/{kode surat}/{kode org}/{kode unit}/{kode cabang}/{bulan romawi}/{tahun}</code>
                        <hr>
                        <p class="mb-0"><strong>Contoh:</strong> <code>00001/SKP/YTP/OPS-ICT-DEV/JKT/I/2026</code></p>
                    </div>
                    <ul class="list-unstyled mb-0">
                        <li><i class="ri-check-line text-success me-2"></i>5 digit nomor urut per departemen per tahun</li>
                        <li><i class="ri-check-line text-success me-2"></i>3 huruf kode jenis surat</li>
                        <li><i class="ri-check-line text-success me-2"></i>3 huruf kode organisasi</li>
                        <li><i class="ri-check-line text-success me-2"></i>Kode divisi, departemen, dan sub departemen</li>
                        <li><i class="ri-check-line text-success me-2"></i>3 huruf kode cabang</li>
                        <li><i class="ri-check-line text-success me-2"></i>Bulan dalam format romawi</li>
                        <li><i class="ri-check-line text-success me-2"></i>4 digit tahun</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    {{-- Department Letter Statistics --}}
    <div class="row mt-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0"><i class="ri-bar-chart-grouped-line me-2 text-primary"></i>Jumlah Surat per Departemen</h5>
                </div>
                <div class="card-body">
                    @if(isset($departmentLetterStats) && count($departmentLetterStats) > 0)
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>No</th>
                                    <th>Departemen</th>
                                    <th class="text-center">Jumlah Surat</th>
                                    <th>Progress</th>
                                </tr>
                            </thead>
                            <tbody>
                                @php
                                    $maxCount = $departmentLetterStats->max('count');
                                @endphp
                                @foreach($departmentLetterStats as $index => $dept)
                                <tr>
                                    <td>{{ $index + 1 }}</td>
                                    <td><strong>{{ $dept->departemen ?? 'Tidak diketahui' }}</strong></td>
                                    <td class="text-center">
                                        <span class="badge bg-primary-subtle text-primary fs-6">{{ number_format($dept->count) }}</span>
                                    </td>
                                    <td style="width: 40%">
                                        <div class="progress" style="height: 8px;">
                                            <div class="progress-bar bg-primary" role="progressbar" style="width: {{ $maxCount > 0 ? ($dept->count / $maxCount * 100) : 0 }}%"></div>
                                        </div>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @else
                    <div class="text-center py-4 text-muted">
                        <i class="ri-file-text-line fs-1 d-block mb-2"></i>
                        Belum ada data surat per departemen
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('js')
<script type="module" src="{{ asset('assets/js/pages/countup.init.js') }}"></script>
@endsection
