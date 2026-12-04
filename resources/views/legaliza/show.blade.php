@extends('layout')
@section('title', 'Legaliza')
@section('main')
<div class="page-head">
    <div><a href="{{ route('legaliza.index') }}">← Legaliza</a><div class="eyebrow">Legaliza · REURB</div><h1>{{ $process->name }}</h1>
        <p>{{ $process->code }} · {{ $process->municipality }} @if($process->demo) · Dados fictícios @endif</p>
    </div>
    <span class="pill">{{ config('legaliza.phases')[$process->phase] ?? 'Concluído' }}</span>
</div>
<div class="split details">
    <div class="stack">
        <section class="panel">
            <h2>Etapas do processo</h2>
            <ol class="legaliza-phases">
                @foreach(config('legaliza.phases') as $index => $phase)
                    <li @if($index === $process->phase) aria-current="step" @endif>{{ $phase }}
                        @if($index < $process->phase)<span class="pill done">Concluída</span>
                        @elseif($index === $process->phase)<span class="pill working">Atual</span>@endif
                    </li>
                @endforeach
            </ol>
            @if($process->phase < count(config('legaliza.phases')))
                @if($blockers)
                    <h3>Pendências para avançar</h3>
                    <ul>@foreach($blockers as $blocker)<li>{{ $blocker }}</li>@endforeach</ul>
                @elseif($admin)
                    <form method="post" action="{{ route('legaliza.advance', $process->id) }}">
                        @csrf<input type="hidden" name="phase" value="{{ $process->phase }}">
                        <button class="primary">Concluir etapa</button>
                    </form>
                @endif
            @endif
        </section>
        @if($types->isNotEmpty())
            <section class="panel">
                <h2>Registros da etapa atual</h2>
                @foreach($types as $type => [$label])
                    <a class="record" href="{{ route('legaliza.record', [$process->id, $type]) }}">{{ $label }} <span aria-hidden="true">+</span></a>
                @endforeach
            </section>
        @endif
        <section class="panel">
            <h2>Registros e documentos</h2>
            @forelse($records as $entry)
                @php
                    $definition = config('legaliza.types')[$entry->type] ?? null;
                    $canEdit = $definition && isset($types[$entry->type]);
                @endphp
                <details class="legaliza-entry">
                    <summary><strong>{{ $entry->label }}</strong> <small>{{ $definition[0] ?? 'Versão anterior' }}</small></summary>
                    <dl>
                    @foreach($entry->data as $key => $value)
                        @continue(is_array($value) || $value === null)
                        <dt>{{ $definition[3][$key][0] ?? $key }}</dt><dd>{{ $value }}</dd>
                    @endforeach
                    @if(isset($entry->data['geometry']['coordinates']))
                        <dt>Geometria</dt><dd>Incluída no arquivo GeoJSON do processo.</dd>
                    @endif
                    </dl>
                    @foreach($files->where('record_id', $entry->id) as $file)
                        <div class="record-row">
                            <a class="record" href="{{ route('legaliza.download', [$process->id, $file->id]) }}">{{ $file->name }} <span>v{{ $file->version }}</span></a>
                            @if($canEdit)
                                <form method="post" action="{{ route('legaliza.delete', [$process->id, $file->id]) }}" onsubmit="return confirm('Excluir este anexo? O arquivo deixará de ficar disponível, mas o histórico da remoção será mantido.');">
                                    @csrf
                                    <button class="danger-link" type="submit">Excluir</button>
                                </form>
                            @endif
                        </div>
                    @endforeach
                    @if($canEdit)
                        @unless(in_array($entry->type, ['classification','notice_review','sanitation','approval','crf','filing','post','project'], true))
                            <a class="secondary" href="{{ route('legaliza.record', [$process->id, $entry->type, $entry->id]) }}">Editar registro</a>
                        @endunless
                        <form class="attachment-upload-form" method="post" enctype="multipart/form-data" action="{{ route('legaliza.upload', [$process->id, $entry->id]) }}" data-upload-progress>
                            @csrf
                            <label>Comprovante PDF ou imagem, até 10 MB<input type="file" name="file" required accept=".pdf,.jpg,.jpeg,.png,.webp"></label>
                            <p class="attachment-upload-hint">Depois de selecionar o arquivo, clique em <strong>Anexar documento</strong> para iniciar o envio.</p>
                            <div class="attachment-upload-actions"><button class="primary attachment-upload-button" type="submit">Anexar documento</button></div>
                        </form>
                    @endif
                </details>
            @empty
                <p class="empty">Nenhum registro neste processo.</p>
            @endforelse
        </section>
    </div>
    <div class="stack">
        <section class="panel">
            <h2>Imóveis e atendimentos vinculados</h2>
            @forelse($linkedCases as $linked)
                <a class="record" href="{{ route('module.edit', ['cases', $linked->id]) }}">
                    <strong>{{ $linked->property_title }}<small>{{ $linked->title }} · {{ config("asc.cases.2.procedure.3.{$linked->procedure}", 'REURB') }}</small></strong>
                    <span class="pill {{ $linked->status }}">{{ config("asc.cases.2.status.3.{$linked->status}") }}</span>
                </a>
            @empty
                <p class="empty">Ainda não há atendimentos Regulariza vinculados a este núcleo. Vincule um ao cadastrar ou editar um atendimento do tipo REURB.</p>
            @endforelse
        </section>
        @if($shapes)
        <section class="panel">
            <h2>Perímetro e lotes</h2>
            <svg viewBox="0 0 320 220" role="img" aria-label="Prévia geométrica dos limites cadastrados" class="legaliza-map">
                @foreach($shapes as $shape)
                    <path d="{{ $shape['path'] }}" fill="{{ $shape['type'] === 'lot' ? '#e8bc70' : '#dce7ee' }}" fill-rule="evenodd" stroke="#142a3c" stroke-width="1"><title>{{ $shape['label'] }}</title></path>
                @endforeach
            </svg>
            <p>Prévia dos polígonos importados. Consulte a geometria original no GeoJSON.</p>
        </section>
        @endif
        <section class="panel">
            <h2>Exportações</h2>
            @if(class_exists(\PharData::class))
                <a class="record" href="{{ route('legaliza.export', [$process->id, 'tar']) }}">Dossiê completo com anexos</a>
            @endif
            <a class="record" href="{{ route('legaliza.export', [$process->id, 'json']) }}">Dossiê JSON e índice de anexos</a>
            <a class="record" href="{{ route('legaliza.export', [$process->id, 'geojson']) }}">Perímetro e lotes em GeoJSON</a>
            <a class="record" href="{{ route('legaliza.export', [$process->id, 'minuta-crf']) }}">Minuta da CRF</a>
            <a class="record" href="{{ route('legaliza.export', [$process->id, 'minutas-notificacao']) }}">Minutas de notificações</a>
        </section>
        <section class="panel">
            <h2>Histórico</h2>
            @foreach($events as $event)
                <div class="event"><strong>{{ $event->message }}</strong><small>{{ $event->actor }} · {{ $event->created_at }}</small></div>
            @endforeach
        </section>
    </div>
</div>
@endsection
