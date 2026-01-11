@extends('partials.layouts.master')

@section('title', 'Tambah Organisasi | NoSurat v4.0')
@section('sub-title', 'Master Data')
@section('pagetitle', 'Tambah Organisasi')

@section('content')
<div class="organization-create">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Tambah Organisasi Baru</h5>
                </div>
                <div class="card-body">
                    <form action="{{ route('admin.organizations.store') }}" method="POST">
                        @csrf
                        
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label">Kode Organisasi <span class="text-danger">*</span></label>
                                <input type="text" name="code" class="form-control text-uppercase @error('code') is-invalid @enderror" value="{{ old('code') }}" maxlength="3" placeholder="YTP" required>
                                @error('code')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                <small class="text-muted">3 huruf kode organisasi</small>
                            </div>
                            
                            <div class="col-md-4">
                                <label class="form-label">Management Code <span class="text-danger">*</span></label>
                                <input type="text" name="management_code" class="form-control text-uppercase @error('management_code') is-invalid @enderror" value="{{ old('management_code') }}" maxlength="3" placeholder="YTP" required>
                                @error('management_code')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                <small class="text-muted">Kode untuk penomoran surat</small>
                            </div>
                            
                            <div class="col-md-4">
                                <label class="form-label">Nama Singkat <span class="text-danger">*</span></label>
                                <input type="text" name="short_name" class="form-control @error('short_name') is-invalid @enderror" value="{{ old('short_name') }}" placeholder="Yapindo Transportama" required>
                                @error('short_name')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            
                            <div class="col-12">
                                <label class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
                                <input type="text" name="full_name" class="form-control @error('full_name') is-invalid @enderror" value="{{ old('full_name') }}" placeholder="PT Yapindo Transportama" required>
                                @error('full_name')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            
                            <div class="col-12">
                                <label class="form-label">Alamat</label>
                                <textarea name="address" class="form-control @error('address') is-invalid @enderror" rows="2" placeholder="Alamat lengkap organisasi">{{ old('address') }}</textarea>
                                @error('address')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            
                            <div class="col-md-6">
                                <label class="form-label">Telepon</label>
                                <input type="text" name="phone" class="form-control @error('phone') is-invalid @enderror" value="{{ old('phone') }}" placeholder="021-1234567">
                                @error('phone')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            
                            <div class="col-md-6">
                                <label class="form-label">Email</label>
                                <input type="email" name="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email') }}" placeholder="info@company.com">
                                @error('email')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        
                        <hr class="my-4">
                        
                        <div class="d-flex justify-content-between">
                            <a href="{{ route('admin.organizations.index') }}" class="btn btn-outline-secondary">
                                <i class="ri-arrow-left-line me-1"></i> Kembali
                            </a>
                            <button type="submit" class="btn btn-primary">
                                <i class="ri-save-line me-1"></i> Simpan Organisasi
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
