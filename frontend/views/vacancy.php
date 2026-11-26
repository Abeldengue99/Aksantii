<?php
$publicVacancy = is_array($pageData ?? null) ? $pageData : [];
$vacancyCoverUrl = (string) ($publicVacancy['cover_url'] ?? '');
$vacancyBodyParagraphs = preg_split('/\R{2,}/u', trim((string) ($publicVacancy['body'] ?? '')), -1, PREG_SPLIT_NO_EMPTY) ?: [];
$vacancyMetaParts = array_filter([
    (string) ($publicVacancy['department'] ?? ''),
    (string) ($publicVacancy['location'] ?? ''),
    (string) ($publicVacancy['employment_type'] ?? ''),
]);
if (!empty($publicVacancy['closing_at'])) {
    try { $vacancyMetaParts[] = 'Candidaturas até ' . (new DateTimeImmutable((string) $publicVacancy['closing_at']))->setTimezone(new DateTimeZone('Africa/Luanda'))->format('d/m/Y'); } catch (Throwable $exception) { }
}
$hasPublicVacancy = !empty($publicVacancy['title']);
$bodyClass = 'wp-singular single post-template-default wp-custom-logo wp-embed-responsive wp-theme-vamtam-consulting theme-vamtam-consulting fl-builder fl-no-js mega-menu-menu-header full header-layout-logo-menu sticky-header-type-over responsive-layout sticky-header layout-full aksanti-header-light aksanti-article-page';
require __DIR__ . '/layout/header.php';
?>
<main id="main-content"><div id="main" role="main" class="vamtam-main layout-full"><div class="page-wrapper"><article class="aksanti-article aksanti-vacancy-detail" data-vacancy-detail data-slug="<?= e($vacancySlug) ?>" aria-live="polite">
  <a class="aksanti-back-link" href="<?= e(app_url('/careers/')) ?>">&larr; Carreiras</a>
  <header class="aksanti-article-header">
    <p class="aksanti-kicker">Oportunidade de emprego</p>
    <h1 data-vacancy-title><?= e($publicVacancy['title'] ?? 'Vaga de emprego') ?></h1>
    <p class="aksanti-article-summary" data-vacancy-summary><?= e($publicVacancy['summary'] ?? '') ?></p>
    <p class="aksanti-article-date" data-vacancy-meta><?= e(implode(' · ', $vacancyMetaParts)) ?></p>
  </header>
  <figure class="aksanti-article-cover" data-vacancy-cover-wrap <?= $vacancyCoverUrl === '' ? 'hidden' : '' ?>><img data-vacancy-cover src="<?= e($vacancyCoverUrl) ?>" alt="<?= e($publicVacancy['title'] ?? '') ?>" loading="lazy"></figure>
  <div class="aksanti-article-body" data-vacancy-body><?php foreach ($vacancyBodyParagraphs as $paragraph): ?><p><?= nl2br(e($paragraph)) ?></p><?php endforeach; ?></div>
  <section class="aksanti-demo-request aksanti-vacancy-application" data-vacancy-application <?= $hasPublicVacancy ? '' : 'hidden' ?> aria-labelledby="vacancy-application-title">
    <h2 id="vacancy-application-title">Candidatar-se</h2>
    <p>Envie os seus contactos. A equipa Aksanti receberá a candidatura por e-mail.</p>
    <form data-application-form enctype="multipart/form-data">
      <input type="hidden" name="vacancy_slug" value="<?= e($vacancySlug) ?>">
      <div class="aksanti-demo-grid">
        <label>Nome completo<input name="name" type="text" maxlength="160" autocomplete="name" required></label>
        <label>E-mail<input name="email" type="email" maxlength="190" autocomplete="email" required></label>
        <label>Telefone<input name="phone" type="tel" maxlength="80" autocomplete="tel" required></label>
        <label>LinkedIn ou outra rede social (opcional)<input name="profile_url" type="url" maxlength="500" placeholder="https://" autocomplete="url"></label>
        <label>Currículo (opcional)<input name="cv" type="file" accept=".pdf,.doc,.docx,application/pdf,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document"><small>PDF ou Word · máximo 2 MB</small></label>
        <label>Certificados (opcional)<input name="certificate" type="file" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document"><small>PDF, Word, JPG ou PNG · máximo 2 MB</small></label>
        <label class="aksanti-demo-message">Mensagem (opcional)<textarea name="message" rows="4" maxlength="3000"></textarea></label>
      </div>
      <label class="aksanti-demo-trap" aria-hidden="true" tabindex="-1">Deixe este campo vazio<input name="website" type="text" tabindex="-1" autocomplete="off"></label>
      <p class="aksanti-demo-feedback" data-application-feedback aria-live="polite"></p>
      <button class="aksanti-demo-submit" type="submit">Enviar candidatura &rarr;</button>
    </form>
  </section>
</article></div></div></main>
<?php require __DIR__ . '/layout/footer.php'; ?>
