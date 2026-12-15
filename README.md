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
- Executar automaticamente as migrations na inicialização

A API estará disponível em: `http://localhost:8000`

## Busca e perfil público

- `GET /api/prestadores`: lista paginada, com 12 prestadores por página. Aceita `q` (nome ou especialidade), `cidade_id`, `bairro_id`, `especialidade_id`, `cep`, `latitude`, `longitude` e `page`.
- `GET /api/prestadores/top-10?latitude=-23.5505&longitude=-46.6333`: array JSON com até 10 prestadores que atendem o bairro da localização atual do cliente, ordenados por média das avaliações (decrescente), quantidade de avaliações (decrescente) e ID (crescente). Quem não possui avaliações aparece depois dos avaliados. Exige as duas coordenadas e aceita `q`, `especialidade_id` e `cidade_id`; não aceita `cep`, `bairro_id` ou `page`. Não completa o ranking com prestadores de outros bairros.
- `GET /api/prestadores/{id}`: perfil com descrição, especialidades, área atendida, portfólio, avaliações e média das notas.
- `GET /api/prestadores/{id}/foto`: foto do perfil.
- `GET /api/prestadores/{id}/portfolio/{uuid}/midia`: mídia de um trabalho pertencente ao prestador.

As consultas são públicas. E-mail, telefone, senha e caminhos internos de arquivos não fazem parte das respostas. O filtro de bairro inclui os prestadores que atendem o bairro escolhido e os que atendem toda a mesma cidade.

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

## Comandos úteis

### Executar comandos Artisan

```bash
docker compose exec app php artisan <comando>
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
