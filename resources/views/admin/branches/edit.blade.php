@extends('partials.layouts.master')

@section('title', 'Edit Cabang | NoSurat v4.0')
@section('sub-title', 'Master Data')
@section('pagetitle', 'Edit Cabang')

@section('content')
<div class="branch-edit">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Edit Cabang</h5>
                </div>
                <div class="card-body">
                    <form action="{{ route('admin.branches.update', $branch->id) }}" method="POST">
                        @csrf
                        @method('PUT')
                        
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Organisasi <span class="text-danger">*</span></label>
                                <select name="organization_id" class="form-select @error('organization_id') is-invalid @enderror" required>
                                    <option value="">-- Pilih Organisasi --</option>
                                    @if(auth()->user()->isSuperAdmin())
                                        @php
                                            // Check if branch is linked to more than 1 organization (implying "All" or multiple)
                                            // We check against total organizations count or just if > 1 for simplicity of "All"
                                            $isAll = $branch->organizations->count() > 1;
                                        @endphp
                                    <option value="all" {{ old('organization_id', $isAll ? 'all' : $branch->organization_id) == 'all' ? 'selected' : '' }}>Semua Organisasi</option>
                                    @endif
                                    @foreach($organizations as $org)
                                    <option value="{{ $org->id }}" {{ old('organization_id', $branch->organization_id) == $org->id && !($branch->organizations->count() > 1) ? 'selected' : '' }}>
                                        {{ $org->short_name }} ({{ $org->code }})
                                    </option>
                                    @endforeach
                                </select>
                                @error('organization_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            
                            <div class="col-md-3">
                                <label class="form-label">Kode Cabang <span class="text-danger">*</span></label>
                                <input type="text" name="code" class="form-control text-uppercase @error('code') is-invalid @enderror" value="{{ old('code', $branch->code) }}" maxlength="3" placeholder="JKT" required>
                                @error('code')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                <small class="text-muted">3 huruf kode cabang</small>
                            </div>
                            
                            <div class="col-md-3">
                                <label class="form-label">Management Code <span class="text-danger">*</span></label>
                                <input type="text" name="management_code" class="form-control text-uppercase @error('management_code') is-invalid @enderror" value="{{ old('management_code', $branch->management_code) }}" maxlength="3" placeholder="JKT" required>
                                @error('management_code')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                <small class="text-muted">Kode untuk surat</small>
                            </div>
                            
                            <div class="col-12">
                                <label class="form-label">Nama Cabang <span class="text-danger">*</span></label>
                                <input type="text" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $branch->name) }}" placeholder="Jakarta Pusat" required>
                                @error('name')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            
                            <div class="col-12">
                                <label class="form-label">Alamat</label>
                                <textarea name="address" class="form-control @error('address') is-invalid @enderror" rows="2" placeholder="Alamat lengkap cabang">{{ old('address', $branch->address) }}</textarea>
                                @error('address')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            
                            <div class="col-md-6">
                                <label class="form-label">Telepon</label>
                                <input type="text" name="phone" class="form-control @error('phone') is-invalid @enderror" value="{{ old('phone', $branch->phone) }}" placeholder="021-1234567">
                                @error('phone')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            
                            <div class="col-md-6">
                                <label class="form-label">Email</label>
                                <input type="email" name="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email', $branch->email) }}" placeholder="cabang@company.com">
                                @error('email')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">Status</label>
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" name="is_active" value="1" id="isActiveCheck" {{ old('is_active', $branch->is_active ?? true) ? 'checked' : '' }}>
                                    <label class="form-check-label" for="isActiveCheck">Aktif</label>
                                </div>
                            </div>
                        </div>
                        
                        <hr class="my-4">
                        
                        <div class="d-flex justify-content-between">
                            <a href="{{ route('admin.branches.index') }}" class="btn btn-outline-secondary">
                                <i class="ri-arrow-left-line me-1"></i> Kembali
                            </a>
                            <button type="submit" class="btn btn-primary">
                                <i class="ri-save-line me-1"></i> Simpan Perubahan
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
