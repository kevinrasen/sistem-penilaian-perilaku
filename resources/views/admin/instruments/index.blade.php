@extends('layouts.app')
@section('page-title', 'Instrumen Penilaian')
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div><h1 class="h3 fw-bold mb-2">Instrumen Penilaian</h1><p class="text-muted mb-0">Instrumen dapat diedit sampai dipakai periode penilaian.</p></div>
    <a class="btn btn-primary" href="{{ route('admin.instruments.create') }}"><i class="bi bi-plus-lg me-2"></i>Tambah Instrumen</a>
</div>
<x-form-errors />
<div class="instrument-workspace">
    <nav class="instrument-directory" aria-label="Template Instrumen">
        <div class="instrument-heading"><h2 class="h5 mb-1">Template Instrumen</h2><small class="text-muted">{{ $instruments->count() }} template</small></div>
        @forelse($instruments as $instrument)
        <a href="{{ route('admin.instruments.index', ['instrument' => $instrument->id]) }}" @class(['unit-option', 'is-selected' => $selectedInstrument?->is($instrument)]) @if($selectedInstrument?->is($instrument)) aria-current="true" @endif>
            <span class="unit-avatar instrument-avatar"><i class="bi bi-file-earmark-text" aria-hidden="true"></i></span>
            <span class="unit-option-copy"><strong>{{ $instrument->name }}</strong><small>{{ $instrument->workUnit?->code ?? 'Global' }}</small></span>
            <span class="badge {{ $instrument->is_active ? 'text-bg-success' : 'employee-inactive' }}">{{ $instrument->is_active ? 'Aktif' : 'Nonaktif' }}</span>
        </a>
        @empty<p class="text-muted p-4">Belum ada instrumen.</p>@endforelse
    </nav>
    <section class="instrument-detail" aria-label="Detail instrumen">
        @if($selectedInstrument)
        <div class="instrument-heading d-flex flex-wrap justify-content-between align-items-start gap-3">
            <div class="instrument-title"><small class="text-muted">{{ $selectedInstrument->code }}</small><h2 class="h5 fw-bold mt-2 mb-1">{{ $selectedVersion?->title ?? $selectedInstrument->name }}</h2><p class="small text-muted mb-0">{{ $selectedInstrument->description }}</p></div>
        </div>
        @if($selectedVersion)
        @php $version = $selectedVersion; @endphp
        <dl class="instrument-facts">
            <div><dt>Status</dt><dd><span class="badge {{ $version->status === 'published' ? 'text-bg-success' : 'text-bg-secondary' }}">{{ match(true) { $version->status === 'draft' => 'Draft', $version->isEditable() => 'Terbit', $version->status === 'published' => 'Terbit / Dikunci', default => 'Nonaktif / Dikunci' } }}</span></dd></div>
            <div><dt>Skala</dt><dd>{{ $version->scale_min }}&ndash;{{ $version->scale_max }}</dd></div>
            <div><dt>Konversi</dt><dd>{{ $version->conversion_multiplier === null ? 'Belum ditetapkan' : 'x '.$version->conversion_multiplier }}</dd></div>
        </dl>
        <div class="instrument-question-heading d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div><h3 class="h6 fw-bold mb-1">Pertanyaan ({{ $version->questions->count() }})</h3><small class="text-muted">{{ match (true) { $version->status === 'draft' => 'Draft belum diterbitkan.', $version->isEditable() => 'Terbit dan belum dipakai periode, masih dapat diedit.', $version->status === 'published' => 'Sudah dipakai '.$version->periods_count.' periode, dikunci untuk menjaga laporan.', default => 'Instrumen terkunci untuk menjaga laporan lama.' } }}</small></div>
            @if(! $canManage)
            <span class="badge text-bg-light">Instrumen umum &middot; hanya dapat dilihat</span>
            @elseif($version->isEditable())
            <a class="btn btn-primary" href="{{ route('admin.instruments.edit', $version) }}"><i class="bi bi-pencil-square me-2"></i>Edit Instrumen</a>
            @else
            <span class="badge text-bg-light"><i class="bi bi-lock me-1" aria-hidden="true"></i>Dikunci &middot; untuk perubahan, pakai Tambah Instrumen</span>
            @endif
        </div>
        @if($version->instructions)<p class="instrument-instructions small text-muted">{{ $version->instructions }}</p>@endif
        <ol class="instrument-questions" aria-label="Pertanyaan instrumen" tabindex="0">
            @forelse($version->questions as $question)<li><span class="question-number">{{ $loop->iteration }}</span><div><h4 class="h6 mb-1">{{ $question->name }}</h4><p class="small text-muted mb-0">{{ $question->description }}</p></div></li>@empty<li class="text-muted">Belum ada pertanyaan.</li>@endforelse
        </ol>
        @if($canManage)
        <div class="instrument-actions">
            @if($version->status === 'draft')<form method="POST" action="{{ route('admin.instruments.publish', $version) }}">@csrf<button class="btn btn-outline-success"><i class="bi bi-check-lg me-2"></i>Terbitkan</button></form>@endif
            @if($version->status === 'published')<form method="POST" action="{{ route('admin.instruments.retire', $version) }}">@csrf<button class="btn btn-outline-secondary">Nonaktifkan untuk Periode Baru</button></form>@endif
            <small class="text-muted">Periode lama tetap menggunakan instrumen yang sudah dipilih.</small>
        </div>
        @endif
        @else<p class="text-muted p-4">Belum ada pertanyaan instrumen.</p>@endif
        <div class="instrument-actions border-top">@if($canManage)<form method="POST" action="{{ route('admin.instruments.status', $selectedInstrument) }}">@csrf @method('PATCH')<input type="hidden" name="is_active" value="{{ $selectedInstrument->is_active ? 0 : 1 }}"><button class="btn btn-outline-secondary">{{ $selectedInstrument->is_active ? 'Nonaktifkan Template' : 'Aktifkan Template' }}</button></form>@endif<small class="text-muted">{{ $selectedInstrument->workUnit?->name ?? 'Berlaku untuk semua OPD' }}</small></div>
        @else<p class="text-muted p-4">Tambahkan instrumen untuk mulai mengelola pertanyaan.</p>@endif
    </section>
</div>
@endsection
