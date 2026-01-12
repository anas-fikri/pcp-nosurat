@extends('partials.layouts.master-auth')

@section('title', 'Sesi Aktif Terdeteksi')

@section('css')
    @include('partials.head-css', ['auth' => 'layout-auth'])
    <style>
        .login-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #1a1a2e 0%, #16213e 100%);
        }
        
        .card-conflict {
            max-width: 500px;
            width: 100%;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 40px;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
            text-align: center;
        }

        .icon-warning {
            font-size: 60px;
            color: #ef4444;
            margin-bottom: 20px;
        }

        .session-info {
            background: #f1f5f9;
            border-radius: 12px;
            padding: 20px;
            margin: 20px 0;
            text-align: left;
        }

        .session-item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
            font-size: 14px;
        }

        .session-item:last-child {
            margin-bottom: 0;
        }

        .session-label {
            color: #64748b;
            font-weight: 500;
        }

        .session-value {
            color: #0f172a;
            font-weight: 600;
            text-align: right;
        }
        
        .btn-force {
            background: #ef4444;
            color: white;
            border: none;
            padding: 12px 24px;
            border-radius: 10px;
            font-weight: 600;
            width: 100%;
            transition: all 0.2s;
        }

        .btn-force:hover {
            background: #dc2626;
            transform: translateY(-2px);
        }

        .btn-cancel {
            background: transparent;
            color: #64748b;
            border: none;
            margin-top: 15px;
            font-size: 14px;
        }
        
        .btn-cancel:hover {
            color: #0f172a;
            text-decoration: underline;
        }
    </style>
@endsection

@section('content')
<div class="login-container">
    <div class="card-conflict">
        <i class="ri-error-warning-fill icon-warning"></i>
        <h3>Sesi Aktif Terdeteksi!</h3>
        <p class="text-muted">Akun <strong>{{ $user->username }}</strong> sedang aktif di perangkat lain.</p>

        <div class="session-info">
            <div class="session-item">
                <span class="session-label">IP Address</span>
                <span class="session-value">{{ $ip_address }}</span>
            </div>
            <div class="session-item">
                <span class="session-label">Browser</span>
                <span class="session-value text-break">{{ $browser }}</span>
            </div>
            <div class="session-item">
                <span class="session-label">Terakhir Aktif</span>
                <span class="session-value">{{ $last_activity }}</span>
            </div>
        </div>

        <p class="small text-muted mb-4">
            Jika Anda melanjutkan, sesi di perangkat tersebut akan dikeluarkan (Logout) secara otomatis.
        </p>

        <form method="POST" action="{{ route('login') }}">
            @csrf
            <input type="hidden" name="username" value="{{ $username }}">
            <input type="hidden" name="password" value="{{ $password }}">
            <input type="hidden" name="force_login" value="1">
            
            <button type="submit" class="btn-force">
                <i class="ri-logout-box-r-line me-2"></i> Paksa Login di Sini
            </button>
        </form>
        
        <a href="{{ route('login') }}" class="btn-cancel">Batalkan</a>
    </div>
</div>
@endsection
