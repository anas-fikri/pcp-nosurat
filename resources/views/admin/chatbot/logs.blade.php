@extends('partials.layouts.master')

@section('title', 'Riwayat Percakapan | NoSurat v4.0')
@section('sub-title', 'Chatbot')
@section('pagetitle', 'Riwayat Percakapan')

@section('content')
<div class="card card-modern">
    <div class="card-header border-bottom-0 pt-4 pb-0 px-4 d-flex justify-content-between align-items-center">
        <div>
            <h5 class="card-title fw-bold mb-1">Riwayat Chat User</h5>
            <p class="text-muted mb-0">Pantau interaksi user dengan chatbot</p>
        </div>
        <div>
            <a href="{{ route('admin.chatbot.index') }}" class="btn btn-light me-2">
                <i class="ri-arrow-left-line me-1"></i> Kembali
            </a>
            <button class="btn btn-primary" onclick="window.location.reload()">
                <i class="ri-refresh-line me-1"></i> Refresh
            </button>
        </div>
    </div>
    <div class="card-body p-0 mt-3">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="bg-light">
                    <tr>
                        <th class="ps-4 text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Waktu</th>
                        <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">User</th>
                        <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Pesan User</th>
                        <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Respon Bot</th>
                        <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 text-center">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($logs as $log)
                    <tr>
                        <td class="ps-4">
                            <span class="text-dark fw-medium text-sm">{{ $log->created_at->format('d M Y') }}</span><br>
                            <span class="text-muted text-xs">{{ $log->created_at->format('H:i:s') }}</span>
                        </td>
                        <td>
                            @if($log->user)
                                <div class="d-flex flex-column">
                                    <span class="fw-bold text-sm">{{ $log->user->name }}</span>
                                    <span class="text-muted text-xs">{{ $log->user->email }}</span>
                                </div>
                            @else
                                <span class="badge bg-secondary-subtle text-secondary">Guest / System</span>
                            @endif
                        </td>
                        <td style="max-width: 300px;">
                            <div class="p-2 bg-light rounded text-sm text-wrap">
                                {{ $log->message }}
                            </div>
                        </td>
                        <td style="max-width: 300px;">
                            <div class="text-sm text-wrap text-muted">
                                {{ Str::limit($log->response, 100) }}
                            </div>
                            @if($log->confidence_score > 0)
                                <div class="mt-1">
                                    <span class="badge bg-info-subtle text-info text-xxs">Score: {{ $log->confidence_score }}%</span>
                                </div>
                            @endif
                        </td>
                        <td class="text-center">
                            @if($log->is_match)
                                <span class="badge bg-success-subtle text-success">
                                    <i class="ri-check-line me-1"></i> Terjawab
                                </span>
                            @else
                                <span class="badge bg-warning-subtle text-warning">
                                    <i class="ri-question-line me-1"></i> Fallback
                                </span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="text-center py-5">
                            <div class="d-flex flex-column align-items-center">
                                <i class="ri-chat-history-line fs-1 text-muted opacity-25 mb-3"></i>
                                <span class="text-muted">Belum ada riwayat percakapan.</span>
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4">
            {{ $logs->links() }}
        </div>
    </div>
</div>
@endsection
