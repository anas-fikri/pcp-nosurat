@extends('partials.layouts.master')

@section('title', 'Detail Surat | NoSurat v4.0')
@section('sub-title', 'Detail Surat')
@section('pagetitle', 'Detail Surat')

@section('content')
<div class="letter-show">
    <div class="row">
        {{-- Main Content --}}
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0">{{ $letter->number }}</h5>
                    <span class="badge {{ $letter->status_badge_class }} fs-6">
                        {{ ucfirst(str_replace('_', ' ', $letter->status)) }}
                    </span>
                </div>
                <div class="card-body">
                    {{-- Letter Header --}}
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <table class="table table-sm table-borderless mb-0">
                                <tr>
                                    <td class="text-muted" width="120">Nomor</td>
                                    <td><strong>{{ $letter->number }}</strong></td>
                                </tr>
                                <tr>
                                    <td class="text-muted">Jenis Surat</td>
                                    <td>
                                        <span class="badge" style="background-color: {{ $letter->letterType->color ?? '#6c757d' }}">
                                            {{ $letter->letterType->name ?? '-' }}
                                        </span>
                                    </td>
                                </tr>
                                <tr>
                                    <td class="text-muted">Tanggal</td>
                                    <td>{{ $letter->letter_date?->format('d F Y') ?? '-' }}</td>
                                </tr>
                                <tr>
                                    <td class="text-muted">Prioritas</td>
                                    <td>
                                        <span class="badge {{ $letter->priority_badge_class }}">
                                            {{ ucfirst($letter->priority) }}
                                        </span>
                                    </td>
                                </tr>
                            </table>
                        </div>
                        <div class="col-md-6">
                            <table class="table table-sm table-borderless mb-0">
                                <tr>
                                    <td class="text-muted" width="120">Dari</td>
                                    <td>{{ $letter->fromUser->name ?? '-' }}</td>
                                </tr>
                                <tr>
                                    <td class="text-muted">Unit</td>
                                    <td>{{ $letter->department?->full_path ?? '-' }}</td>
                                </tr>
                                <tr>
                                    <td class="text-muted">Cabang</td>
                                    <td>{{ $letter->branch->name ?? '-' }}</td>
                                </tr>
                                @if(!empty($letter->metadata['position_name']))
                                <tr>
                                    <td class="text-muted">Jabatan</td>
                                    <td>{{ $letter->metadata['position_name'] }}</td>
                                </tr>
                                @endif
                                @if(!empty($letter->metadata['approver_name']))
                                <tr>
                                    <td class="text-muted">Menyetujui</td>
                                    <td>{{ $letter->metadata['approver_name'] }}</td>
                                </tr>
                                @endif
                                @if($letter->due_date)
                                <tr>
                                    <td class="text-muted">Batas Waktu</td>
                                    <td>{{ $letter->due_date->format('d F Y') }}</td>
                                </tr>
                                @endif
                            </table>
                        </div>
                    </div>

                    <hr>

                    {{-- Subject --}}
                    <div class="mb-4">
                        <h6 class="text-muted mb-2">Perihal:</h6>
                        <h5>{{ $letter->subject }}</h5>
                    </div>

                    {{-- Recipients --}}
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <h6 class="text-muted mb-2">Kepada:</h6>
                            @php
                                $recipients = $letter->to_recipients ?? [];
                                // Handle string (from double-encoded JSON or plain text)
                                if (is_string($recipients)) {
                                    $decoded = json_decode($recipients, true);
                                    $recipients = is_array($decoded) ? $decoded : [$recipients];
                                }
                                // Handle associative array like ['name' => 'PCP PNK']
                                if (is_array($recipients) && isset($recipients['name'])) {
                                    $recipients = [$recipients['name']];
                                }
                            @endphp
                            <ul class="list-unstyled mb-0">
                                @foreach($recipients as $recipient)
                                <li><i class="ri-user-line me-1"></i> {{ is_array($recipient) ? ($recipient['name'] ?? json_encode($recipient)) : $recipient }}</li>
                                @endforeach
                            </ul>
                        </div>
                        @if($letter->cc_recipients && is_array($letter->cc_recipients) && count($letter->cc_recipients) > 0)
                        <div class="col-md-6">
                            <h6 class="text-muted mb-2">Tembusan:</h6>
                            <ul class="list-unstyled mb-0">
                                @foreach($letter->cc_recipients as $cc)
                                <li><i class="ri-user-line me-1"></i> {{ $cc }}</li>
                                @endforeach
                            </ul>
                        </div>
                        @endif
                    </div>

                    <hr>

                    {{-- Content --}}
                    {{-- Approval Status --}}
                    @if($letter->status === 'pending_approval')
                        @php
                            $pendingWorkflow = \App\Models\LetterWorkflow::where('letter_id', $letter->id)
                                ->where('status', 'pending')
                                ->with('approverPosition')
                                ->first();
                        @endphp
                        @if($pendingWorkflow)
                        <div class="alert alert-warning d-flex align-items-center mb-4" role="alert">
                            <i class="ri-time-line fs-4 me-2"></i>
                            <div>
                                <strong>Menunggu Persetujuan:</strong> 
                                {{ $pendingWorkflow->approverPosition->name ?? 'Atasan' }}
                            </div>
                        </div>
                        @endif
                    @endif

                    <div class="mb-4">
                        <h6 class="text-muted mb-3">Isi Surat:</h6>
                        <div class="bg-light p-4 rounded">
                            {!! nl2br(e($letter->content)) !!}
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Sidebar --}}
        <div class="col-lg-4">
            {{-- Actions --}}
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="card-title mb-0">Aksi</h5>
                </div>
                <div class="card-body">
                    <div class="d-grid gap-2">
                        @inject('approvalService', 'App\Services\LetterApprovalService')
                        @if($approvalService->canApprove(auth()->user(), $letter))
                            <form action="{{ route('user.letters.approve', $letter) }}" method="POST" class="swal-confirm-form" data-title="Konfirmasi Persetujuan" data-text="Apakah Anda yakin ingin menyetujui surat ini?" data-confirm="Ya, Setujui!">
                                @csrf
                                <button type="submit" class="btn btn-success w-100">
                                    <i class="ri-check-double-line me-1"></i> Setujui Surat
                                </button>
                            </form>
                        @endif
                        @if($letter->isDraft())
                        <a href="{{ route('user.letters.edit', $letter) }}" class="btn btn-warning">
                            <i class="ri-pencil-line me-1"></i> Edit Surat
                        </a>
                        <form action="{{ route('user.letters.destroy', $letter) }}" method="POST" class="swal-confirm-form" data-title="Konfirmasi Hapus" data-text="Yakin ingin menghapus surat ini?" data-confirm="Ya, Hapus!" data-icon="warning">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-outline-danger w-100">
                                <i class="ri-delete-bin-line me-1"></i> Hapus Surat
                            </button>
                        </form>
                        @endif
                        
                        <a href="{{ route('user.letters.index') }}" class="btn btn-outline-secondary">
                            <i class="ri-arrow-left-line me-1"></i> Kembali ke Daftar
                        </a>
                    </div>
                </div>
            </div>

            {{-- Timeline --}}
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Timeline</h5>
                </div>
                <div class="card-body">
                    <ul class="list-group list-group-flush">
                        <li class="list-group-item px-0">
                            <div class="d-flex">
                                <div class="avatar avatar-xs bg-primary-subtle text-primary rounded-circle me-3">
                                    <i class="ri-add-line"></i>
                                </div>
                                <div>
                                    <h6 class="mb-1">Dibuat</h6>
                                    <small class="text-muted">{{ $letter->created_at->format('d M Y H:i') }}</small>
                                </div>
                            </div>
                        </li>
                        @if($letter->approved_at)
                        <li class="list-group-item px-0">
                            <div class="d-flex">
                                <div class="avatar avatar-xs bg-success-subtle text-success rounded-circle me-3">
                                    <i class="ri-check-double-line"></i>
                                </div>
                                <div>
                                    <h6 class="mb-1">Disetujui</h6>
                                    <small class="text-muted">
                                        Oleh: {{ $letter->approvedBy->name ?? $letter->metadata['legacy_approver'] ?? 'System' }}<br>
                                        {{ $letter->approved_at->format('d M Y H:i') }}
                                    </small>
                                </div>
                            </div>
                        </li>
                        @endif
                        @if($letter->signed_at)
                        <li class="list-group-item px-0">
                            <div class="d-flex">
                                <div class="avatar avatar-xs bg-success-subtle text-success rounded-circle me-3">
                                    <i class="ri-check-line"></i>
                                </div>
                                <div>
                                    <h6 class="mb-1">Ditandatangani</h6>
                                    <small class="text-muted">{{ $letter->signed_at->format('d M Y H:i') }}</small>
                                </div>
                            </div>
                        </li>
                        @endif
                        @if($letter->sent_at)
                        <li class="list-group-item px-0">
                            <div class="d-flex">
                                <div class="avatar avatar-xs bg-info-subtle text-info rounded-circle me-3">
                                    <i class="ri-send-plane-line"></i>
                                </div>
                                <div>
                                    <h6 class="mb-1">Dikirim</h6>
                                    <small class="text-muted">{{ $letter->sent_at->format('d M Y H:i') }}</small>
                                </div>
                            </div>
                        </li>
                        @endif
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.swal-confirm-form').forEach(form => {
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            const formEl = this;
            const title = formEl.dataset.title || 'Konfirmasi';
            const text = formEl.dataset.text || 'Apakah Anda yakin?';
            const confirmText = formEl.dataset.confirm || 'Ya';
            const icon = formEl.dataset.icon || 'question';
            
            Swal.fire({
                title: title,
                text: text,
                icon: icon,
                showCancelButton: true,
                confirmButtonColor: '#667eea',
                cancelButtonColor: '#6c757d',
                confirmButtonText: confirmText,
                cancelButtonText: 'Batal',
                reverseButtons: true
            }).then((result) => {
                if (result.isConfirmed) {
                    formEl.submit();
                }
            });
        });
    });
});
</script>
@endsection
