@props(['src' => null, 'label' => 'Foto', 'name' => ''])
<section class="mb-4" data-photo-editor aria-label="{{ $label }}">
    <div class="d-flex flex-wrap align-items-center gap-3 mb-3">
        <img @if($src) src="{{ $src }}" @endif alt="{{ $label }} {{ $name }}" width="80" height="80" class="profile-avatar" data-photo-preview @if(!$src) hidden @endif>
        <span class="profile-avatar avatar-initial" style="width:80px;height:80px" data-photo-placeholder @if($src) hidden @endif aria-hidden="true"><i class="bi bi-camera"></i></span>
        <div class="flex-grow-1" style="min-width:0"><label for="identity-photo" class="form-label">{{ $label }}</label><input type="file" class="form-control" id="identity-photo" name="photo" accept="image/jpeg,image/png,image/webp" aria-describedby="identity-photo-hint identity-photo-status" data-photo-input><div class="form-text" id="identity-photo-hint">JPG, PNG, atau WebP. Maksimal 2 MB dan 4096 x 4096 piksel.</div></div>
    </div>
    @if($src)<div class="form-check"><input type="checkbox" class="form-check-input" id="remove-photo" name="remove_photo" value="1" data-photo-remove @checked(old('remove_photo'))><label class="form-check-label" for="remove-photo">Hapus foto saat disimpan</label></div>@endif
    <p class="small text-muted mb-0" id="identity-photo-status" role="status" data-photo-status></p>
</section>
@once
@push('scripts')
<script src="{{ asset('js/identity-photo.js') }}?v={{ filemtime(public_path('js/identity-photo.js')) }}" defer></script>
@endpush
@endonce
