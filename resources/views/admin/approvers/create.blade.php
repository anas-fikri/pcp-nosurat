@extends('partials.layouts.master')

@section('title', 'Tambah Yang Menyetujui | NoSurat v4.0')
@section('sub-title', 'Master Data')
@section('pagetitle', 'Tambah Yang Menyetujui')

@section('content')
<div class="approver-create">
    <div class="row justify-content-center">
        <div class="col-lg-6">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Tambah Yang Menyetujui Baru</h5>
                </div>
                <div class="card-body">
                    <form action="{{ route('admin.approvers.store') }}" method="POST">
                        @csrf
                        
                        <div class="mb-3">
                            <label class="form-label">Nama <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name') }}" placeholder="Contoh: Direktur Utama" required>
                            @error('name')
                            <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Level Hierarki <span class="text-danger">*</span></label>
                            <input type="number" name="hierarchy_level" class="form-control @error('hierarchy_level') is-invalid @enderror" value="{{ old('hierarchy_level', 1) }}" min="1" required>
                            @error('hierarchy_level')
                            <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <small class="text-muted">Level 1 = tertinggi (paling berhak menyetujui)</small>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Organisasi</label>
                            <select name="organization_id" class="form-select @error('organization_id') is-invalid @enderror">
                                <option value="">-- Semua Organisasi --</option>
                                @foreach($organizations as $org)
                                <option value="{{ $org->id }}" {{ old('organization_id') == $org->id ? 'selected' : '' }}>
                                    {{ $org->short_name }} ({{ $org->code }})
                                </option>
                                @endforeach
                            </select>
                            @error('organization_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <small class="text-muted">Kosongkan jika berlaku untuk semua organisasi</small>
                        </div>
                        
                        <hr class="my-4">
                        
                        <div class="d-flex justify-content-between">
                            <a href="{{ route('admin.approvers.index') }}" class="btn btn-outline-secondary">
                                <i class="ri-arrow-left-line me-1"></i> Kembali
                            </a>
                            <button type="submit" class="btn btn-primary">
                                <i class="ri-save-line me-1"></i> Simpan
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
