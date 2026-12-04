<?php

$text = 'required|string|max:255';
$long = 'required|string|max:8000';
$date = 'required|date_format:Y-m-d';
$optional = 'nullable|string|max:255';

return [
    'phases' => [
        'Pré-diagnóstico', 'Requerimento', 'Processamento administrativo',
        'Projeto de regularização', 'Saneamento', 'Decisão formal', 'CRF',
        'Registro e titulação', 'Pós-REURB',
    ],
    // Each record has an explicit legal phase, independent of the order in which it is drafted.
    'types' => [
        'diagnosis' => ['Pré-diagnóstico', 0, true, [
            'summary' => ['Diagnóstico e ocupação', $long], 'estimated_lots' => ['Lotes estimados', 'required|integer|min:0|max:1000000'],
            'estimated_families' => ['Famílias estimadas', 'required|integer|min:0|max:1000000'],
            'geometry' => ['Perímetro GeoJSON (Polygon, WGS84)', 'nullable|string|max:160000'],
        ]],
        'request' => ['Requerimento', 1, true, [
            'applicant' => ['Legitimado', $text], 'capacity' => ['Qualificação do legitimado', $text],
            'protocol' => ['Protocolo do órgão', $text], 'protocol_date' => ['Data do protocolo', $date],
            'requested_mode' => ['Modalidade solicitada', 'required|in:REURB-S,REURB-E'],
        ]],
        'classification' => ['Instauração e classificação', 2, true, [
            'decision' => ['Situação da instauração', 'required|in:Instaurada,Indeferida,Aguardando decisão'],
            'modality' => ['Modalidade registrada', 'required|in:REURB-S,REURB-E,Pendente'],
            'act' => ['Ato, protocolo ou fundamento registrado', $text], 'date' => ['Data de referência', $date],
            'reason' => ['Motivação e ressalvas', $long],
        ]],
        'registry' => ['Pesquisa registral', 2, false, [
            'registry_office' => ['Cartório', $text], 'registry_number' => ['Matrícula ou transcrição', $text],
            'holder' => ['Titular ou resultado da busca', $text], 'certificate' => ['Referência da certidão', $text],
            'date' => ['Data da busca', $date],
        ]],
        'notice' => ['Notificação e manifestação', 2, false, [
            'recipient' => ['Destinatário', $text], 'capacity' => ['Qualidade do destinatário', $text],
            'method' => ['Meio de notificação', 'required|in:AR,Edital,Outro meio autorizado'],
            'proof' => ['Referência de comprovante', $text], 'event_on' => ['Data do marco comprovado', $date],
            'due_on' => ['Prazo conferido pela equipe', $date],
            'outcome' => ['Resultado', 'required|in:Pendente,Sem manifestação,Manifestação,Impugnação'],
            'resolution' => ['Desfecho ou encaminhamento documentado', $optional],
        ]],
        'notice_review' => ['Conferência de notificações', 2, true, [
            'assessment' => ['Resultado da conferência', 'required|in:Cumpridas,Hipótese alternativa documentada'],
            'reason' => ['Fundamento e evidência do procedimento adotado', $long],
        ]],
        'lot' => ['Cadastro físico do lote', 3, false, [
            'code' => ['Código do lote', $text], 'area' => ['Área em m²', 'required|numeric|gt:0|max:999999999999'],
            'registry_id' => ['Matrícula ou transcrição de origem', 'nullable|integer'],
            'boundaries' => ['Confrontantes', $long], 'buildings' => ['Construções e uso', $long],
            'geometry' => ['Geometria GeoJSON (Polygon, WGS84)', 'nullable|string|max:160000'],
        ]],
        'household' => ['Cadastro social', 3, false, [
            'lot_id' => ['Lote', 'required|integer'], 'occupant' => ['Ocupante ou família', $text],
            'members' => ['Pessoas na família', 'required|integer|min:1|max:1000'],
            'occupancy' => ['Ocupação e situação apurada', $long],
        ]],
        'project' => ['Projeto e revisão técnica', 3, true, [
            'revision' => ['Versão do projeto', $text], 'professional' => ['Profissional responsável', $text],
            'art_rrt' => ['ART/RRT ou justificativa aplicável', $text], 'scope' => ['Peças, estudos e responsabilidades', $long],
        ]],
        'review' => ['Exigência de saneamento', 4, false, [
            'sector' => ['Setor e responsável pela análise', $text], 'requirement' => ['Exigência', $long],
            'due_on' => ['Prazo', 'nullable|date_format:Y-m-d'], 'response' => ['Resposta ou correção', 'nullable|string|max:8000'],
            'outcome' => ['Situação', 'required|in:Aberta,Respondida,Validada'],
        ]],
        'sanitation' => ['Termo de saneamento', 4, true, [
            'authority' => ['Setor responsável', $text], 'assessment' => ['Checklist e conclusão', $long],
            'date' => ['Data da validação', $date],
        ]],
        'approval' => ['Decisão da autoridade', 5, true, [
            'decision' => ['Decisão', 'required|in:Aprovado,Indeferido,Pendente'],
            'authority' => ['Autoridade competente', $text], 'act' => ['Número do ato', $text],
            'date' => ['Data do ato', $date], 'publication' => ['Comprovante de publicidade', $text],
            'project_revision' => ['Versão aprovada', $text],
        ]],
        'crf' => ['CRF expedida', 6, true, [
            'issuer' => ['Órgão expedidor', $text], 'number' => ['Número da CRF', $text], 'date' => ['Data de expedição', $date],
            'responsibilities' => ['Responsabilidades e cronograma aplicável', $long],
            'rights' => ['Direitos conferidos e referência da listagem', $long],
        ]],
        'filing' => ['Registro imobiliário', 7, true, [
            'registry_office' => ['Cartório competente', $text], 'protocol' => ['Protocolo de registro', $text],
            'date' => ['Data do protocolo', $date], 'outcome' => ['Resultado', 'required|in:Protocolado,Em exigência,Registrado'],
        ]],
        'return_note' => ['Nota devolutiva', 7, false, [
            'number' => ['Referência da nota', $text], 'requirement' => ['Exigência registral', $long],
            'response' => ['Resposta e reapresentação', 'nullable|string|max:8000'],
            'outcome' => ['Situação', 'required|in:Aberta,Respondida,Validada'],
        ]],
        'title' => ['Matrícula e titulação', 7, false, [
            'lot_id' => ['Lote', 'required|integer'], 'registry_number' => ['Matrícula definitiva', $text],
            'beneficiary' => ['Beneficiário', $text], 'right' => ['Título ou direito registrado', $text],
            'date' => ['Data do registro', $date],
        ]],
        'post' => ['Atualização cadastral municipal', 8, true, [
            'protocol' => ['Protocolo ou referência cadastral', $text], 'sector' => ['Órgão destinatário', $text],
            'outcome' => ['Resultado da atualização cadastral', $long], 'date' => ['Data', $date],
        ]],
    ],
    'evidence_required' => ['request', 'classification', 'notice_review', 'project', 'sanitation', 'approval', 'crf', 'filing', 'post'],
];
