@props(['unit' => null])
@php $unit = $unit ?? auth()->user()?->workUnit; @endphp
<div class="d-flex align-items-center gap-3 border-bottom pb-3 mb-4 organization-brand">
    @if($unit?->logo_path)
        <img src="{{ route('organization.logo', $unit) }}" alt="Logo {{ $unit->name }}" class="organization-logo" width="72" height="72">
    @else
        <span class="organization-placeholder" role="img" aria-label="Instansi"><i class="bi bi-building" aria-hidden="true"></i></span>
    @endif
    <div class="flex-grow-1" style="min-width: 0">
        <div class="fw-bold">{{ $unit?->name ?? 'BKPSDM' }}</div>
        <div class="text-muted small">Kota Bekasi</div>
    </div>
</div>
