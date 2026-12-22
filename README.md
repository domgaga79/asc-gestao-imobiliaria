# ASC Imobiliária · Gestão e Regulariza

[Arquitetura e ambiente de homologação](docs/ARQUITETURA.md)

MVP de homologação Bacuri Digital para hospedagem compartilhada cPanel. Aplicação Laravel 12 com Blade e MariaDB/MySQL, via PDO. O ZIP inclui o código, dependências Composer travadas, migração, testes e configuração de CI.

[Visitar a vitrine pública da ASC](https://asc.bacuridigital.com/) · A vitrine apresenta os imóveis e serviços da imobiliária.

## Capturas de tela

| Painel de gestão | Site público |
|---|---|
| ![Painel ASC](docs/screenshots/painel-asc.png) | ![Página pública ASC](docs/screenshots/site-publico-asc.png) |

As capturas ilustram telas do sistema e da presença pública da ASC.

### Galeria de homologação — 19/12/2026

Capturas reais do navegador em banco MariaDB descartável, com imóveis, pessoas, oportunidades e processos fictícios. [Execução aprovada](https://github.com/domgaga79/asc-gestao-imobiliaria/actions/runs/50489377639) · [Reproduzir capturas via GitHub Actions](https://github.com/domgaga79/asc-gestao-imobiliaria/actions/workflows/gallery.yml).

| Visão geral | Imóveis |
|---|---|
| ![Painel e funil comercial](docs/screenshots/dashboard.jpg) | ![Carteira de imóveis](docs/screenshots/imoveis.jpg) |

| CRM e oportunidades | Captações |
|---|---|
| ![Oportunidades](docs/screenshots/crm.jpg) | ![Captações](docs/screenshots/captacoes.jpg) |

| Regulariza | Legaliza |
|---|---|
| ![Atendimentos de regularização](docs/screenshots/regulariza.jpg) | ![Processos Legaliza](docs/screenshots/legaliza.jpg) |

**Legaliza — nove etapas do processo e documentação**

![Etapas do Legaliza em um núcleo fictício](docs/screenshots/legaliza-etapas.jpg)

As imagens não são capturas de uma base de produção.

## O que está implementado

- Painel com indicadores, funil comercial e listas filtradas.
- Equipe com administrador, atendimento, corretor e cliente. O cliente vê somente o status dos próprios procedimentos vinculados à sua pessoa; o corretor tem escopo da própria carteira.
- Recuperação de senha por e-mail, senha mínima de 8 caracteres e controle para mostrar/ocultar senha ao criá-la.
- Pessoas, imóveis com área em m², inscrição municipal interna e anexos privados (PDF e imagens), oportunidades, retornos, visitas e propostas. Fechamento transacional de imóvel disponível com proposta aceita.
- Distribuição de novas oportunidades e captações por rodízio entre corretores ativos, com cursor separado por fluxo e evento de auditoria. O responsável pode ser escolhido manualmente; sem corretor ativo, o lead fica provisoriamente com quem o cadastrou para não ser perdido.
- Captação com origem, responsável, próxima ação, histórico, conversão vinculada a imóvel existente e radar consultado no painel com filtros salvos de região e finalidade.
- Regulariza com Prefeitura, Cartório, Receita Federal e Engenharia, pendências paralelas, prazos, protocolos e anexos privados com versões.
- Catálogo JSON paginado em `/catalogo`, com dados públicos de imóveis liberados e disponíveis.
- Histórico de criação, alterações de fase, atribuição e arquivos. As observações ficam no registro. Senhas e conteúdo de anexos não entram no histórico.
- Ajuda contextual nos formulários: guia rápido por módulo e explicações acessíveis nos campos, incluindo registros do Legaliza. O conteúdo é local, sem dependência de API ou custo por uso.
- Marca ASC com logotipo vetorial compartilhado no painel, tela de login e área do cliente.

## Instalar em homologação no cPanel

1. Confirme PHP 8.2 ou superior e extensões requeridas pelo Laravel, além de PDO MySQL, Fileinfo e Mbstring. Use uma versão de PHP com suporte de segurança do provedor. Crie um subdomínio HTTPS e um banco InnoDB com usuário próprio.
2. Extraia o ZIP em diretório privado da conta e aponte a raiz do subdomínio para o diretório `public/` desse projeto. Configure o PHP do subdomínio e confirme que a versão de terminal corresponde à versão web. Mantenha somente `public/` exposto. Garanta escrita para o usuário do PHP em `storage/` e `bootstrap/cache/`.
3. No Terminal/SSH da conta, no diretório do projeto, copie `.env.example` para `.env`. Preencha URL e credenciais MariaDB, mantenha `APP_DEBUG=false` e restrinja a leitura do arquivo. O ZIP já contém `vendor/`. Se partir do código-fonte, execute `composer install --no-dev --prefer-dist --optimize-autoloader` primeiro.
4. Execute com o binário PHP escolhido para a aplicação:

   ```sh
   php artisan key:generate
   php artisan migrate --force
   php artisan asc:admin administrador@seudominio.com.br
   php artisan optimize
   ```

   Informe uma senha forte no prompt. O pacote sai sem usuário instalado. Acesse `/entrar` e cadastre a equipe a partir de **Equipe**.
5. Configure o envio de e-mail no `.env` com os dados SMTP fornecidos pelo cPanel (host, porta, usuário, senha, remetente e esquema TLS). Rode `php artisan config:clear`. Sem SMTP válido, os links de recuperação não serão entregues. Teste `/up`, login, permissões, envio de um arquivo sintético e publicação de um imóvel de teste. Confira que `/.env`, `/composer.json` e `/storage/app/private/` não expõem conteúdo. Para anexos de até 10 MB, confirme `upload_max_filesize` de pelo menos `10M` e `post_max_size` acima de `10M`.
6. Antes de dados reais, configure backup protegido e externo do banco e de `storage/app/private`. Ensaie a restauração em ambiente separado. Preserve a chave da aplicação com acesso restrito. Na atualização, faça backup, mantenha a release anterior e execute migrações e o teste de acesso antes de liberar o tráfego. Homologação e produção precisam de bancos e segredos distintos.

## Desenvolver e testar

Com PHP, Composer, Python 3 e curl, execute `composer install` e `bash tests/run-smoke.sh`. O padrão é SQLite temporário. Para testar a mesma configuração de produção, defina `ASC_SMOKE_DB_CONNECTION=mysql` e aponte as variáveis DB para um banco de teste vazio. A suíte prepara dados sintéticos e passa pelas rotas HTTP. Apenas o banco SQLite temporário é descartado automaticamente.

Para uso manual local, configure `APP_ENV=local`, `APP_URL=http://127.0.0.1:8924` e `SESSION_SECURE_COOKIE=false` no seu arquivo local. Configure o banco, execute as etapas de inicialização e use `php -S 127.0.0.1:8924 -t public tests/router.php`.

## Critérios ainda em homologação

- Validar no plano real o PHP web/CLI, MariaDB/MySQL, limites de upload, permissões, HTTPS, backup/restauração, e comportamento concorrente no motor escolhido. O teste local usa SQLite e o workflow inclui um trabalho para MariaDB.
- Conferir com a ASC os papéis, transições comerciais e checklists por município. A agenda trabalha com horário de São Paulo e valida colisão de início no mesmo horário. A nova proposta guarda o original como registro separado. O radar é interno e aparece ao consultar o painel.
- Recebimento pela vitrine, carga inicial e automação de backup/cron entram após validar hospedagem e integração. A recuperação de senha está implementada e depende do SMTP configurado na hospedagem.
- Integrações Fisgar, mapa, radar externo, IPTU, avaliação, crédito e órgãos públicos dependem de fornecedor, cobertura, credenciais e autorização.

## Legaliza · módulo de regularização fundiária urbana

O módulo Legaliza organiza processos por núcleo. Contém nove etapas operacionais que abrangem as 15 atividades do roteiro ASC, com pré-diagnóstico e pós-REURB. Reutiliza autenticação, armazenamento privado e interface do painel. Os registros de Legaliza usam novas tabelas e funcionam ao lado dos casos do Regulariza já cadastrados.

| Etapa | Entrega disponível |
|---|---|
| Pré-diagnóstico | Núcleo, triagem, estimativas, polígono GeoJSON e anexos de vistoria |
| Requerimento | Legitimado, modalidade solicitada, protocolo e comprovante |
| Processamento | Instauração, REURB-S/REURB-E, pesquisa registral, notificações, AR/edital, prazos, manifestações e resolução de impugnações |
| Projeto | Lotes, confrontantes, cadastro social, matrícula de origem, planta/memorial em anexo, versões do projeto e ART/RRT |
| Saneamento | Exigências por setor, resposta, prazo, validação e termo de saneamento |
| Decisão | Autoridade, ato, evidência de publicidade e versão aprovada do projeto |
| CRF | Minuta de trabalho e registro separado de número, órgão, emissão e comprovante oficial |
| Registro e titulação | Dossiê TAR com anexos, protocolo de registro, notas devolutivas, resposta e matrícula definitiva por lote |
| Pós-REURB | Registro e comprovante de atualização cadastral municipal |

**Controle de acesso.** Administradores criam processos, registram atos e avançam etapas. O perfil Atendimento vê os processos atribuídos à própria conta e registra dados operacionais da fase ativa. Corretores ficam fora do módulo. As mesmas regras valem para anexos e exportações.

**Limites da homologação.** Os bloqueios são operacionais. O município-piloto precisa validar atribuições, regras de transição, prazos, hipóteses excepcionais e modelos oficiais. A visualização usa polígonos GeoJSON WGS84 importados, com prévia local. O módulo registra comprovantes e gera minutas internas. Envio de notificações, assinatura e emissão oficial, publicação de atos, RI Digital e integrações de cadastro/IPTU ocorrem externamente. O dossiê anexado usa a extensão Phar do PHP. As exportações JSON e GeoJSON continuam disponíveis independentemente do TAR.

### Atualizar a instalação ASC em cPanel

1. Faça backup da instalação privada, do banco e do armazenamento de anexos. Em homologação, extraia o ZIP em um diretório temporário privado. A instalação da ASC em `/home/bacuridi/asc-laravel` e a raiz pública `/home/bacuridi/asc.bacuridigital.com/sistema` são caminhos da implantação atual.
2. Mescle os diretórios `app`, `config`, `database`, `resources`, `routes` e `tests` do ZIP no diretório privado. Mantenha o `.env`, a chave, `storage`, `vendor` e o `index.php` público já configurado. Copie `public/asc.css` do ZIP para o diretório público `sistema` e também para a cópia privada em `asc-laravel/public`.
3. Na pasta privada, rode `php artisan config:clear`, `php artisan migrate --force` e `php artisan view:clear`. Abra **Legaliza** no painel administrativo. A migração é aditiva.
4. Para carregar o caso fictício, rode `php artisan legaliza:demo iuri@bacuridigital.com`, ou use o e-mail de outro administrador ativo. O comando cria `LEGALIZA-DEMO-001`, com dois lotes, duas famílias e 21 registros fictícios, incluindo comprovantes de amostra. É idempotente pelo código do processo. Use-o em homologação para manter a base de produção livre de demonstrações.
5. Rode `bash tests/run-smoke.sh` em ambiente de desenvolvimento/CI. A suíte executa o fluxo antigo e Legaliza com banco temporário. Para testar MariaDB, use um banco de teste exclusivo conforme descrito acima. As credenciais de teste do script são somente para a base de teste descartável.

### Acesso do cliente e recuperação de senha

Cadastre primeiro a pessoa, o imóvel e o caso em **Regulariza**. Depois, em **Equipe**, crie um usuário com perfil **Cliente** e vincule a pessoa correspondente. Após autenticar, a conta verá apenas o título, situação e data de atualização dos casos associados àquela pessoa; observações internas, tarefas, arquivos e dados de outros clientes não são mostrados. Para trocar uma senha esquecida, o cliente usa **Esqueceu a senha?** na tela de login. O envio depende de SMTP ativo no `.env`; não use credenciais SMTP em comandos compartilhados ou no repositório.

Senhas novas e redefinidas aceitam de 8 a 72 caracteres. Na criação/edição de conta, o botão **Mostrar** alterna a visibilidade somente no formulário atual. Arquivos PDF de imóveis são armazenados no disco privado e baixados pela rota autenticada.

Referências federais para validação com o município: [Lei nº 13.465/2017](https://www.planalto.gov.br/ccivil_03/_ato2015-2018/2017/lei/l13465.htm) e [Decreto nº 9.310/2018](https://www.planalto.gov.br/ccivil_03/_ato2015-2018/2018/decreto/d9310.htm).


<!-- BACURI-COPYRIGHT-BEGIN -->

## Direitos autorais e licenciamento

**Copyright (c) 2026 Bacuri Digital - Iuri Abreu Garcia.**

Todos os direitos reservados sobre o codigo
proprietario de titularidade de seus autores.

O uso comercial do codigo proprietario depende
de autorizacao expressa ou licenciamento.

Consulte [Direitos autorais](COPYRIGHT.md).

Licencas de terceiros e direitos anteriormente
concedidos permanecem respeitados.

**Contratacao e demonstracoes:**
https://bacuridigital.com

<!-- BACURI-COPYRIGHT-END -->
