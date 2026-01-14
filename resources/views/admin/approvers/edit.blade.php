@extends('partials.layouts.master')

@section('title', 'Edit Yang Menyetujui | NoSurat v4.0')
@section('sub-title', 'Master Data')
@section('pagetitle', 'Edit Yang Menyetujui')

@section('content')
<div class="approver-edit">
    <div class="row justify-content-center">
        <div class="col-lg-6">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Edit Yang Menyetujui</h5>
                </div>
                <div class="card-body">
                    <form action="{{ route('admin.approvers.update', $approver) }}" method="POST">
                        @csrf
                        @method('PUT')
                        
                        <div class="mb-3">
                            <label class="form-label">Nama <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $approver->name) }}" required>
                            @error('name')
                            <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Level Hierarki <span class="text-danger">*</span></label>
                            <input type="number" name="hierarchy_level" class="form-control @error('hierarchy_level') is-invalid @enderror" value="{{ old('hierarchy_level', $approver->hierarchy_level) }}" min="1" required>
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
                                <option value="{{ $org->id }}" {{ old('organization_id', $approver->organization_id) == $org->id ? 'selected' : '' }}>
                                    {{ $org->short_name }} ({{ $org->code }})
                                </option>
                                @endforeach
                            </select>
                            @error('organization_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <div class="form-check">
                                <input type="hidden" name="is_active" value="0">
                                <input type="checkbox" name="is_active" value="1" class="form-check-input" id="is_active" {{ old('is_active', $approver->is_active) ? 'checked' : '' }}>
                                <label class="form-check-label" for="is_active">Aktif</label>
                            </div>
                        </div>
                        
                        <hr class="my-4">
                        
                        <div class="d-flex justify-content-between">
                            <a href="{{ route('admin.approvers.index') }}" class="btn btn-outline-secondary">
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
