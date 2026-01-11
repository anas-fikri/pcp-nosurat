@extends('partials.layouts.master-auth')

@php
    $appName = getAppSettings('app_name', 'NoSurat');
@endphp

@section('title', 'Login - ' . $appName)

@section('css')
    @include('partials.head-css', ['auth' => 'layout-auth'])
    <style>
        .login-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            position: relative;
            overflow: hidden;
        }
        
        .login-container::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: 
                radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 50%),
                radial-gradient(circle at 80% 20%, rgba(255,255,255,0.15) 0%, transparent 50%);
            animation: float 20s infinite ease-in-out;
        }
        
        @keyframes float {
            0%, 100% { transform: translate(0, 0) rotate(0deg); }
            25% { transform: translate(2%, 2%) rotate(1deg); }
            50% { transform: translate(0, 4%) rotate(0deg); }
            75% { transform: translate(-2%, 2%) rotate(-1deg); }
        }
        
        .login-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 24px;
            box-shadow: 
                0 25px 50px -12px rgba(0, 0, 0, 0.25),
                0 0 0 1px rgba(255, 255, 255, 0.2);
            max-width: 1000px;
            width: 100%;
            margin: 20px;
            overflow: hidden;
            position: relative;
            z-index: 1;
        }
        
        .login-left {
            background: linear-gradient(135deg, #1a1a2e 0%, #16213e 50%, #0f3460 100%);
            padding: 60px 40px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            position: relative;
            overflow: hidden;
        }
        
        .login-left::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%239C92AC' fill-opacity='0.05'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
        }
        
        .login-logo {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 30px;
            box-shadow: 0 10px 30px rgba(102, 126, 234, 0.4);
            overflow: hidden;
        }
        
        .login-logo i {
            font-size: 40px;
            color: white;
        }
        
        .login-logo img {
            max-width: 60px;
            max-height: 60px;
            object-fit: contain;
        }
        
        .login-left h2 {
            color: white;
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 15px;
        }
        
        .login-left p {
            color: rgba(255, 255, 255, 0.7);
            font-size: 1.1rem;
            line-height: 1.8;
        }
        
        .feature-list {
            margin-top: 40px;
        }
        
        .feature-item {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 20px;
            color: rgba(255, 255, 255, 0.9);
        }
        
        .feature-item i {
            width: 40px;
            height: 40px;
            background: rgba(102, 126, 234, 0.3);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
            color: #a5b4fc;
        }
        
        .login-right {
            padding: 60px 50px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }
        
        .login-right h3 {
            font-size: 1.8rem;
            font-weight: 700;
            color: #1a1a2e;
            margin-bottom: 10px;
        }
        
        .login-right .subtitle {
            color: #64748b;
            margin-bottom: 35px;
        }
        
        .form-floating-custom {
            position: relative;
            margin-bottom: 24px;
        }
        
        .form-floating-custom label {
            position: absolute;
            top: 50%;
            left: 16px;
            transform: translateY(-50%);
            color: #94a3b8;
            font-size: 14px;
            transition: all 0.3s ease;
            pointer-events: none;
            background: white;
            padding: 0 8px;
        }
        
        .form-floating-custom input {
            width: 100%;
            padding: 18px 16px;
            border: 2px solid #e2e8f0;
            border-radius: 14px;
            font-size: 15px;
            transition: all 0.3s ease;
            background: #f8fafc;
        }
        
        .form-floating-custom input:focus {
            outline: none;
            border-color: #667eea;
            background: white;
            box-shadow: 0 0 0 4px rgba(102, 126, 234, 0.1);
        }
        
        .form-floating-custom input:focus + label,
        .form-floating-custom input:not(:placeholder-shown) + label {
            top: 0;
            font-size: 12px;
            color: #667eea;
        }
        
        .password-toggle {
            position: absolute;
            right: 16px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            color: #94a3b8;
            transition: color 0.3s;
        }
        
        .password-toggle:hover {
            color: #667eea;
        }
        
        .btn-login {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            padding: 16px 32px;
            font-size: 16px;
            font-weight: 600;
            color: white;
            border-radius: 14px;
            cursor: pointer;
            transition: all 0.3s ease;
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }
        
        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 30px rgba(102, 126, 234, 0.4);
        }
        
        .btn-login:active {
            transform: translateY(0);
        }
        
        .demo-credentials {
            margin-top: 30px;
            padding: 20px;
            background: linear-gradient(135deg, #f0f9ff 0%, #e0f2fe 100%);
            border-radius: 14px;
            border: 1px solid #bae6fd;
        }
        
        .demo-credentials h6 {
            color: #0369a1;
            font-weight: 600;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .credential-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px dashed #bae6fd;
        }
        
        .credential-item:last-child {
            border-bottom: none;
        }
        
        .credential-role {
            font-weight: 600;
            font-size: 13px;
        }
        
        .credential-info {
            font-size: 12px;
            color: #64748b;
        }
        
        .badge-role {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
        }
        
        .badge-super { background: linear-gradient(135deg, #ef4444, #dc2626); color: white; }
        .badge-admin { background: linear-gradient(135deg, #f59e0b, #d97706); color: white; }
        .badge-user { background: linear-gradient(135deg, #06b6d4, #0891b2); color: white; }
        
        .alert-custom {
            background: linear-gradient(135deg, #fef2f2, #fee2e2);
            border: 1px solid #fecaca;
            color: #dc2626;
            padding: 14px 18px;
            border-radius: 12px;
            margin-bottom: 24px;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .remember-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 24px;
        }
        
        .custom-checkbox {
            display: flex;
            align-items: center;
            gap: 10px;
            cursor: pointer;
        }
        
        .custom-checkbox input {
            width: 18px;
            height: 18px;
            accent-color: #667eea;
        }
        
        @media (max-width: 768px) {
            .login-left {
                display: none;
            }
            .login-right {
                padding: 40px 30px;
            }
        }
    </style>
@endsection

@section('content')
@php
    $logoUrl = getLogoUrl('logo');
    $faviconUrl = getLogoUrl('favicon');
    $appName = getAppSettings('app_name', 'NoSurat');
@endphp
<div class="login-container">
    <div class="login-card">
        <div class="row g-0">
            {{-- Left Side - Branding --}}
            <div class="col-lg-5 login-left">
                <div class="position-relative z-1">
                    <div class="login-logo">
                        @if($faviconUrl)
                            <img src="{{ $faviconUrl }}" alt="{{ $appName }}">
                        @else
                            <i class="ri-mail-send-line"></i>
                        @endif
                    </div>
                    <h2>{{ $appName }} v4.0</h2>
                    <p>Sistem Penomoran dan Manajemen Surat Digital untuk organisasi modern.</p>
                    
                    <div class="feature-list">
                        <div class="feature-item">
                            <i class="ri-hashtag"></i>
                            <span>Penomoran Surat Otomatis</span>
                        </div>
                        <div class="feature-item">
                            <i class="ri-building-line"></i>
                            <span>Multi-Organization Support</span>
                        </div>
                        <div class="feature-item">
                            <i class="ri-shield-check-line"></i>
                            <span>Role-Based Access Control</span>
                        </div>
                        <div class="feature-item">
                            <i class="ri-file-text-line"></i>
                            <span>Tracking & Approval Workflow</span>
                        </div>
                    </div>
                </div>
            </div>
            
            {{-- Right Side - Login Form --}}
            <div class="col-lg-7 login-right">
                <div class="text-center mb-4">
                    @if($logoUrl)
                        <img src="{{ $logoUrl }}" alt="{{ $appName }}" style="max-height: 50px;" class="mb-3">
                    @endif
                </div>
                <h3>Selamat Datang! 👋</h3>
                <p class="subtitle">Silahkan masuk untuk mengakses sistem</p>
                
                @if($errors->any())
                <div class="alert-custom">
                    <i class="ri-error-warning-line fs-5"></i>
                    <span>{{ $errors->first() }}</span>
                </div>
                @endif
                
                <form method="POST" action="{{ route('login') }}">
                    @csrf
                    
                    <div class="form-floating-custom">
                        <input type="text" name="username" id="username" placeholder=" " value="{{ old('username') }}" required autofocus>
                        <label for="username"><i class="ri-user-line me-2"></i>Username</label>
                    </div>
                    
                    <div class="form-floating-custom">
                        <input type="password" name="password" id="password" placeholder=" " required>
                        <label for="password"><i class="ri-lock-line me-2"></i>Password</label>
                        <span class="password-toggle" onclick="togglePassword()">
                            <i class="ri-eye-off-line" id="toggleIcon"></i>
                        </span>
                    </div>
                    
                    <div class="remember-row">
                        <label class="custom-checkbox">
                            <input type="checkbox" name="remember" {{ old('remember') ? 'checked' : '' }}>
                            <span>Ingat Saya</span>
                        </label>
                    </div>
                    
                    <button type="submit" class="btn-login">
                        <i class="ri-login-box-line"></i>
                        Masuk ke Dashboard
                    </button>
                </form>
                
                <div class="demo-credentials">
                    <h6><i class="ri-information-line"></i> Demo Credentials</h6>
                    <div class="credential-item">
                        <div>
                            <span class="badge-role badge-super">Super Admin</span>
                        </div>
                        <div class="credential-info">superadmin / password</div>
                    </div>
                    <div class="credential-item">
                        <div>
                            <span class="badge-role badge-admin">Admin</span>
                        </div>
                        <div class="credential-info">admin.ytp / password</div>
                    </div>
                    <div class="credential-item">
                        <div>
                            <span class="badge-role badge-user">User</span>
                        </div>
                        <div class="credential-info">user.ytp / password</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('js')
<script>
function togglePassword() {
    const input = document.getElementById('password');
    const icon = document.getElementById('toggleIcon');
    
    if (input.type === 'password') {
        input.type = 'text';
        icon.classList.remove('ri-eye-off-line');
        icon.classList.add('ri-eye-line');
    } else {
        input.type = 'password';
        icon.classList.remove('ri-eye-line');
        icon.classList.add('ri-eye-off-line');
    }
}
</script>
@endsection
