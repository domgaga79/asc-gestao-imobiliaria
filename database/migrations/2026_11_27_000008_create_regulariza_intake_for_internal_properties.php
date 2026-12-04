<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $untrackedProperties = DB::table('properties')
            ->where('purpose', 'interno')
            ->whereNotIn('id', DB::table('cases')->select('property_id'))
            ->orderBy('id')->get(['id', 'title', 'person_id']);
        if ($untrackedProperties->isEmpty()) {
            return;
        }

        $assigneeId = DB::table('users')->where('active', true)->whereIn('role', ['admin', 'atendimento'])
            ->orderByRaw("CASE role WHEN 'admin' THEN 0 ELSE 1 END")->orderBy('id')->value('id');
        if (!$assigneeId) {
            throw new RuntimeException('Não há uma conta ativa de Administração ou Atendimento para atribuir a triagem dos imóveis internos.');
        }

        $now = now();
        foreach ($untrackedProperties as $property) {
            $caseId = DB::table('cases')->insertGetId([
                'title' => $property->title, 'person_id' => $property->person_id,
                'property_id' => $property->id, 'procedure' => 'revisar', 'legaliza_case_id' => null,
                'assignee_id' => $assigneeId, 'status' => 'new',
                'notes' => 'Triagem criada pela atualização do sistema para imóvel já classificado como Cadastro interno — regularização. Classifique como Regularização imobiliária ou REURB.',
                'created_at' => $now, 'updated_at' => $now,
            ]);
            DB::table('events')->insert([
                'user_id' => $assigneeId, 'module' => 'cases', 'record_id' => $caseId,
                'description' => 'Triagem criada pela atualização para imóvel de cadastro interno; classificação pendente.',
                'created_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        // Triagens geradas passam a ser registros de trabalho e não são apagadas no rollback.
    }
};
