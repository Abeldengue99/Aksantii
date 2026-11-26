<?php
$pageData = $pageData ?? [];
require __DIR__ . '/layout/header.php';
?>
<?php if (in_array(($pageType ?? ''), ['clients', 'updates', 'careers'], true)): ?>
  <div id="sub-header" class="layout-full has-background has-background-image">
    <?php $managedHeroImage = ($pageType ?? '') === 'careers' ? (string) ($pageData['image'] ?? 'Banner_Aksanty_Team.webp') : 'Banner_Aksanty_02.jpg'; ?>
    <div class="meta-header aksanti-managed-meta-header" style="background-image:url('<?= e(app_url('/assets/images/' . $managedHeroImage)) ?>');background-repeat:no-repeat;background-size:cover;background-attachment:scroll;">
      <div class="limit-wrapper vamtam-box-outer-padding">
        <div class="meta-header-inside">
          <header class="page-header layout-left-align" data-progressive-animation="page-title">
            <?php if (($pageType ?? '') === 'updates'): ?>
              <h1 style="color:#ffffff" itemprop="headline">Notícias e projectos</h1>
              <div class="desc" style="color:#ffffff"><?= e($pageDescription ?? '') ?></div>
            <?php elseif (($pageType ?? '') === 'clients'): ?>
              <h1 style="color:#ffffff" itemprop="headline">Clientes e parceiros</h1>
              <div class="desc" style="color:#ffffff">Conheça algumas das organizações que confiam na Aksanti.</div>
            <?php elseif (($pageType ?? '') === 'careers'): ?>
              <h1 style="color:#ffffff" itemprop="headline">Carreiras</h1>
              <div class="desc" style="color:#ffffff"><?= e($pageData['lead'] ?? '') ?></div>
            <?php endif; ?>
          </header>
        </div>
      </div>
    </div>
  </div>
<?php endif; ?>
<main id="main-content">
  <div id="main" role="main" class="vamtam-main layout-full">
    <div class="page-wrapper">
      <article id="post-<?= e($layoutCssId ?? '11419') ?>" class="full page type-page">
        <div class="page-content clearfix the-content-parent">
          <?php if (($pageType ?? '') === 'clients'): ?>
            <section class="fl-row fl-row-full-width fl-row-bg-none aksanti-managed-row" aria-labelledby="clients-heading">
              <div class="fl-row-content-wrap">
                <div class="fl-row-content fl-row-fixed-width fl-node-content">
                  <header class="aksanti-managed-heading">
                    <h2 id="clients-heading" class="vamtam-heading"><span class="vamtam-heading-text">Trabalho feito em conjunto.</span></h2>
                  </header>
                  <?php require __DIR__ . '/components/client-grid.php'; ?>
                </div>
              </div>
            </section>
          <?php elseif (($pageType ?? '') === 'updates'): ?>
            <section class="fl-row fl-row-full-width fl-row-bg-color aksanti-managed-row aksanti-news-row" aria-labelledby="updates-heading">
              <div class="fl-row-content-wrap">
                <div class="fl-row-content fl-row-fixed-width fl-node-content">
                  <header class="aksanti-managed-heading">
                    <h2 id="updates-heading" class="vamtam-heading"><span class="vamtam-heading-text">Notícias &amp; projectos.</span></h2>
                  </header>
                  <div class="aksanti-news-grid" data-post-feed data-limit="24" aria-live="polite"><p>A carregar as publicações...</p></div>
                  <p class="aksanti-empty-state" data-empty-feed hidden>Ainda não há actualizações publicadas.</p>
                </div>
              </div>
            </section>
          <?php elseif (($pageType ?? '') === 'careers'): ?>
            <section class="fl-row fl-row-full-width fl-row-bg-none aksanti-managed-row" aria-labelledby="careers-heading">
              <div class="fl-row-content-wrap">
                <div class="fl-row-content fl-row-fixed-width fl-node-content">
                  <header class="aksanti-managed-heading aksanti-careers-section-heading">
                    <h2 id="careers-heading" class="vamtam-heading"><span class="vamtam-heading-text">Vagas disponíveis</span></h2>
                  </header>
                  <div class="aksanti-vacancy-grid" data-vacancy-list aria-live="polite"><p>A carregar as vagas...</p></div>
                  <p class="aksanti-empty-state" data-empty-vacancies hidden>Não há vagas abertas neste momento.</p>
                </div>
              </div>
            </section>
          <?php elseif (($pageType ?? '') === 'search'): ?>
            <section class="fl-row fl-row-full-width fl-row-bg-none aksanti-managed-row" aria-labelledby="search-heading">
              <div class="fl-row-content-wrap">
                <div class="fl-row-content fl-row-fixed-width fl-node-content">
                  <header class="aksanti-managed-heading">
                    <h1 id="search-heading" class="vamtam-heading"><span class="vamtam-heading-text">Resultados da pesquisa</span></h1>
                    <p><?= e($pageData['lead'] ?? '') ?></p>
                  </header>
                  <div class="aksanti-search-results" data-site-search-results data-query="<?= e($pageData['query'] ?? '') ?>" aria-live="polite"><p>A procurar...</p></div>
                </div>
              </div>
            </section>
          <?php else: ?>
            <section class="fl-row fl-row-full-width fl-row-bg-none aksanti-managed-row">
              <div class="fl-row-content-wrap"><div class="fl-row-content fl-row-fixed-width fl-node-content">
                <h1 class="vamtam-heading"><span class="vamtam-heading-text"><?= e($pageData['title'] ?? $pageTitle) ?></span></h1>
                <p><?= e($pageData['lead'] ?? '') ?></p>
              </div></div>
            </section>
          <?php endif; ?>
        </div>
      </article>
    </div>
  </div>
</main>
<?php require __DIR__ . '/layout/footer.php'; ?>
