@props(['user', 'size' => 48])
@if($user->photo_path)
    <img src="{{ route('profile.photo', $user) }}" alt="Foto {{ $user->name }}" width="{{ $size }}" height="{{ $size }}" {{ $attributes->class(['profile-avatar']) }}>
@else
    <span role="img" aria-label="Profil {{ $user->name }}" style="width: {{ $size }}px; height: {{ $size }}px" {{ $attributes->class(['profile-avatar avatar-initial']) }}>{{ mb_substr($user->name, 0, 1) }}</span>
@endif
