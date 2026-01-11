@extends('partials.layouts.master')

@section('title', 'Daftar Jenis Surat | NoSurat v4.0')
@section('sub-title', 'Master Data')
@section('pagetitle', 'Jenis Surat')

@section('content')
<div class="letter-types-index">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4 class="mb-0">Daftar Jenis Surat</h4>
        <a href="{{ route('admin.letter-types.create') }}" class="btn btn-primary">
            <i class="ri-add-line me-1"></i> Tambah Jenis Surat
        </a>
    </div>

    @if(session('success'))
    <div class="alert alert-success alert-dismissible fade show">
        {{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    @endif

    <div class="row">
        @forelse($letterTypes as $type)
        <div class="col-lg-3 col-md-6 mb-4">
            <div class="card h-100">
                <div class="card-body text-center">
                    <div class="avatar avatar-lg rounded-2 mb-3" style="background-color: {{ $type->color }}20; color: {{ $type->color }}">
                        <i class="ri-file-text-line fs-4"></i>
                    </div>
                    <h5 class="mb-1">{{ $type->name }}</h5>
                    <span class="badge" style="background-color: {{ $type->color }}">{{ $type->code }}</span>
                    <p class="text-muted small mt-2 mb-0">{{ $type->letters_count ?? 0 }} surat</p>
                </div>
                <div class="card-footer bg-transparent text-center">
                    <a href="{{ route('admin.letter-types.edit', $type) }}" class="btn btn-sm btn-outline-warning">
                        <i class="ri-pencil-line"></i> Edit
                    </a>
                </div>
            </div>
        </div>
        @empty
        <div class="col-12">
            <div class="card">
                <div class="card-body text-center py-5">
                    <i class="ri-file-list-3-line fs-1 text-muted mb-3 d-block"></i>
                    <h5 class="text-muted">Belum ada jenis surat</h5>
                </div>
            </div>
        </div>
        @endforelse
    </div>
</div>
@endsection
