@extends('layouts.app')
@section('page-title', 'Profil Saya')
@section('content')
<div class="profile-content">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <h1 class="h3 fw-bold mb-0">Profil Saya</h1>
        <a href="{{ route('profile.show', $user) }}" class="btn btn-outline-secondary"><i class="bi bi-person-vcard me-2"></i>Lihat Profil</a>
    </div>
    <section class="border-bottom pb-4 mb-4" aria-labelledby="personal-heading">
        <h2 class="h5 fw-bold mb-3" id="personal-heading">Data Profil</h2>
        @if($errors->getBag('default')->any())
            <div class="alert alert-danger" role="alert"><ul class="mb-0">@foreach($errors->getBag('default')->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
        @endif
        <form action="{{ route('profile.update') }}" method="POST" enctype="multipart/form-data">
            @csrf
            @method('PATCH')
            <div class="d-flex align-items-start gap-3 mb-4">
                <x-avatar :user="$user" :size="80" />
                <div class="flex-grow-1" style="min-width: 0">
                    <label for="photo" class="form-label">Foto Profil</label>
                    <input type="file" class="form-control" id="photo" name="photo" accept="image/jpeg,image/png,image/webp" aria-describedby="photo-help">
                    <div class="form-text" id="photo-help">JPG, PNG, atau WebP. Maksimal 2 MB dan 4096 x 4096 piksel.</div>
                    @if($user->photo_path)
                        <div class="form-check mt-2"><input class="form-check-input" type="checkbox" name="remove_photo" value="1" id="remove-photo"><label class="form-check-label" for="remove-photo">Hapus foto saat ini</label></div>
                    @endif
                </div>
            </div>
            <dl class="row small border-top border-bottom py-3 mb-4">
                <dt class="col-sm-4">Nama Lengkap</dt><dd class="col-sm-8">{{ $user->name }}</dd>
                <dt class="col-sm-4">NIP</dt><dd class="col-sm-8">{{ $user->nip ?: '-' }} @if(str_starts_with($user->nip ?? '', '00000000'))<span class="badge text-bg-secondary">Dummy</span>@endif</dd>
                <dt class="col-sm-4">OPD</dt><dd class="col-sm-8">{{ $user->workUnit?->name ?? 'BKPSDM' }}</dd>
                <dt class="col-sm-4">Jabatan</dt><dd class="col-sm-8">{{ $user->role?->name ?? '-' }}</dd>
                <dt class="col-sm-4">Bidang</dt><dd class="col-sm-8 mb-0">{{ $user->department?->name ?? 'Semua Bidang' }}</dd>
            </dl>
            <div class="row g-3 mb-3">
                <div class="col-md-6"><label for="nickname" class="form-label">Nama Panggilan</label><input id="nickname" name="nickname" class="form-control" maxlength="60" autocomplete="nickname" value="{{ old('nickname', $user->nickname) }}"></div>
                <div class="col-md-6"><label for="phone" class="form-label">Nomor Telepon</label><input id="phone" name="phone" type="tel" class="form-control" maxlength="25" autocomplete="tel" value="{{ old('phone', $user->phone) }}"></div>

            </div>
            <button class="btn btn-primary" type="submit"><i class="bi bi-check-lg me-2"></i>Simpan Profil</button>
        </form>
    </section>
    <section aria-labelledby="account-heading">
        <h2 class="h5 fw-bold mb-3" id="account-heading">{{ $user->canChangeOwnPassword() ? 'Email dan Password' : 'Email Login' }}</h2>
        @if($errors->account->any())
            <div class="alert alert-danger" role="alert"><ul class="mb-0">@foreach($errors->account->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
        @endif
        <form action="{{ route('profile.account') }}" method="POST">
            @csrf
            @method('PATCH')
            <div class="row g-3 mb-3">
                <div class="col-md-6"><label for="email" class="form-label">Email Login</label><input id="email" name="email" type="email" class="form-control" autocomplete="email" maxlength="255" required value="{{ old('email', $user->email) }}"></div>
                <div class="col-md-6"><label for="current_password" class="form-label">Password Saat Ini</label><input id="current_password" name="current_password" type="password" class="form-control" autocomplete="current-password" required></div>
                @if($user->canChangeOwnPassword())
                <div class="col-md-6"><label for="password" class="form-label">Password Baru <span class="text-muted small">(opsional)</span></label><input id="password" name="password" type="password" class="form-control" autocomplete="new-password" minlength="8" maxlength="128" aria-describedby="password-help"><div id="password-help" class="form-text">Minimal 8 karakter.</div></div>
                <div class="col-md-6"><label for="password_confirmation" class="form-label">Konfirmasi Password Baru</label><input id="password_confirmation" name="password_confirmation" type="password" class="form-control" autocomplete="new-password" maxlength="128"></div>
                @else
                <div class="col-12"><p class="form-text mb-0" id="password-locked"><i class="bi bi-lock me-1" aria-hidden="true"></i>Kata sandi tidak dapat diganti dari halaman ini. Hubungi {{ $user->passwordContact() }} bila perlu mengganti kata sandi.</p></div>
                @endif
            </div>
            <button class="btn btn-primary" type="submit"><i class="bi bi-shield-check me-2"></i>{{ $user->canChangeOwnPassword() ? 'Simpan Akun' : 'Simpan Email' }}</button>
        </form>
    </section>
</div>
@endsection
