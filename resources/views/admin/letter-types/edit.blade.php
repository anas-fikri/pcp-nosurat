@extends('partials.layouts.master')

@section('title', 'Edit Jenis Surat | NoSurat v4.0')
@section('sub-title', 'Master Data')
@section('pagetitle', 'Edit Jenis Surat')

@section('content')
<div class="letter-type-edit">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Edit Jenis Surat</h5>
                </div>
                <div class="card-body">
                    <form action="{{ route('admin.letter-types.update', $letterType) }}" method="POST">
                        @csrf
                        @method('PUT')
                        
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Organisasi <span class="text-danger">*</span></label>
                                <select name="organization_id" class="form-select @error('organization_id') is-invalid @enderror" required>
                                    <option value="">-- Pilih Organisasi --</option>
                                    @foreach($organizations as $org)
                                    <option value="{{ $org->id }}" {{ old('organization_id', $letterType->organization_id) == $org->id ? 'selected' : '' }}>
                                        {{ $org->short_name }} ({{ $org->code }})
                                    </option>
                                    @endforeach
                                </select>
                                @error('organization_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            
                            <div class="col-md-3">
                                <label class="form-label">Kode <span class="text-danger">*</span></label>
                                <input type="text" name="code" class="form-control text-uppercase @error('code') is-invalid @enderror" value="{{ old('code', $letterType->code) }}" maxlength="3" required>
                                @error('code')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            
                            <div class="col-md-3">
                                <label class="form-label">Management Code</label>
                                <input type="text" class="form-control text-uppercase" value="{{ $letterType->management_code }}" disabled>
                                <small class="text-muted">Tidak dapat diubah</small>
                            </div>
                            
                            <div class="col-md-8">
                                <label class="form-label">Nama Jenis Surat <span class="text-danger">*</span></label>
                                <input type="text" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $letterType->name) }}" required>
                                @error('name')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            
                            <div class="col-md-4">
                                <label class="form-label">Warna</label>
                                <input type="color" name="color" class="form-control form-control-color w-100 @error('color') is-invalid @enderror" value="{{ old('color', $letterType->color ?? '#667eea') }}">
                                @error('color')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            
                            <div class="col-12">
                                <label class="form-label">Deskripsi</label>
                                <textarea name="description" class="form-control @error('description') is-invalid @enderror" rows="2">{{ old('description', $letterType->description) }}</textarea>
                                @error('description')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            
                            <div class="col-md-6">
                                <div class="form-check">
                                    <input type="hidden" name="requires_approval" value="0">
                                    <input type="checkbox" name="requires_approval" value="1" class="form-check-input" id="requires_approval" {{ old('requires_approval', $letterType->requires_approval) ? 'checked' : '' }}>
                                    <label class="form-check-label" for="requires_approval">Membutuhkan Persetujuan</label>
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="form-check">
                                    <input type="hidden" name="is_active" value="0">
                                    <input type="checkbox" name="is_active" value="1" class="form-check-input" id="is_active" {{ old('is_active', $letterType->is_active) ? 'checked' : '' }}>
                                    <label class="form-check-label" for="is_active">Aktif</label>
                                </div>
                            </div>
                        </div>
                        
                        <hr class="my-4">
                        
                        <div class="d-flex justify-content-between">
                            <a href="{{ route('admin.letter-types.index') }}" class="btn btn-outline-secondary">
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
