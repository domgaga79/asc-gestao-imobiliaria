@extends('layout')
@section('title', $title)
@section('main')
@php
    $sectionLabel = match ($module) {
        'properties', 'people' => 'Carteira imobiliária',
        'opportunities', 'prospects', 'visits', 'proposals' => 'Gestão comercial',
        'cases' => 'Regularização imobiliária',
        'tasks', 'users' => 'Gestão da equipe',
        default => 'Painel ASC',
    };
@endphp
<div class="page-head">
    <div><div class="eyebrow">{{ $sectionLabel }}</div><h1>{{ $title }}</h1><p>{{ $rows->total() }} {{ $rows->total() === 1 ? 'registro encontrado' : 'registros encontrados' }}</p></div>
    @if($writable)<a class="primary" href="{{ route('module.new', [$module, ...($parent && request($parent) ? [$parent => request($parent)] : [])]) }}">Novo registro</a>@endif
</div>
<section class="panel">
    @if($heading !== 'id' || isset($fields['status']))
        <form class="filters" action="{{ route('module.index', $module) }}">
            @if($parent && request($parent))<input type="hidden" name="{{ $parent }}" value="{{ request($parent) }}">@endif
            @if($heading !== 'id')<label>Busca<input name="q" value="{{ $search }}" placeholder="{{ $fields[$heading][0] }}"></label>@endif
            @if(isset($fields['status']))
                <label>Situação<select name="status"><option value="">Todas</option>
                    @php
                        $specialStatusOptions = [
                        'opportunities' => ['active' => 'Em acompanhamento', 'overdue' => 'Retornos vencidos'],
                        'visits' => ['future' => 'Futuras'],
                        'cases' => ['active' => 'Em acompanhamento'],
                        ];
                        $statusOptions = $fields['status'][3] + ($specialStatusOptions[$module] ?? []);
                    @endphp
                    @foreach($statusOptions as $key => $label)
                        <option value="{{ $key }}" @selected($filter === (string) $key)>{{ $label }}</option>
                    @endforeach
                </select></label>
            @endif
            @if($module === 'prospects')
                <label>Município<input name="city" value="{{ $criteria['city'] ?? '' }}"></label>
                <label>Bairro<input name="district" value="{{ $criteria['district'] ?? '' }}"></label>
                <label>Finalidade<select name="purpose"><option value="">Todas</option>
                    <option value="venda" @selected(($criteria['purpose'] ?? '') === 'venda')>Venda</option>
                    <option value="locacao" @selected(($criteria['purpose'] ?? '') === 'locacao')>Locação</option>
                </select></label>
            @endif
            <button class="secondary">Filtrar</button>
        </form>
    @endif
    @if($module === 'prospects')
        <form class="filters" method="post" action="{{ route('radar.save') }}">
            @csrf
            @foreach($criteria as $key => $value)<input type="hidden" name="{{ $key }}" value="{{ $value }}">@endforeach
            <label>Nome da pesquisa<input name="name" maxlength="100" required></label>
            <button class="secondary">Salvar região e finalidade no radar</button>
        </form>
    @endif
    <div class="table-wrap">
    <table>
        <thead><tr><th scope="col">ID</th>@foreach($columns as $column)<th scope="col">{{ $fields[$column][0] }}</th>@endforeach<th scope="col">Ação</th></tr></thead>
        <tbody>
        @forelse($rows as $row)
            <tr class="record-card"><td class="record-id" data-label="ID">#{{ $row->id }}</td>
                @foreach($columns as $column)
                    <td class="record-field record-field-{{ $column }}" data-label="{{ $fields[$column][0] }}">@if($fields[$column][1] === 'select')<span class="pill {{ $row->$column }}">{{ $fields[$column][3][$row->$column] ?? ($row->$column === 'converted' ? 'Convertida' : $row->$column) }}</span>
                    @elseif($fields[$column][1] === 'number') {{ $row->$column === null ? '—' : 'R$ '.number_format((float) $row->$column, 2, ',', '.') }}
                    @elseif($row->$column && in_array($fields[$column][1], ['date','datetime-local'], true)) {{ \Illuminate\Support\Carbon::parse($row->$column)->format($fields[$column][1] === 'date' ? 'd/m/Y' : 'd/m/Y H:i') }}
                    @else {{ $row->$column ?? '—' }} @endif</td>
                @endforeach
                <td class="record-action" data-label="Ação"><a href="{{ route('module.edit', [$module, $row->id]) }}" aria-label="Abrir registro {{ $row->id }}">Abrir →</a></td>
            </tr>
        @empty
            <tr class="record-empty"><td colspan="{{ count($columns)+2 }}" class="empty">Nenhum registro encontrado.</td></tr>
        @endforelse
        </tbody>
    </table>
    </div>
    @if($rows->hasPages())
        <div class="pagination">
            @if(!$rows->onFirstPage())<a href="{{ $rows->previousPageUrl() }}">← Anterior</a>@endif
            <span>Página {{ $rows->currentPage() }} de {{ $rows->lastPage() }}</span>
            @if($rows->hasMorePages())<a href="{{ $rows->nextPageUrl() }}">Próxima →</a>@endif
        </div>
    @endif
</section>
@endsection
