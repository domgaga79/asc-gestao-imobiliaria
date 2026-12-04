<?php

namespace App\Legaliza;

use Illuminate\Support\Collection;

final class Workflow
{
    public static function blockers(int $phase, Collection $records, Collection $evidence): array
    {
        $errors = [];
        foreach (config('legaliza.types') as $type => [$label, $step, $singleton]) {
            if ($step !== $phase || !$singleton) {
                continue;
            }
            $record = $records->get($type)?->last();
            if (!$record) {
                $errors[] = 'Registre: '.$label.'.';
            } elseif (in_array($type, config('legaliza.evidence_required'), true) && !$evidence->contains($record->id)) {
                $errors[] = 'Anexe o comprovante de: '.$label.'.';
            }
        }

        $data = fn (string $type) => $records->get($type)?->last()?->data ?? [];
        $pending = fn (string $type, string $key, string $target) => $records->get($type, collect())
            ->contains(fn ($record) => ($record->data[$key] ?? null) !== $target);
        if ($phase === 2) {
            $classification = $data('classification');
            if (($classification['decision'] ?? null) !== 'Instaurada' || ($classification['modality'] ?? 'Pendente') === 'Pendente') {
                $errors[] = 'Registre a instauração e a modalidade aplicável.';
            }
            if (!$records->has('registry')) {
                $errors[] = 'Registre a pesquisa registral e seu resultado.';
            }
            $notices = $records->get('notice', collect());
            if (($data('notice_review')['assessment'] ?? null) === 'Cumpridas' && $notices->isEmpty()) {
                $errors[] = 'Registre os destinatários e as notificações.';
            }
            if ($notices->contains(fn ($r) => $r->data['outcome'] === 'Pendente'
                || (in_array($r->data['outcome'], ['Impugnação', 'Manifestação'], true) && empty($r->data['resolution']))
                || ($r->data['outcome'] === 'Sem manifestação' && $r->data['due_on'] >= now('America/Sao_Paulo')->toDateString())
                || !$evidence->contains($r->id))) {
                $errors[] = 'Resolva notificações ou manifestações pendentes, confira os prazos e anexe seus comprovantes.';
            }
        }
        if ($phase === 3 && (!$records->has('lot') || !$records->has('household'))) {
            $errors[] = 'Registre o levantamento de lotes e o cadastro social.';
        }
        if ($phase === 4 && $pending('review', 'outcome', 'Validada')) {
            $errors[] = 'Valide as respostas às exigências de saneamento.';
        }
        if ($phase === 5 && (($data('approval')['decision'] ?? null) !== 'Aprovado'
            || ($data('approval')['project_revision'] ?? null) !== ($data('project')['revision'] ?? null))) {
            $errors[] = 'Registre a aprovação formal para a última versão do projeto.';
        }
        if ($phase === 7) {
            $lots = $records->get('lot', collect())->pluck('id')->map(fn ($id) => (int) $id)->sort()->values()->all();
            $titles = $records->get('title', collect())->map(fn ($r) => (int) $r->data['lot_id'])->unique()->sort()->values()->all();
            if (($data('filing')['outcome'] ?? null) !== 'Registrado' || $pending('return_note', 'outcome', 'Validada') || $lots !== $titles) {
                $errors[] = 'Confirme o registro, resolva as notas devolutivas e vincule a titulação de todos os lotes do escopo.';
            }
        }
        return $errors;
    }
}
