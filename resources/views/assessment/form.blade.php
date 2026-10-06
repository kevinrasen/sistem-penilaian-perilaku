@extends('layouts.app')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8">
        <a href="{{ route('dashboard') }}" class="btn btn-outline-secondary btn-sm mb-4 rounded-pill">
            <i class="bi bi-arrow-left me-1"></i> Kembali ke Dashboard
        </a>

        <div class="card shadow-sm border-0 mb-4 overflow-hidden">
            <div class="bg-primary text-white p-4">
                <div class="d-flex align-items-center">
                    <div class="bg-white text-primary rounded-circle d-flex align-items-center justify-content-center me-3 shadow" style="width: 60px; height: 60px; font-size: 24px; font-weight: bold;">
                        {{ substr($target->name, 0, 1) }}
                    </div>
                    <div>
                        <h3 class="mb-1 fw-bold">{{ $target->name }}</h3>
                        <p class="mb-0 opacity-75">
                            <i class="bi bi-briefcase-fill me-1"></i> {{ optional($target->role)->name }} 
                            | <i class="bi bi-building me-1"></i> {{ optional($target->department)->name ?? 'Semua Bidang' }}
                        </p>
                    </div>
                </div>
            </div>
            
            <div class="card-body p-4 bg-light text-center">
                <p class="mb-0 small text-muted">Beri penilaian pada rentang <strong>1 (Sangat Buruk) hingga 10 (Sangat Sempurna)</strong> untuk setiap kriteria perilaku di bawah.</p>
            </div>
        </div>

        <form action="{{ route('assessment.store', $target->id) }}" method="POST">
            @csrf

            @foreach($aspects as $aspect)
                <div class="card border-0 shadow-sm mb-3">
                    <div class="card-body p-4">
                        <h5 class="fw-bold mb-2">{{ $loop->iteration }}. {{ $aspect->name }}</h5>
                        <p class="text-muted small mb-3">{{ $aspect->description }}</p>
                        
                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                            <div class="d-flex justify-content-between flex-grow-1" style="max-width: 100%;">
                                @for($i = 1; $i <= 10; $i++)
                                    <div class="form-check form-check-inline mx-1 mb-0 custom-radio">
                                        <input class="form-check-input visually-hidden" type="radio" name="aspects[{{ $aspect->id }}]" id="aspect_{{ $aspect->id }}_{{ $i }}" value="{{ $i }}" {{ old("aspects.$aspect->id") == $i ? 'checked' : '' }} required>
                                        <label class="form-check-label btn btn-outline-primary rounded-circle d-flex align-items-center justify-content-center" for="aspect_{{ $aspect->id }}_{{ $i }}" style="width: 40px; height: 40px; cursor: pointer; transition: all 0.2s;">
                                            {{ $i }}
                                        </label>
                                    </div>
                                @endfor
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach

            <!-- Rekomendasi Kenaikan Jabatan -->
            <div class="card border-0 shadow-sm mb-4 border-start border-warning border-4">
                <div class="card-body p-4">
                    <h5 class="fw-bold text-dark mb-3"><i class="bi bi-award-fill text-warning me-2"></i>Rekomendasi Kenaikan Jabatan</h5>
                    <p class="text-muted small mb-4">Mengingat penilaian yang telah Anda buat di atas, apakah Anda merekomendasikan pegawai terkait untuk dinaikkan jabatannya?</p>
                    
                    <div class="d-flex gap-3">
                        <div class="w-50">
                            <input type="radio" class="btn-check" name="recommendation" id="rekomendasi_ya" value="1" autocomplete="off" {{ old('recommendation') == '1' ? 'checked' : '' }} required>
                            <label class="btn btn-outline-success w-100 py-3 shadow-sm rounded-3" for="rekomendasi_ya">
                                <i class="bi bi-hand-thumbs-up-fill fs-2 d-block mb-1"></i>
                                <span class="fw-bold">Ya, Sangat Layak</span>
                            </label>
                        </div>
                        <div class="w-50">
                            <input type="radio" class="btn-check" name="recommendation" id="rekomendasi_tidak" value="0" autocomplete="off" {{ old('recommendation') == '0' ? 'checked' : '' }} required>
                            <label class="btn btn-outline-danger w-100 py-3 shadow-sm rounded-3" for="rekomendasi_tidak">
                                <i class="bi bi-hand-thumbs-down-fill fs-2 d-block mb-1"></i>
                                <span class="fw-bold">Belum Layak</span>
                            </label>
                        </div>
                    </div>
                </div>
            </div>

            <div class="d-grid mb-5">
                <button type="submit" class="btn btn-primary btn-lg shadow rounded-3 py-3 fw-bold">
                    <i class="bi bi-send-check-fill me-2"></i>Kirim Penilaian
                </button>
            </div>
        </form>
    </div>
</div>

<style>
    /* Custom Styling for Likert Scale Radio */
    .custom-radio input:checked + label {
        background-color: #0d6efd;
        color: white;
        border-color: #0d6efd;
        transform: scale(1.1);
        box-shadow: 0 .5rem 1rem rgba(13,110,253,.15);
    }
    .custom-radio label:hover {
        background-color: #e9ecef;
    }
</style>
@endsection
