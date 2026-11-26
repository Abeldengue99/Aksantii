<!doctype html>
<html lang="pt-AO">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#f7941d">
  <title>Administração | Aksanti Investimentos</title>
  <link rel="icon" href="<?= e(app_url('/assets/images/aksanti-favicon.svg?v=2')) ?>" type="image/svg+xml">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Open+Sans:300,400,500,600,700&amp;display=swap">
  <link rel="stylesheet" href="<?= e(app_url('/assets/css/site.css')) ?>">
  <link rel="stylesheet" href="<?= e(app_url('/assets/css/admin.css?v=20261126-admin-insights-2')) ?>">
  <script src="<?= e(app_url('/assets/js/admin.js?v=20261126-admin-insights-2')) ?>" defer></script>
</head>
<body class="admin-body is-admin-login" data-base-url="<?= e(app_url('/')) ?>">
  <a class="skip-link" href="#admin-conteudo">Saltar para o conteúdo</a>
  <main id="admin-conteudo" class="admin-main">
    <section class="admin-login" data-admin-login hidden>
      <div class="admin-login-brand" aria-label="Aksanti Investimentos">
        <img src="<?= e(app_url('/assets/images/aksanti-logo-white.png')) ?>" alt="Aksanti Investimentos">
        <h1>Gestão do<br><em>site Aksanti.</em></h1>
        <p>Notícias, projectos, oportunidades e informação institucional num só lugar.</p>
        <span class="admin-login-orbit" aria-hidden="true"></span>
      </div>
      <form class="admin-login-card" data-login-form>
        <h2>Iniciar sessão</h2><p class="login-intro">Entre com as credenciais da sua conta.</p>
        <label for="login-email">E-mail</label><input id="login-email" name="email" type="email" autocomplete="username" required maxlength="190">
        <label for="login-password">Palavra-passe</label><input id="login-password" name="password" type="password" autocomplete="current-password" required>
        <p class="form-feedback" data-login-feedback aria-live="polite"></p>
        <div class="admin-login-actions"><button class="button button-dark button-full" type="submit">Entrar</button><a class="button button-outline-dark button-full admin-login-site" href="<?= e(app_url('/')) ?>">Ver site <span aria-hidden="true">↗</span></a></div>
      </form>
    </section>

    <section class="admin-dashboard container" data-admin-dashboard hidden>
      <div class="dashboard-heading"><div><h1>Gestão do site</h1><p>Olá, <strong data-admin-name></strong>. As alterações são publicadas no ambiente activo.</p><span class="admin-environment-badge" data-admin-environment>Ambiente</span></div><button class="button button-outline-dark" type="button" data-logout>Sair da conta <span aria-hidden="true">↗</span></button></div>
      <section class="admin-overview" data-admin-overview aria-label="Resumo gráfico da gestão">
        <div class="overview-toolbar">
          <div><span class="panel-overline">Visão geral</span><h2>Indicadores do site</h2></div>
          <div class="overview-controls"><label for="overview-days">Período</label><select id="overview-days" data-overview-days><option value="7">7 dias</option><option value="30" selected>30 dias</option><option value="90">90 dias</option><option value="365">12 meses</option></select><button class="overview-link" type="button" data-admin-jump="analytics">Relatório completo <span aria-hidden="true">↗</span></button></div>
        </div>
        <div class="overview-chart-grid">
          <article class="overview-chart overview-chart-traffic"><div class="overview-chart-heading"><div><span class="panel-overline">Tendência</span><h3>Tráfego do site</h3><p>Visualizações por dia no período seleccionado</p></div><div class="overview-chart-total"><strong data-overview-view-total>—</strong><span>visualizações</span></div></div><div class="overview-traffic-chart" data-overview-traffic aria-live="polite"><p class="feed-status">A carregar visitas…</p></div></article>
          <article class="overview-chart overview-chart-devices"><div class="overview-chart-heading"><div><span class="panel-overline">Audiência</span><h3>Dispositivos</h3></div></div><div class="overview-device-chart" data-overview-devices aria-live="polite"><p class="feed-status">A carregar dispositivos…</p></div></article>
          <article class="overview-chart overview-chart-content"><div class="overview-chart-heading"><div><span class="panel-overline">Gestão</span><h3>Conteúdos geridos</h3></div><button class="overview-link" type="button" data-admin-jump="posts">Ver conteúdos <span aria-hidden="true">↗</span></button></div><div class="overview-bars" data-overview-content-chart aria-live="polite"><p class="feed-status">A carregar conteúdos…</p></div></article>
          <article class="overview-chart overview-chart-interest"><div class="overview-chart-heading"><div><span class="panel-overline">Conversões</span><h3>Interesse recebido</h3></div><button class="overview-link" type="button" data-admin-jump="inbox">Ver pedidos <span aria-hidden="true">↗</span></button></div><div class="overview-bars" data-overview-interest-chart aria-live="polite"><p class="feed-status">A carregar pedidos…</p></div></article>
        </div>
      </section>
      <nav class="admin-tabs" data-admin-tabs aria-label="Áreas de gestão">
        <button type="button" class="is-active" data-tab="posts">Notícias e projectos</button>
        <button type="button" data-tab="vacancies">Vagas</button>
        <button type="button" data-tab="metrics">Métricas</button>
        <button type="button" data-tab="clients">Clientes</button>
        <button type="button" data-tab="analytics">Visitas</button>
        <button type="button" data-tab="inbox">Pedidos</button>
        <button type="button" data-tab="history">Hist&oacute;rico</button>
      </nav>

      <section class="admin-panel is-active" data-admin-panel="posts" aria-label="Notícias e projectos">
        <div class="dashboard-grid">
          <section class="editor-panel" aria-labelledby="editor-title">
            <div class="panel-heading"><div><span class="panel-overline" data-post-editor-mode>Nova publicação</span><h2 id="editor-title">Conteúdo da publicação</h2></div><button class="editor-clear" type="button" data-clear-form="post">Limpar</button></div>
            <form class="post-editor" data-post-form>
              <input type="hidden" name="id" value="">
              <label for="post-title">Título <span>*</span></label><input id="post-title" name="title" type="text" maxlength="180" required>
              <div class="form-row"><div><label for="post-category">Categoria <span>*</span></label><select id="post-category" name="category" required><option value="news">Notícia</option><option value="project">Lançamento de projecto</option></select></div><div><label for="post-status">Publicação <span>*</span></label><select id="post-status" name="status" required><option value="draft">Guardar como rascunho</option><option value="published">Publicar no site</option></select></div></div>
              <label for="post-published-at">Agendar publica&ccedil;&atilde;o <small>Opcional; uma data futura publica automaticamente no hor&aacute;rio definido.</small></label><input id="post-published-at" name="published_at" type="datetime-local">
              <label class="admin-checkbox-row" data-demo-option hidden><input name="demo_enabled" type="checkbox" value="true"><span>Permitir pedidos de demonstra&#231;&#227;o neste projecto</span></label><label for="post-summary">Resumo <span>*</span><small>Até 320 caracteres</small></label><textarea id="post-summary" name="summary" rows="3" maxlength="320" required></textarea>
              <label for="post-body">Conteúdo <span>*</span></label><textarea id="post-body" name="body" rows="9" maxlength="30000" required></textarea>
              <details class="translation-fields"><summary>Pré-visualização automática · English · Français</summary><p>As versões em inglês e francês são geradas automaticamente a partir do português. Pode revê-las antes de publicar.</p><p class="translation-feedback" data-translation-feedback aria-live="polite"></p><div class="translation-language-grid">
                <fieldset><legend>English</legend><label for="post-en-title">Title</label><input id="post-en-title" name="translations[en][title]" maxlength="180" readonly data-generated-translation><label for="post-en-summary">Summary</label><textarea id="post-en-summary" name="translations[en][summary]" rows="3" maxlength="320" readonly data-generated-translation></textarea><label for="post-en-body">Content</label><textarea id="post-en-body" name="translations[en][body]" rows="6" maxlength="30000" readonly data-generated-translation></textarea></fieldset>
                <fieldset><legend>Français</legend><label for="post-fr-title">Titre</label><input id="post-fr-title" name="translations[fr][title]" maxlength="180" readonly data-generated-translation><label for="post-fr-summary">Résumé</label><textarea id="post-fr-summary" name="translations[fr][summary]" rows="3" maxlength="320" readonly data-generated-translation></textarea><label for="post-fr-body">Contenu</label><textarea id="post-fr-body" name="translations[fr][body]" rows="6" maxlength="30000" readonly data-generated-translation></textarea></fieldset>
              </div></details>
              <label for="post-cover">Imagem de capa <small>JPG, PNG ou WebP · máximo 6 MB</small></label><input id="post-cover" name="cover" type="file" accept="image/jpeg,image/png,image/webp">
              <div class="cover-preview" data-cover-preview hidden><img src="" alt="Pré-visualização da capa seleccionada"><span data-cover-caption></span></div>
              <p class="editor-note">As publicações só aparecem no site quando o estado está definido como “Publicar no site”.</p>
              <p class="form-feedback" data-post-feedback aria-live="polite"></p>
              <div class="editor-actions"><button class="button button-dark" type="submit" data-save-post>Guardar publicação <span aria-hidden="true">↗</span></button><button class="button button-subtle" type="button" data-cancel-edit="post" hidden>Cancelar edição</button></div>
            </form>
          </section>
          <section class="posts-panel" aria-labelledby="posts-title"><div class="panel-heading"><div><span class="panel-overline">Biblioteca</span><h2 id="posts-title">Publicações</h2></div><span class="posts-count" data-post-count>—</span></div><div class="admin-post-list" data-admin-post-list aria-live="polite"><p class="feed-status">A carregar publicações…</p></div></section>
        </div>
      </section>

      <section class="admin-panel" data-admin-panel="vacancies" hidden aria-label="Vagas de emprego">
        <div class="dashboard-grid">
          <section class="editor-panel"><div class="panel-heading"><div><span class="panel-overline" data-vacancy-editor-mode>Nova vaga</span><h2>Informações da vaga</h2></div><button class="editor-clear" type="button" data-clear-form="vacancy">Limpar</button></div>
            <form class="post-editor" data-vacancy-form><input type="hidden" name="id" value=""><label for="vacancy-cover">Imagem da vaga <small>JPG, PNG ou WebP - m&#225;ximo 6 MB</small></label><input id="vacancy-cover" name="cover" type="file" accept="image/jpeg,image/png,image/webp"><div class="cover-preview" data-vacancy-cover-preview hidden><img src="" alt="Pr&#233;-visualiza&#231;&#227;o da imagem seleccionada"><span data-vacancy-cover-caption></span></div>
              <label for="vacancy-title">Título <span>*</span></label><input id="vacancy-title" name="title" maxlength="180" required>
              <div class="form-row"><div><label for="vacancy-department">Área</label><input id="vacancy-department" name="department" maxlength="140"></div><div><label for="vacancy-type">Regime</label><input id="vacancy-type" name="employment_type" maxlength="80" placeholder="Ex.: Tempo inteiro"></div></div>
              <div class="form-row"><div><label for="vacancy-location">Localização</label><input id="vacancy-location" name="location" maxlength="140" value="Huambo, Angola"></div><div><label for="vacancy-closing">Prazo de candidatura</label><input id="vacancy-closing" name="closing_at" type="date"></div></div>
              <label for="vacancy-published-at">Agendar publica&ccedil;&atilde;o <small>Opcional; uma data futura publica automaticamente no hor&aacute;rio definido.</small></label><input id="vacancy-published-at" name="published_at" type="datetime-local">
              <label for="vacancy-email">E-mail de destino das candidaturas <span>*</span><small>Envio fixo para geral@aksanti.xyz</small></label><input id="vacancy-email" name="application_email" type="email" maxlength="190" value="geral@aksanti.xyz" readonly required>
              <label for="vacancy-status">Estado <span>*</span></label><select id="vacancy-status" name="status" required><option value="draft">Rascunho</option><option value="published">Publicar vaga</option><option value="closed">Encerrada</option></select>
              <label for="vacancy-summary">Resumo <span>*</span><small>Até 320 caracteres</small></label><textarea id="vacancy-summary" name="summary" rows="3" maxlength="320" required></textarea>
              <label for="vacancy-body">Descrição e requisitos <span>*</span></label><textarea id="vacancy-body" name="body" rows="8" maxlength="30000" required></textarea>
              <details class="translation-fields"><summary>Pré-visualização automática · English · Français</summary><p>As versões em inglês e francês são geradas automaticamente a partir do português. Pode revê-las antes de publicar.</p><p class="translation-feedback" data-translation-feedback aria-live="polite"></p><div class="translation-language-grid">
                <fieldset><legend>English</legend><label for="vacancy-en-title">Title</label><input id="vacancy-en-title" name="translations[en][title]" maxlength="180" readonly data-generated-translation><label for="vacancy-en-department">Department</label><input id="vacancy-en-department" name="translations[en][department]" maxlength="140" readonly data-generated-translation><label for="vacancy-en-location">Location</label><input id="vacancy-en-location" name="translations[en][location]" maxlength="140" readonly data-generated-translation><label for="vacancy-en-type">Employment type</label><input id="vacancy-en-type" name="translations[en][employment_type]" maxlength="80" readonly data-generated-translation><label for="vacancy-en-summary">Summary</label><textarea id="vacancy-en-summary" name="translations[en][summary]" rows="3" maxlength="320" readonly data-generated-translation></textarea><label for="vacancy-en-body">Description and requirements</label><textarea id="vacancy-en-body" name="translations[en][body]" rows="6" maxlength="30000" readonly data-generated-translation></textarea></fieldset>
                <fieldset><legend>Français</legend><label for="vacancy-fr-title">Titre</label><input id="vacancy-fr-title" name="translations[fr][title]" maxlength="180" readonly data-generated-translation><label for="vacancy-fr-department">Service</label><input id="vacancy-fr-department" name="translations[fr][department]" maxlength="140" readonly data-generated-translation><label for="vacancy-fr-location">Lieu</label><input id="vacancy-fr-location" name="translations[fr][location]" maxlength="140" readonly data-generated-translation><label for="vacancy-fr-type">Type de contrat</label><input id="vacancy-fr-type" name="translations[fr][employment_type]" maxlength="80" readonly data-generated-translation><label for="vacancy-fr-summary">Résumé</label><textarea id="vacancy-fr-summary" name="translations[fr][summary]" rows="3" maxlength="320" readonly data-generated-translation></textarea><label for="vacancy-fr-body">Description et critères</label><textarea id="vacancy-fr-body" name="translations[fr][body]" rows="6" maxlength="30000" readonly data-generated-translation></textarea></fieldset>
              </div></details>
              <p class="form-feedback" data-vacancy-feedback aria-live="polite"></p><div class="editor-actions"><button class="button button-dark" type="submit">Guardar vaga <span aria-hidden="true">↗</span></button><button class="button button-subtle" type="button" data-cancel-edit="vacancy" hidden>Cancelar edição</button></div>
            </form>
          </section>
          <section class="posts-panel"><div class="panel-heading"><div><span class="panel-overline">Oportunidades</span><h2>Vagas publicadas e rascunhos</h2></div><span class="posts-count" data-vacancy-count>—</span></div><div class="admin-post-list" data-admin-vacancy-list aria-live="polite"><p class="feed-status">A carregar vagas…</p></div></section>
        </div>
      </section>

      <section class="admin-panel" data-admin-panel="metrics" hidden aria-label="Métricas do site">
        <div class="panel-heading"><div><span class="panel-overline">Dados institucionais</span><h2>Métricas do site</h2><p>Os valores apresentados na página inicial. As quatro chaves estão ligadas aos indicadores do PDF de 2026.</p></div></div>
        <div class="metric-editor-grid" data-admin-metrics aria-live="polite"><p class="feed-status">A carregar métricas…</p></div>
        <p class="form-feedback" data-metric-feedback aria-live="polite"></p>
      </section>

      <section class="admin-panel" data-admin-panel="clients" hidden aria-label="Clientes e parceiros">
        <div class="dashboard-grid">
          <section class="editor-panel"><div class="panel-heading"><div><span class="panel-overline" data-client-editor-mode>Novo cliente</span><h2>Informações do cliente</h2></div><button class="editor-clear" type="button" data-clear-form="client">Limpar</button></div>
            <form class="post-editor" data-client-form><input type="hidden" name="id" value="">
              <label for="client-name">Nome <span>*</span></label><input id="client-name" name="name" maxlength="180" required>
              <label for="client-sector">Sector</label><input id="client-sector" name="sector" maxlength="140">
              <details class="translation-fields"><summary>Sector em inglês e francês</summary><div class="translation-language-grid">
                <fieldset><legend>English</legend><label for="client-en-sector">Sector</label><input id="client-en-sector" name="translations[en][sector]" maxlength="140"></fieldset>
                <fieldset><legend>Français</legend><label for="client-fr-sector">Secteur</label><input id="client-fr-sector" name="translations[fr][sector]" maxlength="140"></fieldset>
              </div></details>
              <label for="client-website">Site</label><input id="client-website" name="website_url" type="url" maxlength="500" placeholder="https://">
              <div class="form-row"><div><label for="client-order">Ordem</label><input id="client-order" name="sort_order" type="number" min="0" max="10000" value="0"></div><div><label for="client-visible">Visibilidade</label><select id="client-visible" name="is_visible"><option value="true">Visível no site</option><option value="false">Oculto</option></select></div></div>
              <label for="client-logo">Logótipo <small>JPG, PNG ou WebP · máximo 6 MB</small></label><input id="client-logo" name="logo" type="file" accept="image/jpeg,image/png,image/webp">
              <div class="cover-preview" data-client-logo-preview hidden><img src="" alt="Pré-visualização do logótipo"><span data-client-logo-caption></span></div>
              <p class="form-feedback" data-client-feedback aria-live="polite"></p><div class="editor-actions"><button class="button button-dark" type="submit">Guardar cliente <span aria-hidden="true">↗</span></button><button class="button button-subtle" type="button" data-cancel-edit="client" hidden>Cancelar edição</button></div>
            </form>
          </section>
          <section class="posts-panel"><div class="panel-heading"><div><span class="panel-overline">Lista de clientes</span><h2>Clientes e parceiros</h2></div><span class="posts-count" data-client-count>—</span></div><div class="admin-post-list" data-admin-client-list aria-live="polite"><p class="feed-status">A carregar clientes…</p></div></section>
        </div>
      </section>

      <section class="admin-panel insights-panel" data-admin-panel="analytics" hidden aria-label="Visitas ao site">
        <div class="panel-heading insights-heading"><div><span class="panel-overline">Desempenho do site</span><h2>Visitas e interesse</h2><p>Resumo agregado por página, idioma, dispositivo e origem. Não identifica visitantes individualmente.</p></div><div class="insights-toolbar"><label for="analytics-days">Período</label><select id="analytics-days" data-analytics-days><option value="7">Últimos 7 dias</option><option value="30" selected>Últimos 30 dias</option><option value="90">Últimos 90 dias</option><option value="365">Últimos 12 meses</option></select><a class="button button-outline-dark" data-export-link="analytics" href="<?= htmlspecialchars(app_url('/api/admin/export?type=analytics&days=30'), ENT_QUOTES, 'UTF-8') ?>">Exportar CSV</a></div></div>
        <div class="insights-kpis" data-analytics-summary aria-live="polite"><p class="feed-status">A carregar visitas…</p></div>
        <div class="insights-grid">
          <section class="insights-card"><div class="panel-heading"><div><span class="panel-overline">Tendência</span><h3>Actividade diária</h3></div></div><div data-analytics-daily aria-live="polite"></div></section>
          <section class="insights-card"><div class="panel-heading"><div><span class="panel-overline">Conteúdo</span><h3>Páginas mais visitadas</h3></div></div><div data-analytics-pages aria-live="polite"></div></section>
          <section class="insights-card"><div class="panel-heading"><div><span class="panel-overline">Acesso</span><h3>Dispositivos</h3></div></div><div data-analytics-devices aria-live="polite"></div></section>
          <section class="insights-card"><div class="panel-heading"><div><span class="panel-overline">Descoberta</span><h3>Origens externas</h3></div></div><div data-analytics-sources aria-live="polite"></div></section>
        </div>
      </section>

      <section class="admin-panel insights-panel" data-admin-panel="inbox" hidden aria-label="Pedidos recebidos">
        <div class="panel-heading insights-heading"><div><span class="panel-overline">Contacto recebido</span><h2>Candidaturas e demonstrações</h2><p>Acompanhe os pedidos recebidos por vaga e por projecto e actualize o seu estado.</p></div><a class="button button-outline-dark" href="<?= htmlspecialchars(app_url('/api/admin/export?type=inbox'), ENT_QUOTES, 'UTF-8') ?>">Exportar CSV</a></div>
        <div class="inbox-list" data-admin-inbox aria-live="polite"><p class="feed-status">A carregar pedidos…</p></div>
      </section>

      <section class="admin-panel insights-panel" data-admin-panel="history" hidden aria-label="Histórico administrativo">
        <div class="insights-grid history-grid">
          <section class="insights-card"><div class="panel-heading"><div><span class="panel-overline">Rastreabilidade</span><h2>Actividade administrativa</h2><p>Registo das alterações feitas no painel.</p></div></div><div data-admin-activity aria-live="polite"><p class="feed-status">A carregar actividade…</p></div></section>
          <section class="insights-card"><div class="panel-heading"><div><span class="panel-overline">Recuperação</span><h2>Revisões de conteúdo</h2><p>Restaure versões anteriores de notícias, projectos e vagas.</p></div></div><div data-admin-revisions aria-live="polite"><p class="feed-status">A carregar revisões…</p></div></section>
        </div>
      </section>
    </section>
    <section class="admin-loading container" data-admin-loading><span class="loading-ring" aria-hidden="true"></span><p>A preparar a área de administração…</p></section>
  </main>
</body>
</html>
