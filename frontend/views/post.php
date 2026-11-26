<?php
$publicPost = is_array($pageData ?? null) ? $pageData : [];
$postCoverUrl = (string) ($publicPost['cover_url'] ?? '');
$postBodyParagraphs = preg_split('/\R{2,}/u', trim((string) ($publicPost['body'] ?? '')), -1, PREG_SPLIT_NO_EMPTY) ?: [];
$postPublishedDate = '';
if (!empty($publicPost['published_at'])) {
    try { $postPublishedDate = (new DateTimeImmutable((string) $publicPost['published_at']))->setTimezone(new DateTimeZone('Africa/Luanda'))->format('d/m/Y'); } catch (Throwable $exception) { $postPublishedDate = ''; }
}
$postDemoEnabled = ($publicPost['category'] ?? '') === 'project' && in_array($publicPost['demo_enabled'] ?? false, [true, 1, '1', 't', 'true'], true);
$bodyClass = 'wp-singular single post-template-default wp-custom-logo wp-embed-responsive wp-theme-vamtam-consulting theme-vamtam-consulting fl-builder fl-no-js mega-menu-menu-header full header-layout-logo-menu sticky-header-type-over responsive-layout sticky-header layout-full aksanti-header-light aksanti-article-page';
require __DIR__ . '/layout/header.php';
?>
<main id="main-content"><div id="main" role="main" class="vamtam-main layout-full"><div class="page-wrapper"><article class="aksanti-article aksanti-post-detail" data-post-detail data-slug="<?= e($postSlug) ?>" aria-live="polite">
  <a class="aksanti-back-link" href="<?= e(app_url('/actualizacoes/')) ?>">&larr; Not&iacute;cias e projectos</a>
  <header class="aksanti-article-header">
    <h1 data-article-title><?= e($publicPost['title'] ?? 'Publicacao') ?></h1>
    <p class="aksanti-article-summary" data-article-summary><?= e($publicPost['summary'] ?? '') ?></p>
    <p class="aksanti-article-date" data-article-date><?= e($postPublishedDate) ?></p>
  </header>
  <figure class="aksanti-article-cover" data-article-cover-wrap <?= $postCoverUrl === '' ? 'hidden' : '' ?>><img data-article-cover src="<?= e($postCoverUrl) ?>" alt="<?= e($publicPost['title'] ?? '') ?>" loading="lazy"></figure>
  <div class="aksanti-article-body" data-article-body><?php foreach ($postBodyParagraphs as $paragraph): ?><p><?= nl2br(e($paragraph)) ?></p><?php endforeach; ?></div>
  <section class="aksanti-demo-request" data-demo-request <?= $postDemoEnabled ? '' : 'hidden' ?> aria-labelledby="demo-request-title">
    <h2 id="demo-request-title">Solicitar demonstra&ccedil;&atilde;o</h2>
    <p>Partilhe os seus dados e a equipa Aksanti entrar&aacute; em contacto.</p>
    <form data-demo-form>
      <input type="hidden" name="post_slug" value="<?= e($postSlug) ?>">
      <div class="aksanti-demo-grid">
        <label>Nome completo<input name="contact_name" type="text" maxlength="160" autocomplete="name" required></label>
        <label>E-mail<input name="contact_email" type="email" maxlength="190" autocomplete="email" required></label>
        <label>Telefone<input name="contact_phone" type="tel" maxlength="80" autocomplete="tel" required></label>
        <label>Represento<select name="contact_type" required><option value="company">Uma empresa</option><option value="individual">Sou pessoa singular</option></select></label>
        <label class="aksanti-demo-organization" data-demo-organization>Empresa ou organiza&ccedil;&atilde;o<input name="organization" type="text" maxlength="180" autocomplete="organization" required></label>
        <label class="aksanti-demo-message">Mensagem (opcional)<textarea name="message" rows="4" maxlength="3000"></textarea></label>
      </div>
      <label class="aksanti-demo-trap" aria-hidden="true" tabindex="-1">Deixe este campo vazio<input name="website" type="text" tabindex="-1" autocomplete="off"></label>
      <p class="aksanti-demo-feedback" data-demo-feedback aria-live="polite"></p>
      <button class="aksanti-demo-submit" type="submit">Enviar pedido &rarr;</button>
    </form>
  </section>
  <a class="vamtam-button accent1 hover-accent6 button-underline" href="<?= e(app_url('/actualizacoes/')) ?>"><span class="vamtam-button-text">Ver todas as publica&ccedil;&otilde;es</span></a>
</article></div></div></main>
<?php require __DIR__ . '/layout/footer.php'; ?>
