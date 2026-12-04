@extends('layout')
@section('title', 'Legaliza')
@section('main')
<div class="page-head"><div><a href="{{ route('legaliza.show', $process->id) }}">← {{ $process->code }}</a><div class="eyebrow">Legaliza · REURB</div><h1>{{ $definition[0] }}</h1></div></div>
<section class="panel">
<details class="form-guide">
    <summary><span aria-hidden="true">ⓘ</span> Guia deste registro</summary>
    <div class="guide-content"><p>{{ config('asc_help.legaliza.intro') }}</p><p>Salve o registro e depois anexe o documento comprobatório na página do processo. Campos com <strong>?</strong> têm orientação específica.</p></div>
</details>
<form method="post" action="{{ route('legaliza.save', [$process->id, $type, $entry?->id]) }}">
    @csrf
    <div class="form-field"><div class="field-label"><label for="legaliza-label">Título do registro</label><details class="field-help"><summary aria-label="Ajuda sobre título do registro">?</summary><span>{{ config('asc_help.legaliza.label') }}</span></details></div><input id="legaliza-label" name="label" value="{{ old('label', $entry?->label) }}" maxlength="255" required></div>
    @foreach($definition[3] as $field => [$label, $rule])
        @php
            $value = $entry?->data[$field] ?? null;
            if (is_array($value)) $value = json_encode($value, JSON_UNESCAPED_UNICODE);
            $value = old($field, $value);
            $required = str_starts_with($rule, 'required');
        @endphp
        <div class="form-field"><div class="field-label"><label for="legaliza-{{ $field }}">{{ $label }}</label>
            @if($help = config("asc_help.legaliza.fields.$field"))
                <details class="field-help"><summary aria-label="Ajuda sobre {{ $label }}">?</summary><span>{{ $help }}</span></details>
            @endif
        </div>
        @if(in_array($field, ['lot_id', 'registry_id'], true))
            <select id="legaliza-{{ $field }}" name="{{ $field }}" @required($required)><option value="">Selecione</option>
                @foreach($field === 'lot_id' ? $lots : $registries as $choice)
                    <option value="{{ $choice->id }}" @selected((string) $value === (string) $choice->id)>{{ $choice->label }}</option>
                @endforeach
            </select>
        @elseif(str_contains($rule, '|in:'))
            <select id="legaliza-{{ $field }}" name="{{ $field }}" @required($required)><option value="">Selecione</option>
                @foreach(explode(',', str($rule)->after('|in:')->toString()) as $option)
                    <option @selected($option === $value)>{{ $option }}</option>
                @endforeach
            </select>
        @elseif($field === 'geometry' || str_contains($rule, 'max:8000'))
            <textarea id="legaliza-{{ $field }}" name="{{ $field }}" rows="5" @required($required)>{{ $value }}</textarea>
        @elseif(str_contains($rule, 'date_format:'))
            <input id="legaliza-{{ $field }}" type="date" name="{{ $field }}" value="{{ $value }}" @required($required)>
        @elseif(str_contains($rule, '|numeric') || str_contains($rule, '|integer'))
            <input id="legaliza-{{ $field }}" type="number" step="{{ str_contains($rule, '|integer') ? '1' : 'any' }}" name="{{ $field }}" value="{{ $value }}" @required($required)>
        @else
            <input id="legaliza-{{ $field }}" name="{{ $field }}" value="{{ $value }}" maxlength="255" @required($required)>
        @endif
        </div>
    @endforeach
    <button class="primary">Salvar registro</button>
</form>
</section>
@endsection
