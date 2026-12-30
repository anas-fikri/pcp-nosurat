@extends('partials.layouts.master')

@section('title', 'Profil Saya | NoSurat v4.0')
@section('sub-title', 'Profil')
@section('pagetitle', 'Profil Saya')

@section('content')
<div class="user-profile">
    @if(session('success'))
    <div class="alert alert-success alert-dismissible fade show mb-4">
        {{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    @endif

    <div class="row">
        {{-- Profile Card --}}
        <div class="col-lg-4">
            <div class="card">
                <div class="card-body text-center">
                    <div class="avatar avatar-xxl bg-primary-subtle text-primary rounded-circle mx-auto mb-3">
                        <i class="ri-user-line fs-1"></i>
                    </div>
                    <h4 class="mb-1">{{ $user->full_name ?? $user->name }}</h4>
                    <p class="text-muted mb-3">{{ $user->email }}</p>
                    
                    <div class="d-flex justify-content-center gap-2 mb-3">
                        @if($user->isSuperAdmin())
                        <span class="badge bg-danger">Super Admin</span>
                        @elseif($user->isAdmin())
                        <span class="badge bg-warning">Admin</span>
                        @else
                        <span class="badge bg-info">User</span>
                        @endif
                        
                        @if($user->is_active)
                        <span class="badge bg-success">Aktif</span>
                        @else
                        <span class="badge bg-secondary">Tidak Aktif</span>
                        @endif
                    </div>
                    
                    <a href="{{ route('user.profile.edit') }}" class="btn btn-primary w-100">
                        <i class="ri-pencil-line me-1"></i> Edit Profil
                    </a>
                </div>
            </div>
        </div>

        {{-- Profile Details --}}
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Informasi Profil</h5>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label text-muted small">Nama Depan</label>
                            <p class="fw-medium mb-0">{{ $user->first_name ?? '-' }}</p>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label text-muted small">Nama Belakang</label>
                            <p class="fw-medium mb-0">{{ $user->last_name ?? '-' }}</p>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label text-muted small">Username</label>
                            <p class="fw-medium mb-0">{{ $user->username ?? '-' }}</p>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label text-muted small">Email</label>
                            <p class="fw-medium mb-0">{{ $user->email }}</p>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label text-muted small">Telepon</label>
                            <p class="fw-medium mb-0">{{ $user->phone ?? '-' }}</p>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label text-muted small">Employee ID</label>
                            <p class="fw-medium mb-0">{{ $user->employee_id ?? '-' }}</p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card mt-4">
                <div class="card-header">
                    <h5 class="card-title mb-0">Informasi Organisasi</h5>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label text-muted small">Organisasi</label>
                            <p class="fw-medium mb-0">{{ $user->organization->full_name ?? '-' }}</p>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label text-muted small">Departemen</label>
                            <p class="fw-medium mb-0">{{ $user->department?->full_path ?? '-' }}</p>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label text-muted small">Cabang</label>
                            <p class="fw-medium mb-0">{{ $user->branch->name ?? '-' }}</p>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label text-muted small">Jabatan</label>
                            <p class="fw-medium mb-0">{{ $user->position->name ?? '-' }}</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
