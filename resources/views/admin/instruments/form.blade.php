@extends('layouts.app')
@section('page-title', $version->status === 'published' ? 'Edit Instrumen' : 'Draft Instrumen')
@section('content')
<h1 class="h3 fw-bold mb-4">{{ $version->status === 'published' ? 'Edit Instrumen' : 'Draft Instrumen' }}</h1>@if($version->status === 'published')<p class="text-muted mt-n3 mb-4">Instrumen ini sudah terbit tetapi belum dipakai periode, jadi perubahan langsung berlaku. Setelah dipakai periode, instrumen dikunci.</p>@endif<x-form-errors />
<form method="POST" action="{{ $version->exists ? route('admin.instruments.update',$version) : route('admin.instruments.store') }}" class="form-panel">@csrf @if($version->exists) @method('PUT') @endif
<div class="row g-3 mb-4"><div class="col-md-4"><label for="code" class="form-label">Kode Instrumen</label><input class="form-control" id="code" name="code" pattern="[A-Z0-9_-]+" maxlength="40" required value="{{ old('code',$instrument->code) }}"></div><div class="col-md-8"><label for="name" class="form-label">Nama Instrumen</label><input class="form-control" id="name" name="name" required maxlength="150" value="{{ old('name',$version->title ?? $instrument->name) }}"></div>
<div class="col-md-6"><label for="work_unit_id" class="form-label">Berlaku untuk</label><select class="form-select" id="work_unit_id" name="work_unit_id">@if(auth()->user()->isSuperAdmin())<option value="">Semua OPD</option>@endif @foreach($units as $unit)<option value="{{ $unit->id }}" @selected(old('work_unit_id',$instrument->work_unit_id)==$unit->id)>{{ $unit->name }}</option>@endforeach</select></div>
<div class="col-md-6"><label for="description" class="form-label">Deskripsi</label><input class="form-control" id="description" name="description" maxlength="2000" value="{{ old('description',$instrument->description) }}"></div><div class="col-12"><label for="instructions" class="form-label">Petunjuk Penilaian</label><textarea class="form-control" id="instructions" name="instructions" rows="2" maxlength="2000">{{ old('instructions',$version->instructions) }}</textarea></div>
@foreach(['scale_min'=>'Nilai Minimum','scale_max'=>'Nilai Maksimum'] as $field=>$label)<div class="col-sm-6"><label for="{{ $field }}" class="form-label">{{ $label }}</label><input type="number" class="form-control" id="{{ $field }}" name="{{ $field }}" required step="1" value="{{ old($field,$version->$field) }}"></div>@endforeach</div>
<section class="border-top pt-3 mb-4"><h2 class="h5 fw-bold">Pertanyaan Penilaian</h2><div id="question-editor">
@foreach(old('questions',$version->exists ? $version->questions->map(fn($q)=>['name'=>$q->name,'description'=>$q->description])->all() : [['name'=>'','description'=>'']]) as $index=>$question)
<div class="question-row border-bottom py-3"><div class="d-flex align-items-start gap-2"><div class="flex-grow-1" style="min-width:0"><label class="form-label d-block">Pertanyaan<input class="form-control question-name" name="questions[{{ $index }}][name]" required maxlength="255" value="{{ $question['name'] }}"></label><label class="form-label small d-block">Petunjuk / Deskripsi<input class="form-control question-description" name="questions[{{ $index }}][description]" maxlength="1000" value="{{ $question['description'] ?? '' }}"></label></div><div class="d-grid gap-1 pt-4"><button class="btn btn-outline-secondary icon-button move-up" type="button" title="Geser ke atas" aria-label="Geser pertanyaan ke atas"><i class="bi bi-arrow-up"></i></button><button class="btn btn-outline-danger icon-button remove-question" type="button" title="Hapus pertanyaan" aria-label="Hapus pertanyaan"><i class="bi bi-trash"></i></button></div></div></div>
@endforeach</div><button class="btn btn-outline-secondary mt-3" type="button" id="add-question"><i class="bi bi-plus-lg me-2"></i>Tambah Pertanyaan</button></section>
<details class="mb-4"><summary class="fw-semibold mb-3">Makna Nilai (opsional)</summary><div id="score-labels" class="row g-2" style="max-height:320px;overflow:auto"></div><button type="button" class="btn btn-outline-secondary mt-3" id="add-score-label"><i class="bi bi-plus-lg me-2"></i>Tambah Makna Nilai</button></details>
<button class="btn btn-primary" type="submit"><i class="bi bi-check-lg me-2"></i>{{ $version->status === 'published' ? 'Simpan Perubahan' : 'Simpan Draft' }}</button><a class="btn btn-outline-secondary ms-2" href="{{ route('admin.instruments.index') }}">Batal</a>
</form>
@endsection
@push('scripts')
<script type="module">
import { validateScoreLabels } from '{{ asset('js/score-label-validation.js') }}?v={{ filemtime(public_path('js/score-label-validation.js')) }}';
const editor=document.getElementById('question-editor');const prototype=editor.firstElementChild.cloneNode(true);
const renumber=()=>[...editor.children].forEach((row,index)=>{row.querySelector('.question-name').name=`questions[${index}][name]`;row.querySelector('.question-description').name=`questions[${index}][description]`;});
editor.addEventListener('click',event=>{const row=event.target.closest('.question-row');if(event.target.closest('.remove-question')&&editor.children.length>1){row.remove();renumber();}if(event.target.closest('.move-up')&&row.previousElementSibling){editor.insertBefore(row,row.previousElementSibling);renumber();}});
document.getElementById('add-question').addEventListener('click',()=>{if(editor.children.length>=100)return;const row=prototype.cloneNode(true);row.querySelectorAll('input').forEach(input=>input.value='');editor.append(row);renumber();row.querySelector('input').focus();});
const meanings=@json(old('score_labels',$version->score_labels ?? [])),labels=document.getElementById('score-labels');
const validateLabels=()=>validateScoreLabels(labels.querySelectorAll('input[type=number]'));
const minimum=()=>Number(document.getElementById('scale_min').value),maximum=()=>Number(document.getElementById('scale_max').value);
const addLabel=(score,meaning='')=>{
    const row=document.createElement('div');row.className='col-md-6 d-flex gap-2';
    const numeric=document.createElement('input');numeric.type='number';numeric.className='form-control';numeric.style.width='100px';numeric.style.flexShrink='0';numeric.min=minimum();numeric.max=maximum();numeric.step=1;numeric.value=score;numeric.required=true;numeric.setAttribute('aria-label','Nilai untuk label');
    const text=document.createElement('input');text.className='form-control';text.maxLength=100;text.value=meaning;text.setAttribute('aria-label','Makna nilai');text.name='score_labels['+score+']';
    numeric.addEventListener('input',()=>{text.name='score_labels['+numeric.value+']';validateLabels();});
    const remove=document.createElement('button');remove.type='button';remove.className='btn btn-outline-danger icon-button flex-shrink-0';remove.title='Hapus label';remove.setAttribute('aria-label','Hapus label nilai');remove.innerHTML='<i class="bi bi-trash" aria-hidden="true"></i>';remove.addEventListener('click',()=>{row.remove();validateLabels();});
    row.append(numeric,text,remove);labels.append(row);validateLabels();
};
const updateLabels=()=>{
    for(const row of labels.children){const inputs=row.querySelectorAll('input');meanings[inputs[0].value]=inputs[1].value;}
    labels.replaceChildren();const min=minimum(),max=maximum();if(!Number.isInteger(min)||!Number.isInteger(max)||max<=min)return;
    const scores=max-min<=20?Array.from({length:max-min+1},(_,i)=>i+min):Object.keys(meanings).filter(s=>Number(s)>=min&&Number(s)<=max&&meanings[s]).map(Number);
    scores.forEach(score=>addLabel(score,meanings[score]??''));
};
document.getElementById('scale_min').addEventListener('change',updateLabels);document.getElementById('scale_max').addEventListener('change',updateLabels);
document.getElementById('add-score-label').addEventListener('click',()=>{const used=[...labels.querySelectorAll('input[type=number]')].map(i=>Number(i.value));let score=minimum();while(used.includes(score)&&score<=maximum())score++;if(score<=maximum())addLabel(score);});updateLabels();
</script>
@endpush
