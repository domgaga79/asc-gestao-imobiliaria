@extends('layout')
@section('title', 'Minuta da CRF')
@section('main')
@php
    $approval = $records->where('type', 'approval')->last()?->data ?? [];
    $crf = $records->where('type', 'crf')->last()?->data ?? [];
    $project = $records->where('type', 'project')->last()?->data ?? [];
    $classification = $records->where('type', 'classification')->last()?->data ?? [];
@endphp
<section class="panel">
    <p><a href="{{ route('legaliza.show', $process->id) }}">← {{ $process->code }}</a></p>
    <div class="eyebrow">Legaliza · REURB</div>
    <h1>Minuta da Certidão de Regularização Fundiária</h1>
    <p>Documento de trabalho para revisão da autoridade competente. @if($process->demo) Dados fictícios de homologação. @endif</p>
    <dl class="legaliza-entry">
        <dt>Núcleo e localização</dt><dd>{{ $process->name }} · {{ $process->municipality }}</dd>
        <dt>Modalidade</dt><dd>{{ $classification['modality'] ?? 'A preencher' }}</dd>
        <dt>Ato e versão do projeto aprovado</dt><dd>{{ $approval['act'] ?? 'A preencher' }} · {{ $approval['project_revision'] ?? 'A preencher' }}</dd>
        <dt>Responsabilidades e cronograma</dt><dd>{{ $crf['responsibilities'] ?? $project['scope'] ?? 'A preencher' }}</dd>
        <dt>Direitos e referência de beneficiários</dt><dd>{{ $crf['rights'] ?? 'A preencher' }}</dd>
        <dt>Órgão expedidor, número e data</dt><dd>{{ $crf['issuer'] ?? 'A preencher' }} · {{ $crf['number'] ?? 'A preencher' }} · {{ $crf['date'] ?? 'A preencher' }}</dd>
    </dl>
    <h2>Unidades cadastradas</h2>
    @foreach($records->where('type', 'lot') as $lot)
        <p>{{ $lot->data['code'] }} · {{ $lot->data['area'] }} m²</p>
        <ul>
        @foreach($records->where('type', 'household')->filter(fn ($r) => (int) $r->data['lot_id'] === $lot->id) as $family)
            <li>{{ $family->data['occupant'] }}</li>
        @endforeach
        </ul>
    @endforeach
</section>
@endsection
