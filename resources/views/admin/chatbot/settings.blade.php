@extends('partials.layouts.master')

@section('title', 'Pengaturan Chatbot | NoSurat v4.0')
@section('sub-title', 'Chatbot')
@section('pagetitle', 'Pengaturan')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card card-modern">
            <div class="card-header border-bottom-0 pt-4 px-4">
                <h5 class="card-title fw-bold mb-1">Pengaturan Chatbot</h5>
                <p class="text-muted mb-0">Atur pesan default dan kontak admin WhatsApp</p>
            </div>
            <div class="card-body p-4">
                @if(session('success'))
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="ri-check-circle-line me-2"></i> {{ session('success') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif

                <form action="{{ route('admin.chatbot.settings.update') }}" method="POST">
                    @csrf
                    @method('PUT')
                    
                    <h6 class="fw-bold text-primary mb-3"><i class="ri-chat-settings-line me-2"></i>Pesan Otomatis</h6>
                    
                    <div class="mb-4">
                        <label class="form-label fw-medium">Greeting Message (Sapaan Awal)</label>
                        <textarea name="greeting_message" class="form-control form-control-modern" rows="2" required>{{ $settings['greeting_message']->value ?? '' }}</textarea>
                        <small class="text-muted">Pesan yang muncul pertama kali saat user membuka chat.</small>
                    </div>

                    <div class="mb-4">
                        <label class="form-label fw-medium">Fallback Message (Tidak Ada Jawaban)</label>
                        <textarea name="fallback_message" class="form-control form-control-modern" rows="2" required>{{ $settings['fallback_message']->value ?? '' }}</textarea>
                        <small class="text-muted">Pesan ketika chatbot tidak menemukan jawaban yang cocok.</small>
                    </div>

                    <hr class="my-4 border-light">

                    <h6 class="fw-bold text-success mb-3"><i class="ri-whatsapp-line me-2"></i>Kontak WhatsApp Admin</h6>
                    
                    @php
                        $admin1 = json_decode($settings['whatsapp_admin_1']->value ?? '{}', true);
                        $admin2 = json_decode($settings['whatsapp_admin_2']->value ?? '{}', true);
                    @endphp

                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label class="form-label fw-medium">Nama Admin 1</label>
                            <input type="text" name="whatsapp_admin_1_name" class="form-control form-control-modern" 
                                   value="{{ $admin1['name'] ?? '' }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-medium">Nomor WhatsApp Admin 1</label>
                            <input type="text" name="whatsapp_admin_1_number" class="form-control form-control-modern" 
                                   value="{{ $admin1['number'] ?? '' }}" placeholder="628..." required>
                        </div>
                    </div>

                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label class="form-label fw-medium">Nama Admin 2</label>
                            <input type="text" name="whatsapp_admin_2_name" class="form-control form-control-modern" 
                                   value="{{ $admin2['name'] ?? '' }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-medium">Nomor WhatsApp Admin 2</label>
                            <input type="text" name="whatsapp_admin_2_number" class="form-control form-control-modern" 
                                   value="{{ $admin2['number'] ?? '' }}" placeholder="628..." required>
                        </div>
                    </div>

                    <div class="d-flex justify-content-end gap-2 mt-5">
                        <a href="{{ route('admin.chatbot.index') }}" class="btn btn-light">Batal</a>
                        <button type="submit" class="btn btn-primary px-4">
                            <i class="ri-save-line me-1"></i> Simpan Pengaturan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<style>
.form-control-modern { border-radius: 10px; border-color: #e5e7eb; padding: 0.75rem 1rem; }
.form-control-modern:focus { border-color: #667eea; box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1); }
.card-modern { border: none; border-radius: 20px; box-shadow: 0 5px 20px rgba(0,0,0,0.05); }
</style>
@endsection
