@extends('partials.layouts.master')

@section('title', 'Pengaturan | NoSurat v4.0')
@section('sub-title', 'Pengaturan')
@section('pagetitle', 'Pengaturan Sistem')

@section('content')
<div class="settings-index">
    <div class="row">
        {{-- Settings Menu --}}
        <div class="col-lg-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0"><i class="ri-settings-3-line me-2"></i>Menu Pengaturan</h5>
                </div>
                <div class="card-body p-0">
                    <div class="list-group list-group-flush">
                        <a href="{{ route('admin.settings.logo') }}" class="list-group-item list-group-item-action d-flex align-items-center">
                            <div class="avatar avatar-sm bg-primary-subtle text-primary rounded me-3">
                                <i class="ri-image-line"></i>
                            </div>
                            <div class="flex-grow-1">
                                <h6 class="mb-0">Logo & Branding</h6>
                                <small class="text-muted">Ubah logo aplikasi dan favicon</small>
                            </div>
                            <i class="ri-arrow-right-s-line text-muted"></i>
                        </a>
                        <a href="#" class="list-group-item list-group-item-action d-flex align-items-center disabled">
                            <div class="avatar avatar-sm bg-success-subtle text-success rounded me-3">
                                <i class="ri-mail-settings-line"></i>
                            </div>
                            <div class="flex-grow-1">
                                <h6 class="mb-0">Email Settings</h6>
                                <small class="text-muted">Konfigurasi SMTP (Coming soon)</small>
                            </div>
                            <span class="badge bg-secondary">Soon</span>
                        </a>
                        <a href="#" class="list-group-item list-group-item-action d-flex align-items-center disabled">
                            <div class="avatar avatar-sm bg-warning-subtle text-warning rounded me-3">
                                <i class="ri-notification-3-line"></i>
                            </div>
                            <div class="flex-grow-1">
                                <h6 class="mb-0">Notifikasi</h6>
                                <small class="text-muted">Pengaturan notifikasi (Coming soon)</small>
                            </div>
                            <span class="badge bg-secondary">Soon</span>
                        </a>
                        <a href="#" class="list-group-item list-group-item-action d-flex align-items-center disabled">
                            <div class="avatar avatar-sm bg-info-subtle text-info rounded me-3">
                                <i class="ri-shield-check-line"></i>
                            </div>
                            <div class="flex-grow-1">
                                <h6 class="mb-0">Keamanan</h6>
                                <small class="text-muted">Pengaturan keamanan (Coming soon)</small>
                            </div>
                            <span class="badge bg-secondary">Soon</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>

        {{-- Main Content --}}
        <div class="col-lg-8">
            {{-- System Info --}}
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="card-title mb-0"><i class="ri-information-line me-2"></i>Informasi Sistem</h5>
                </div>
                <div class="card-body">
                    <div class="row g-4">
                        <div class="col-md-6">
                            <div class="d-flex align-items-center p-3 bg-primary-subtle rounded">
                                <div class="avatar avatar-md bg-primary text-white rounded me-3">
                                    <i class="ri-mail-send-line fs-5"></i>
                                </div>
                                <div>
                                    <small class="text-muted d-block">Versi Aplikasi</small>
                                    <h5 class="mb-0">NoSurat v4.0</h5>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="d-flex align-items-center p-3 bg-success-subtle rounded">
                                <div class="avatar avatar-md bg-success text-white rounded me-3">
                                    <i class="ri-code-s-slash-line fs-5"></i>
                                </div>
                                <div>
                                    <small class="text-muted d-block">Laravel</small>
                                    <h5 class="mb-0">{{ app()->version() }}</h5>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="d-flex align-items-center p-3 bg-info-subtle rounded">
                                <div class="avatar avatar-md bg-info text-white rounded me-3">
                                    <i class="ri-server-line fs-5"></i>
                                </div>
                                <div>
                                    <small class="text-muted d-block">PHP Version</small>
                                    <h5 class="mb-0">{{ phpversion() }}</h5>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="d-flex align-items-center p-3 bg-warning-subtle rounded">
                                <div class="avatar avatar-md bg-warning text-white rounded me-3">
                                    <i class="ri-user-star-line fs-5"></i>
                                </div>
                                <div>
                                    <small class="text-muted d-block">Login Sebagai</small>
                                    <h5 class="mb-0">{{ auth()->user()->name ?? 'Guest' }}</h5>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Letter Numbering Format --}}
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0"><i class="ri-hashtag me-2"></i>Format Penomoran Surat</h5>
                </div>
                <div class="card-body">
                    <div class="alert alert-primary border-0 mb-4">
                        <div class="d-flex align-items-center">
                            <i class="ri-file-text-line fs-3 me-3"></i>
                            <div>
                                <h6 class="alert-heading mb-1">Format Aktif</h6>
                                <code class="fs-5">{nomor}/{kode surat}/{kode org}/{kode unit}/{kode cabang}/{bulan romawi}/{tahun}</code>
                            </div>
                        </div>
                    </div>
                    
                    <div class="table-responsive">
                        <table class="table table-sm table-bordered mb-0">
                            <thead class="bg-light">
                                <tr>
                                    <th width="150">Komponen</th>
                                    <th>Deskripsi</th>
                                    <th width="100">Contoh</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr><td><code>{nomor}</code></td><td>5 digit nomor urut per departemen per tahun</td><td>00001</td></tr>
                                <tr><td><code>{kode surat}</code></td><td>3 huruf kode jenis surat</td><td>SKP</td></tr>
                                <tr><td><code>{kode org}</code></td><td>3 huruf kode organisasi</td><td>YTP</td></tr>
                                <tr><td><code>{kode unit}</code></td><td>Kode divisi, departemen, dan sub departemen</td><td>OPS-ICT-DEV</td></tr>
                                <tr><td><code>{kode cabang}</code></td><td>3 huruf kode cabang</td><td>JKT</td></tr>
                                <tr><td><code>{bulan romawi}</code></td><td>Bulan dalam format romawi</td><td>I-XII</td></tr>
                                <tr><td><code>{tahun}</code></td><td>4 digit tahun</td><td>2026</td></tr>
                            </tbody>
                        </table>
                    </div>
                    
                    <div class="alert alert-success border-0 mt-4 mb-0">
                        <i class="ri-check-line me-2"></i>
                        <strong>Hasil:</strong> <code class="fs-5">00001/SKP/YTP/OPS-ICT-DEV/JKT/I/2026</code>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
