@extends('layouts.app')
@section('page-title', 'Form Penilaian Perilaku')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8">
        <h1 class="h3 fw-bold mb-4">Form Penilaian Perilaku</h1>
        <a href="{{ route('assessment.index') }}" class="btn btn-outline-secondary btn-sm mb-4 rounded-pill">
            <i class="bi bi-arrow-left me-1"></i> Kembali ke Daftar Pegawai
        </a>

        <div class="card shadow-sm border-0 mb-4 overflow-hidden">
            <div class="bg-primary text-white p-4">
                <div class="d-flex align-items-center">
                    <x-avatar :user="$target" :size="60" class="me-3" />
                    <div style="min-width: 0; overflow-wrap: anywhere">
                        <h2 class="h5 mb-1 fw-bold">{{ $target->name }}</h2>
                        <p class="mb-0">
                            <i class="bi bi-briefcase-fill me-1"></i> {{ optional($target->role)->name }} 
                            | <i class="bi bi-building me-1"></i> {{ optional($target->department)->name ?? 'Semua Bidang' }}
                        </p>
                        <a href="{{ route('profile.show', $target) }}" class="d-inline-block text-white small mt-2"><i class="bi bi-person-vcard me-1"></i>Lihat Profil Pegawai</a>
                    </div>
                </div>
            </div>
            
            <div class="card-body p-4 bg-light text-center">
                <p class="mb-0 small text-muted">Beri penilaian pada rentang <strong>{{ $version->scale_min }} hingga {{ $version->scale_max }}</strong> untuk setiap kriteria perilaku di bawah.</p>
            </div>
        </div>

        @if($errors->any())
            <div class="alert alert-danger" role="alert">
                <ul class="mb-0">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form id="assessment-form" action="{{ route('assessment.store', $target->id) }}" method="POST">
            @csrf
            <input type="hidden" name="period_id" value="{{ $period->id }}">
            <input type="hidden" name="version_id" value="{{ $version->id }}">
            <p class="small text-muted">{{ $version->title }} · Versi {{ $version->number }}</p>
            @if($version->instructions)<p class="text-muted" style="white-space:pre-line">{{ $version->instructions }}</p>@endif
            <p class="small text-muted">{{ $period->name }} &middot; Batas akhir {{ $period->ends_on->translatedFormat('d M Y') }} WIB</p>

            @foreach($aspects as $aspect)
                <fieldset class="assessment-question mb-3" aria-describedby="aspect-description-{{ $aspect->id }}{{ $errors->has('aspects.'.$aspect->id) ? ' aspect-error-'.$aspect->id : '' }}">
                        <legend class="h5 fw-bold mb-2">{{ $loop->iteration }}. {{ $aspect->name }}</legend>
                        <p id="aspect-description-{{ $aspect->id }}" class="text-muted small mb-3">{{ $aspect->description }}</p>
                        @error('aspects.'.$aspect->id)<p id="aspect-error-{{ $aspect->id }}" class="text-danger small fw-semibold">{{ $message }}</p>@enderror
                        
                        @if($version->scale_max - $version->scale_min > 20)
                        <label class="form-label" for="score-{{ $aspect->id }}">Nilai</label>
                        <input class="form-control" id="score-{{ $aspect->id }}" type="number" name="aspects[{{ $aspect->id }}]" min="{{ $version->scale_min }}" max="{{ $version->scale_max }}" step="1" value="{{ old("aspects.$aspect->id") }}" required>
                        @else
                        <div class="rating-options">
                                @for($i = $version->scale_min; $i <= $version->scale_max; $i++)
                                    <div class="custom-radio" style="--score-color: {{ $i < $version->low_boundary ? '#b92e3c' : ($i < $version->high_boundary ? '#996a00' : '#146c43') }}">
                                        <input class="form-check-input visually-hidden" type="radio" name="aspects[{{ $aspect->id }}]" id="aspect_{{ $aspect->id }}_{{ $i }}" value="{{ $i }}" @if($version->score_labels[$i] ?? null) aria-describedby="meaning-{{ $aspect->id }}-{{ $i }}" @endif @checked(in_array(old("aspects.$aspect->id"), [$i, (string) $i], true)) required>
                                        <label class="form-check-label btn btn-outline-primary rounded-circle d-flex align-items-center justify-content-center" for="aspect_{{ $aspect->id }}_{{ $i }}" title="{{ $version->score_labels[$i] ?? $i }}">
                                            {{ $i }}
                                        </label>
                                        @if($version->score_labels[$i] ?? null)<span id="meaning-{{ $aspect->id }}-{{ $i }}" class="score-meaning small">{{ $version->score_labels[$i] }}</span>@endif
                                    </div>
                                @endfor
                        </div>
                        @endif
                </fieldset>
            @endforeach

            <fieldset class="assessment-question mb-4" aria-describedby="recommendation-context{{ $errors->has('recommendation') ? ' recommendation-error' : '' }}">
                    <legend class="h5 fw-bold text-dark mb-3">Rekomendasi Kenaikan Jabatan</legend>
                    <p id="recommendation-context" class="small text-muted">Pendapat penilai, bukan keputusan kenaikan jabatan.</p>
                    @error('recommendation')<p id="recommendation-error" class="text-danger small fw-semibold">{{ $message }}</p>@enderror
                    <p class="text-muted small mb-4">Mengingat penilaian yang telah Anda buat di atas, apakah Anda merekomendasikan pegawai terkait untuk dinaikkan jabatannya?</p>
                    
                    <div class="recommendation-options">
                        <div>
                            <input type="radio" class="btn-check" name="recommendation" id="rekomendasi_tidak" value="0" autocomplete="off" {{ old('recommendation') == '0' ? 'checked' : '' }} required>
                            <label class="btn btn-outline-danger w-100 py-3 shadow-sm rounded-3" for="rekomendasi_tidak">
                                <i class="bi bi-hand-thumbs-down-fill fs-2 d-block mb-1"></i>
                                <span class="fw-bold">Belum Layak</span>
                            </label>
                        </div>
                        <div>
                            <input type="radio" class="btn-check" name="recommendation" id="rekomendasi_ya" value="1" autocomplete="off" {{ old('recommendation') == '1' ? 'checked' : '' }} required>
                            <label class="btn btn-outline-success w-100 py-3 shadow-sm rounded-3" for="rekomendasi_ya">
                                <i class="bi bi-hand-thumbs-up-fill fs-2 d-block mb-1"></i>
                                <span class="fw-bold">Ya, Sangat Layak</span>
                            </label>
                        </div>
                    </div>
            </fieldset>

            <div class="d-grid mb-5">
                <button type="submit" class="btn btn-primary btn-lg shadow rounded-3 py-3 fw-bold">
                    <i class="bi bi-send-check-fill me-2"></i>Kirim Penilaian
                </button>
            </div>
        </form>
        <p id="assessment-submit-status" class="small text-muted" style="min-height:1.5em" role="status" aria-live="polite" aria-atomic="true"></p>
    </div>
</div>

<style>
    .assessment-question { min-width: 0; padding: 24px; background: #fff; border: 1px solid var(--sikap-line); border-radius: var(--sikap-radius-lg); box-shadow: var(--sikap-shadow-card); overflow: clip; }
    /* legend mengambang agar judul masuk ke dalam kartu, bukan duduk di garis tepi fieldset */
    .assessment-question legend { float: left; width: 100%; padding: 0; margin: 0 0 8px; font-size: 17px; line-height: 1.4; }
    .assessment-question legend + * { clear: both; }
    .recommendation-options { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; }
    .recommendation-options label { height: 100%; min-height: 112px; display: flex; flex-direction: column; align-items: center; justify-content: center; }
    .rating-options { display: grid; grid-template-columns: repeat(auto-fit, minmax(48px, 1fr)); gap: 8px; }
    .custom-radio { display: flex; flex-direction: column; align-items: center; gap: 6px; position: relative; }
    .score-meaning { text-align: center; overflow-wrap: anywhere; line-height: 1.5; }
    .custom-radio label { width: 44px; height: 44px; padding: 0; flex-shrink: 0; cursor: pointer; border-color: var(--score-color); color: var(--score-color); }
    .custom-radio input:focus-visible + label { outline: 2px solid #198754; outline-offset: 2px; }
    @media (max-width: 1199px) {
        .rating-options { grid-template-columns: repeat(auto-fit, minmax(48px, 1fr)); }
    }
    .custom-radio input:checked + label {
        background-color: var(--score-color);
        color: white;
        border-color: var(--score-color);
        font-weight: 700;
    }
    .custom-radio input:not(:checked) + label:hover {
        background-color: #e9ecef;
    }
</style>
@endsection
@push('scripts')
<script type="module">
import { bindAssessmentSubmission } from '{{ asset('js/assessment-submission.js') }}?v={{ filemtime(public_path('js/assessment-submission.js')) }}';
bindAssessmentSubmission(document.getElementById('assessment-form'), document.getElementById('assessment-submit-status'));
</script>
@endpush
