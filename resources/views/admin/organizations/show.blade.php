@extends('partials.layouts.master')

@section('title', 'Detail Organisasi | NoSurat v4.0')
@section('sub-title', 'Master Data')
@section('pagetitle', 'Detail Organisasi')

@section('content')
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="card-title mb-0">{{ $organization->full_name }} ({{ $organization->code }})</h5>
        <a href="{{ route('admin.organizations.edit', $organization) }}" class="btn btn-soft-warning btn-sm"><i class="ri-pencil-line"></i> Edit</a>
    </div>
    <div class="card-body">
        <p class="mb-1">{{ $organization->address ?? '-' }}</p>
        <p class="text-muted">{{ $organization->phone ?? '-' }} | {{ $organization->email ?? '-' }}</p>
        <p>{{ $organization->branches->count() }} cabang, {{ $organization->users->count() }} user</p>

        <h6 class="mt-4">Struktur Unit</h6>
        <table class="table table-sm mb-0">
            <thead><tr><th>Kode Nomor</th><th>Level</th><th>Nama</th></tr></thead>
            <tbody>
                @forelse($units as $unit)
                <tr><td>{{ $unit->code_path }}</td><td>{{ $unit->level_label }}</td><td>{{ $unit->full_path }}</td></tr>
                @empty
                <tr><td colspan="3" class="text-muted">Belum ada unit</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
