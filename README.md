# Aksanti Investimentos

Site institucional reconstruído com o tema, a composição, os recursos visuais e as animações da página actual de [aksanti.xyz](https://aksanti.xyz/). O conteúdo institucional toma como referência a apresentação da empresa de 2026. A área pública de notícias, projectos, métricas, clientes e vagas é gerida pelo painel administrativo.

## Organização

```text
assets/
  css/                         Ajustes das áreas geridas e estilos do painel
  images/                      Identidade visual e imagens do site actual
  js/                          Comportamento das áreas públicas e administração
  theme/                       CSS, fontes e JavaScript locais do tema Vamtam/Beaver Builder/Slider
backend/
  config/environments/         Configuração separada para update e production
  database/schema.sql          Esquema inicial e dados de referência do PDF 2026
  scripts/create_admin.php     Criação segura de contas administrativas
  src/Database/                Ligação PDO ao PostgreSQL
  src/Http/                    API JSON e validação dos pedidos
  src/Repositories/            Consultas à base de dados
  src/Security/                Sessão, autenticação e protecção CSRF
  src/Services/                Regras de publicação
frontend/views/                Páginas, componentes e estrutura do painel
uploads/{update,production}/   Ficheiros separados por ambiente
index.php                      Front controller e rotas públicas
```

## Ambientes

O mesmo código corre em dois ambientes independentes. Cada domínio ou virtual host define o seu próprio `APP_ENV` e credenciais PostgreSQL:

- `update`: ambiente de actualização e revisão, ligado à base `aksanti_update`.
- `production`: ambiente público, ligado à base `aksanti_production`, com SSL PostgreSQL obrigatório por omissão.

Exemplo de configuração Apache para o ambiente de actualização:

```apache
SetEnv APP_ENV update
SetEnv UPDATE_DB_HOST 127.0.0.1
SetEnv UPDATE_DB_PORT 5432
SetEnv UPDATE_DB_NAME aksanti_update
SetEnv UPDATE_DB_USER aksanti_update
SetEnv UPDATE_DB_PASSWORD defina-um-segredo-forte
SetEnv UPDATE_DB_SSLMODE prefer
```

No virtual host de produção, use `SetEnv APP_ENV production` e defina `PRODUCTION_DB_HOST`, `PRODUCTION_DB_PORT`, `PRODUCTION_DB_NAME`, `PRODUCTION_DB_USER`, `PRODUCTION_DB_PASSWORD` e `PRODUCTION_DB_SSLMODE=require`. Não use a mesma base de dados nem o mesmo utilizador nos dois ambientes. As imagens carregadas pela administração também são separadas em `uploads/update/` e `uploads/production/`.

Para desenvolvimento local pode copiar `backend/config/local.php.example` para `backend/config/local.php` e preencher apenas o ambiente que estiver a usar. Esse ficheiro é ignorado pelo Git e sobrepõe a configuração do ambiente; não o inclua numa publicação.

## Tradução automática de publicações e vagas

Os campos em português de notícias, projectos e vagas são traduzidos para inglês e francês pelo DeepL enquanto o conteúdo é editado. A chave deve ser definida no servidor como `DEEPL_API_KEY` ou no bloco `translation.api_key` de `backend/config/local.php`; nunca a coloque em ficheiros servidos ao navegador nem a submeta ao Git. O endpoint gratuito é usado por omissão. Sem uma chave válida, é possível guardar rascunhos, mas a publicação fica bloqueada até as duas traduções estarem prontas.

## Instalação local no XAMPP

1. Inicie o Apache no XAMPP e o serviço PostgreSQL instalado no computador. O XAMPP não inicia o PostgreSQL.
2. Confirme que o PHP do XAMPP tem `pdo_pgsql` activo. Nesta máquina a extensão está disponível.
3. Crie uma base PostgreSQL de actualização e uma conta própria. Exemplo no `psql`:

   ```sql
   CREATE ROLE aksanti_update LOGIN PASSWORD 'defina-um-segredo-forte';
   CREATE DATABASE aksanti_update OWNER aksanti_update;
   ```

4. Copie `backend/config/local.php.example` para `backend/config/local.php`, configure a secção `update` e deixe `APP_ENV=update` no Apache.
5. Importe `backend/database/schema.sql` na base `aksanti_update`:

   ```powershell
   psql -h 127.0.0.1 -U aksanti_update -d aksanti_update -f .\backend\database\schema.sql
   ```

6. Crie a primeira conta administrativa na mesma configuração de ambiente:

   ```powershell
   & 'C:\xampp\php\php.exe' '.\backend\scripts\create_admin.php'
   ```

   O comando pede nome, e-mail e palavra-passe com pelo menos 12 caracteres.
7. Abra `http://localhost/Aksantii/` e `http://localhost/Aksantii/admin`.

Para preparar produção, crie uma conta e base de dados exclusivas, configure o virtual host de produção, importe o mesmo esquema nessa base e crie uma conta administrativa enquanto `APP_ENV=production`. Os dados de conteúdo dos ambientes não são copiados automaticamente.

## Gestão do site

Em `/admin`, uma conta autenticada pode:

- criar, editar, publicar, retirar e eliminar notícias e lançamentos de projectos, com imagem de capa;
- criar e administrar vagas, prazos, candidaturas, rascunhos e encerramentos;
- alterar os valores e rótulos das quatro métricas apresentadas na página inicial;
- adicionar, editar, ordenar, ocultar e remover clientes e respectivos logótipos.

O esquema inicial usa as métricas 3 sectores, 4 clientes, 6 projectos e 3 especialistas, e lista os quatro clientes constantes da apresentação institucional. O nome do Instituto Superior Politécnico Sol Nascente aparece sem logótipo carregado; pode ser actualizado pela administração. As imagens submetidas aceitam JPG, PNG ou WebP até 6 MB.

Para criar outra conta administrativa, execute `backend/scripts/create_admin.php` no ambiente pretendido. O servidor Apache deve permitir `AllowOverride All` para aplicar as regras de `/.htaccess`; a pasta `backend/` não é servida directamente e uploads não permitem executar código.

## Publicacoes com imagem e pedidos de demonstracao

- Noticias e projectos usam a imagem de capa do editor. As vagas tambem aceitam uma imagem JPG, PNG ou WebP ate 6 MB; as capas ficam em `uploads/update/` ou `uploads/production/`, conforme o ambiente.
- As candidaturas a vagas são enviadas para `geral@aksanti.xyz`; o transporte SMTP do ambiente precisa de estar configurado para que a entrega seja confirmada.
- Ao editar um projecto, active a opcao de pedidos de demonstracao para mostrar o formulario na pagina desse projecto. O formulario aceita empresa ou pessoa singular e regista o pedido na tabela `demo_requests` antes de tentar enviar o e-mail para `geral@aksanti.xyz`.
- A migracao `backend/database/migrations/20261125_publication_media_demo_requests.sql` foi aplicada a base do ambiente de actualizacao. A base de producao deve receber a mesma migracao quando a nova versao for preparada para lancamento.
- O envio tenta primeiro o SMTP configurado. Para SMTP, acrescente a secao `mail` a `backend/config/local.php` (fora do Git) com `host`, `port`, `encryption`, `username`, `password` e `from`. Tambem sao aceites as variaveis `MAIL_HOST`, `MAIL_PORT`, `MAIL_ENCRYPTION`, `MAIL_USERNAME`, `MAIL_PASSWORD` e `MAIL_FROM`. Se o SMTP estiver vazio, o backend usa `mail()` do PHP; esse transporte precisa estar configurado no servidor. Quando o envio falha, o pedido continua guardado e o formulario informa que a equipa nao foi notificada.
