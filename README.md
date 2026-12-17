# Workinhoo API

API backend do projeto Workinhoo, construída com Laravel 12 e PHP 8.4, utilizando PostgreSQL como banco de dados.

## Requisitos

- [Docker](https://www.docker.com/get-started) e [Docker Compose](https://docs.docker.com/compose/install/)

## Configuração do ambiente

1. Clone o repositório e acesse o diretório do projeto.

2. Copie o arquivo de variáveis de ambiente:

```bash
cp .env.example .env
```

3. Ajuste as variáveis do banco de dados no `.env`:

```env
DB_CONNECTION=pgsql
DB_HOST=workinhoo_db
DB_PORT=5432
DB_DATABASE=workinhoo_api
DB_USERNAME=workinhoo
DB_PASSWORD=secret
```

> **Atenção:** o `DB_HOST` deve ser `workinhoo_db` ou o nome do serviço no Docker Compose, não `127.0.0.1`.

4. Adicionar as credenciais do servidor de email de desenvolvimento no `.env`:

```
MAIL_MAILER=
MAIL_SCHEME=
MAIL_HOST=
MAIL_PORT=
MAIL_USERNAME=
MAIL_PASSWORD=
MAIL_FROM_ADDRESS=
MAIL_FROM_NAME="
```

OBS: É preciso rodar o comando `php artisan queue:work` para enviar os emails.
Faça isso dentro do container da aplicação `workinhoo_api` (seção seguinte).


## Subindo o projeto

```bash
docker compose up -d --build
```

Isso irá:
- Construir a imagem da aplicação (PHP 8.4-FPM)
- Subir o Nginx na porta **8000**
- Subir o PostgreSQL 16
- Gerar automaticamente a `APP_KEY` quando ela estiver vazia
- Executar automaticamente as migrations na inicialização

A API estará disponível em: `http://localhost:8000`

## Catálogo de cidades do cadastro

O cadastro de prestador consulta `GET /api/cidades?uf=AL`. Após preparar o banco e semear os estados, importe as cidades de Alagoas pelo comando existente:

```bash
php artisan app:carga-cidades --uf=AL
```

Com Docker, use `docker compose exec app php artisan app:carga-cidades --uf=AL`. A importação consulta o endpoint configurado em `IBGE_CIDADES_POR_UF_ENDPOINT` e registra que a UF já foi carregada. As migrations e o seeder de estados, sozinhos, não preenchem as cidades; sem essa carga, a consulta retorna uma lista vazia.

## Busca e perfil público

- `GET /api/prestadores`: lista paginada, com 12 prestadores por página. Aceita `q` (nome ou especialidade), `cidade_id`, `bairro_id`, `categoria_id`, `especialidade_id`, `cep`, `latitude`, `longitude` e `page`.
- `GET /api/prestadores`: lista paginada, com 12 prestadores por página. Aceita `q` (nome ou especialidade), `cidade_id`, `bairro_id`, `especialidade_id`, `cep`, `latitude`, `longitude` e `page`.
- `GET /api/prestadores/top-10?latitude=-23.5505&longitude=-46.6333`: array JSON com até 10 prestadores que atendem o bairro da localização atual do cliente, ordenados por média das avaliações (decrescente), quantidade de avaliações (decrescente) e ID (crescente). Quem não possui avaliações aparece depois dos avaliados. Exige as duas coordenadas e aceita `q`, `especialidade_id` e `cidade_id`; não aceita `cep`, `bairro_id` ou `page`. Não completa o ranking com prestadores de outros bairros.
- `GET /api/prestadores/{id}`: perfil com descrição, especialidades, área atendida, portfólio, avaliações e média das notas.
- `GET /api/prestadores/{id}/foto`: foto do perfil.
- `GET /api/prestadores/{id}/portfolio/{uuid}/midia`: mídia de um trabalho pertencente ao prestador.

As consultas são públicas. Quando há uma sessão autenticada, a busca comum, o top 10 e os destaques excluem o perfil profissional da própria conta antes da paginação e dos limites de resultados. O perfil individual continua acessível. E-mail, telefone, senha e caminhos internos de arquivos não fazem parte das respostas. O filtro de bairro inclui os prestadores que atendem o bairro escolhido e os que atendem toda a mesma cidade.

### Filtros de localização

Use um modo de localização por consulta: `bairro_id`, `cep` ou o par `latitude`/`longitude`. Todos podem ser combinados com nome e especialidade. Se `cidade_id` também for enviado, deve corresponder à cidade resolvida. A busca comum mantém a paginação e a ordem por ID; coordenadas identificam a área atendida, sem ordenar por distância até a residência do prestador.

```text
GET /api/prestadores?bairro_id=123
GET /api/prestadores?cep=01001-000
GET /api/prestadores?latitude=-23.5505&longitude=-46.6333&especialidade_id=1
GET /api/prestadores/top-10?latitude=-23.5505&longitude=-46.6333
```

- **CEP:** aceita oito dígitos com ou sem hífen. O [ViaCEP](https://viacep.com.br/) informa o código IBGE da cidade e o bairro. CEP geral sem bairro busca na cidade inteira. Bairro informado pelo serviço precisa estar ativo e cadastrado nessa cidade; não há ampliação silenciosa para toda a cidade quando o bairro é desconhecido.
- **Localização atual:** o cliente deve solicitar permissão de localização no navegador e enviar as coordenadas obtidas. Latitude deve estar entre -90 e 90 e longitude entre -180 e 180. A API usa geocodificação reversa para identificar cidade, UF e bairro, incluindo nomes sem acentos na correspondência com o cadastro. Não utiliza o centroide do bairro como prova de que o cliente está nele.
- **Falhas:** filtros incompatíveis, CEP inexistente ou localização sem cidade/bairro ativo cadastrado retornam `422`; indisponibilidade, timeout (5 segundos), resposta inválida ou geocodificador não configurado retornam `503`. Os erros nunca retornam uma lista sem filtro.

### Configuração da geocodificação

`VIACEP_URL` usa `https://viacep.com.br/ws` por padrão. Para habilitar coordenadas e top 10, configure `GEOCODIFICACAO_REVERSE_URL` com o endpoint `/reverse` de uma instância própria ou contratada compatível com [Nominatim](https://nominatim.org/release-docs/latest/api/Reverse/). A resposta `jsonv2` deve fornecer `address.country_code`, `address.ISO3166-2-lvl4` (por exemplo, `BR-SP`), município (`city`, `town`, `village` ou `municipality`) e bairro (`suburb`, `quarter`, `neighbourhood` ou `city_district`). O bairro deve existir no cadastro importado do Workinhoo.

Não há servidor público de geocodificação configurado por padrão. A permissão do navegador é responsabilidade do cliente; a API recebe coordenadas explicitamente e as envia ao geocodificador configurado. Cumpra as condições e atribuição do seu provedor. O servidor público do OpenStreetMap possui [política própria](https://operations.osmfoundation.org/policies/nominatim/), incluindo máximo global de uma requisição por segundo por aplicação, identificação e atribuição; não deve ser configurado como substituição direta sem os controles exigidos por essa política.

## Backend da página inicial do cliente

| Ação | Endpoint | Autenticação |
|---|---|---|
| Tornar a conta atual prestadora | `POST /api/prestadores` | Sessão Sanctum |
| Listar as próprias solicitações | `GET /api/orcamentos/minhas-solicitacoes` | Sessão Sanctum |
| Consultar categorias e suas especialidades | `GET /api/categorias-servicos` | Público |
| Consultar especialidades de uma categoria | `GET /api/especialidades?categoria_id=1` | Público |
| Buscar prestadores por categoria | `GET /api/prestadores?categoria_id=1` | Público |
| Consultar prestadores em destaque | `GET /api/prestadores/destaques` | Público |

O frontend ainda precisa consumir esses endpoints; esta implementação não cria nem altera telas. Os endpoints autenticados usam o usuário da sessão, sem parâmetro para escolher outra conta. A SPA deve obter o cookie CSRF em `/sanctum/csrf-cookie` antes das escritas, como já faz no login e no cadastro.

### Tornar-se prestador

`POST /api/prestadores` recebe diretamente os dados profissionais, no mesmo formato do bloco `prestador` do cadastro:

```json
{
  "descricao": "Instalações e reparos elétricos residenciais",
  "instagram": "@profissional",
  "cidade_id": 1,
  "atende_cidade_toda": false,
  "latitude": -9.6498,
  "longitude": -35.7089,
  "especialidades": { "4": ["Instalações", "Reparos"] },
  "bairros": [1, 2]
}
```

Os IDs do exemplo precisam existir no banco. É obrigatória ao menos uma especialidade; as chaves de `especialidades` são os IDs e os valores são arrays de subcategorias (podem ser vazios). Bairros devem estar ativos e pertencer à cidade informada; são obrigatórios quando `atende_cidade_toda=false` e ignorados quando ela é `true`. Coordenadas são opcionais, mas devem vir em par e respeitar os intervalos geográficos. Descrição aceita até 5.000 caracteres, Instagram até 100 e cada subcategoria até 120.

Retorna `201` com o resumo público do prestador. A conta mantém ID, UUID, credenciais, foto e solicitações anteriores; `GET /api/auth/me` passa a informar `is_prestador=true`. O cliente precisa atualizar o estado de autenticação após a conversão. Retorna `401` sem sessão, `409` se a conta já possui perfil de prestador e `422` para dados inválidos. A criação do perfil e a atualização da conta são atômicas, com bloqueio da linha do usuário para impedir duplicação concorrente.

### Minhas solicitações

`GET /api/orcamentos/minhas-solicitacoes` retorna `data`, `links` e `meta`, com 12 itens por página, ordenados por `created_at` decrescente e ID decrescente. Aceita `page` e `status`. Retorna lista vazia quando o usuário não tem solicitações e nunca inclui solicitações de outros clientes.

Cada item contém `id`, `descricao`, `valor` (string decimal com duas casas ou `null`), `observacao_prestador`, datas, `status`, `status_rotulo`, prestador (`id`, `uuid`, `nome`, `foto_url`), especialidade (`id`, `nome`) e acordo (`id`, `finalizado`, ou `null`). Contato, e-mail, credenciais e caminhos de arquivos não são expostos.

| `status` | Significado |
|---|---|
| `aguardando_resposta` | Sem decisão, valor ou observação do prestador |
| `respondida` | Há valor ou observação e o cliente ainda não decidiu |
| `aceita` | Orçamento aceito, sem serviço concluído |
| `recusada` | Orçamento recusado, sem serviço concluído |
| `concluida` | Existe acordo finalizado; tem prioridade sobre os demais estados |

Exemplo: `GET /api/orcamentos/minhas-solicitacoes?status=respondida&page=1`. Status e paginação inválidos retornam `422`. Não há parâmetro de usuário para consultar outra conta.

### Categorias de serviços

`GET /api/categorias-servicos` retorna um array de objetos com `id`, `nome`, `slug`, `qtd_especialidades`, `qtd_prestadores` e `especialidades` (array de `id`/`nome`). As contagens vêm do banco: um prestador com várias especialidades na mesma categoria conta uma única vez. Categorias sem especialidades ou prestadores permanecem no catálogo com contagem zero. O catálogo padrão tem os dez grupos exibidos na home; as quantidades fictícias do frontend não são usadas.

`categoria_id` pode ser combinado com localização e texto na busca comum, no top 10 por bairro e nos destaques. Se `especialidade_id` também for enviado, a especialidade deve pertencer à categoria. IDs inexistentes ou incompatíveis retornam `422`. `GET /api/especialidades` mantém o contrato anterior e permite `categoria_id` opcional.

### Destaques

`GET /api/prestadores/destaques` retorna um array com até dez prestadores que possuem avaliações ou serviços concluídos. Ordena por média das avaliações decrescente (sem avaliações por último), quantidade de serviços concluídos decrescente, quantidade de avaliações decrescente e ID crescente. Não inclui perfis sem histórico nem completa com dados fictícios. Cada resumo inclui `qtd_servicos_concluidos`; o mesmo campo é disponibilizado nas buscas comum e top 10.

Um serviço concluído é uma solicitação com acordo `finalizado=true`. A contagem considera solicitações distintas, mesmo que um banco legado tenha vários acordos para a mesma solicitação. O endpoint aceita os filtros da busca comum, incluindo categoria, especialidade e localização; não aceita `page`. Não exige GPS para a lista global. Já `/api/prestadores/top-10` mantém a exigência das coordenadas do cliente e seu ranking por avaliações no bairro.

### Atualização do banco

```bash
php artisan migrate --force
```

A migration de categorias cria os dez grupos e classifica as especialidades conhecidas já cadastradas, preservando seus IDs e os vínculos existentes. Especialidades personalizadas desconhecidas continuam com `categoria_id=null`. Para completar o catálogo padrão em uma instalação nova ou parcialmente semeada, execute `php artisan db:seed --class=EspecialidadeSeeder`; repetir esse seeder não duplica especialidades nem categorias e preserva classificações existentes. A segunda migration amplia a coluna `prestadores.longitude` para comportar o intervalo válido até ±180.

Se o ambiente usa cache de rotas ou configuração, limpe os caches ao atualizar (`php artisan route:clear` e `php artisan config:clear`) antes de recriá-los com os comandos normais de implantação.

### Storage S3/Supabase

O armazenamento local é mantido para desenvolvimento e testes. Para a Vercel, configure o adaptador S3 e use um bucket privado do Supabase Storage:

```dotenv
FILESYSTEM_DISK=s3
AWS_ACCESS_KEY_ID=chave-s3-do-supabase
AWS_SECRET_ACCESS_KEY=segredo-s3-do-supabase
AWS_DEFAULT_REGION=regiao-informada-pelo-supabase
AWS_BUCKET=nome-do-bucket
AWS_ENDPOINT=https://project-ref.storage.supabase.co/storage/v1/s3
AWS_USE_PATH_STYLE_ENDPOINT=true
```

Os discos `avatars`, `portfolios`, `avaliacoes` e os anexos de orçamento usam o mesmo bucket. Os três primeiros recebem prefixos próprios; os anexos preservam o caminho `orcamentos/` já usado pela aplicação. Em produção, mantenha o bucket privado: a API continua controlando a autorização e transmitindo os arquivos pelas rotas autenticadas.

Falhas de gravação retornam `503`. Nos logs da Vercel, procure `storage_falha_escrita`: esse registro vai diretamente para `stderr`, mesmo quando `LOG_CHANNEL` aponta para arquivo ou desativa os logs padrão. Ele informa os códigos de erro do S3/HTTP/cURL, endpoint, região, bucket e presença das credenciais, sem registrar suas chaves, assinaturas ou mensagens brutas do SDK.

## Comandos úteis

### Executar comandos Artisan

```bash
docker compose exec app php artisan <comando>
```

Para gerar a chave antes de subir a aplicação, execute:

```bash
docker compose run --rm --no-deps app php artisan key:generate
```

### Executar testes

```bash
docker compose exec app php artisan test
```

### Acessar o shell do container

```bash
docker compose exec app sh
```

### Ver logs da aplicação

```bash
docker compose logs -f app
```

### Parar os containers

```bash
docker compose down
```

### Parar e remover volumes (apaga dados do banco)

```bash
docker compose down -v
```

## Estrutura Docker

| Arquivo/Diretório | Descrição |
|---|---|
| `Dockerfile` | Imagem multi-stage: instala dependências Composer e configura PHP 8.4-FPM |
| `docker-compose.yml` | Orquestra os serviços `app`, `nginx` e `db` |
| `docker/nginx/default.conf` | Configuração do Nginx como proxy reverso para o PHP-FPM |
| `docker/php/php.ini` | Configurações customizadas do PHP |
| `docker/php/opcache.ini` | Configurações do OPcache |
| `docker/entrypoint.sh` | Script de inicialização: instala dependências, gera `APP_KEY` e roda migrations |

## Serviços

| Serviço | Container | Porta |
|---|---|---|
| PHP-FPM (app) | `workinhoo_api` | 9000 (interno) |
| Nginx | `workinhoo_nginx` | 8000 |
| PostgreSQL 16 | `workinhoo_db` | 5432 (interno) |


## Para validar o projeto antes de subir um novo commit
Rode os comandos:

1. ``` ./vendor/bin/pint ```
2. ``` ./vendor/bin/pest  ```
3. ``` ./vendor/bin/phpstan analyse --memory-limit=512M --error-format=github```

## Integração das telas autenticadas

O frontend real usa `VITE_API_SIMULADA=false` e `VITE_API_URL=http://localhost:8000/`. Configure na API `APP_URL=http://localhost:8000`, `FRONTEND_URL=http://localhost:5173` e inclua o host/porta do frontend em `SANCTUM_STATEFUL_DOMAINS`. Use o mesmo hostname nos dois projetos (`localhost` nos dois, por exemplo), pois a autenticação depende de cookies e CSRF. Após atualizar o código, execute `php artisan migrate --force` e limpe os caches de rotas/configuração existentes.

As migrations adicionam configurações do perfil profissional e preços, metadados do portfólio, dados e estados das solicitações, avaliações por serviço e notificações persistidas. Preservam os registros e vínculos anteriores.

- Conta e perfil: `GET /api/perfil/resumo`, `GET /api/perfil/prestador`, `PUT /api/perfil/usuario`, `PUT /api/perfil/email`, `POST /api/perfil/foto`, `PUT /api/perfil/senha`, `PUT /api/perfil/prestador`, `PUT /api/perfil/prestador/servicos`, `DELETE /api/perfil`.
- Solicitações: `GET /api/orcamentos?papel=contratador|prestador`, `GET /api/orcamentos/{id}`, `POST /api/orcamentos/nova-solicitacao`, `POST /api/orcamentos/nova-resposta`, `POST /api/orcamentos/aceitar/{id}`, `PUT /api/orcamentos/recusar/{id}`, `PUT /api/orcamentos/cancelar/{id}`, `POST /api/orcamentos/finalizar/{id}`. Sem `papel`, a listagem inclui solicitações enviadas e recebidas pela conta autenticada. As respostas usam o objeto completo da solicitação; `acordoId` e `reciboId` são IDs próprios dessas entidades.
- O contratador aceita ou recusa após a resposta e pode cancelar antes da decisão. Somente o prestador responsável conclui o serviço. Aceite/finalização repetidos não criam novos acordos/recibos. Contatos e `GET /api/orcamentos/redirect/{id}?formato=json` são liberados após aceite; o formato JSON retorna `{url}`.
- Avaliações: `POST /api/avaliacoes` recebe `solicitacao_id`, `nota`, `texto`, `tags`; `GET /api/avaliacoes/recebidas?como=contratador|prestador`; `GET /api/prestadores/{id}/avaliacao-pendente`. Cada participante pode avaliar uma vez após conclusão. A rota legada `POST /api/prestadores/{id}/avaliacoes` segue as mesmas regras, aceita `solicitacao_id` opcional e mantém suporte a mídias.
- Notificações: `GET /api/notificacoes`, `PUT /api/notificacoes/lidas` com `{ids: [...]}`; somente a própria conta pode consultar e marcar suas notificações.
- Portfólios usam UUID e o campo multipart `midia`. A troca pode usar `POST /api/portfolios/{uuid}/foto` com `_method=PATCH`; `DELETE` nessa URL remove somente a mídia. URLs de fotos, portfólios e avaliações usam rotas de leitura controladas; anexos de solicitações exigem participação.

`GET /api/bairros/proximo?latitude=...&longitude=...` e busca por coordenadas dependem de `GEOCODIFICACAO_REVERSE_URL`. Configure uma instância própria/contratada compatível com Nominatim; sem ela a API responde `503`, permitindo seleção manual de cidade/bairro. O catálogo precisa ser carregado pelos comandos documentados acima. E-mails dependem da configuração do mailer e, com fila assíncrona, de um worker em execução.
