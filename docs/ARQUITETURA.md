# Arquitetura ASC — Gestão Imobiliária e Legaliza

MVP Laravel 12 para gestão de imóveis, corretores, oportunidades e regularização fundiária. Projetado para hospedagem compartilhada cPanel, com a aplicação Laravel fora da raiz pública.

```mermaid
flowchart LR
  U[Equipe e clientes] --> W[Rotas web e autenticação]
  W --> C[Controllers Laravel]
  C --> CRM[CRM e distribuição de leads]
  C --> L[Legaliza e workflow]
  CRM --> M[Modelos Eloquent]
  L --> M
  M --> B[(MySQL ou MariaDB)]
  C --> V[Views Blade]
```

| Componente | Responsabilidade |
|---|---|
| [routes/web.php](../routes/web.php) | Rotas do sistema |
| [Workspace](../app/Http/Controllers/Workspace.php) | Operações do espaço de trabalho |
| [LeadDistributor](../app/Crm/LeadDistributor.php) | Distribuição de leads |
| [LegalizaController](../app/Http/Controllers/LegalizaController.php) | Fluxos de regularização |
| [Workflow](../app/Legaliza/Workflow.php) | Regras de etapas Legaliza |
| [EnsureLegalizaAccess](../app/Http/Middleware/EnsureLegalizaAccess.php) | Controle de acesso Legaliza |
| [database](../database/) | Migrações |
| [tests](../tests/) | Testes de homologação |

## Desenvolvimento

Consulte [instalação e testes](../README.md). Em clone isolado com PHP, Composer, Python 3 e curl, execute:

```bash
composer install
bash tests/run-smoke.sh
```

O padrão descrito é SQLite temporário. Para MariaDB, configure apenas banco descartável e variáveis de teste conforme o README. O [CI aprovado](https://github.com/domgaga79/asc-gestao-imobiliaria/actions/runs/50426102839) inclui testes e pacote cPanel.

## Decisões e limites

- Blade permite renderização no servidor sem necessidade de serviço Node permanente.
- Legaliza modela o fluxo de regularização, não certifica a conformidade jurídica de um caso real.
- Não confundir ASC com SAC: o segundo possui arquitetura de tenancy própria.
- Acesso por perfil, documentos, distribuição de leads e fluxo jurídico exigem homologação com dados fictícios, além de backup e configuração privada de ambiente.
