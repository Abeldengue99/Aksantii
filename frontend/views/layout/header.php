<?php
$pageTitle = $pageTitle ?? 'Aksanti Investimentos';
$pageDescription = $pageDescription ?? 'Consultoria, formação, tecnologia e investigação para organizações em Angola.';
$layoutCssId = isset($layoutCssId) && in_array((string) $layoutCssId, ['11410', '11412', '11419', '12345', '12350', '12356', '12505', '12507'], true) ? (string) $layoutCssId : '11419';
$bodyClass = $bodyClass ?? 'wp-singular page-template-default page wp-custom-logo wp-embed-responsive wp-theme-vamtam-consulting theme-vamtam-consulting fl-builder fl-builder-lite-2-9-2-1 fl-no-js woocommerce-no-js mega-menu-menu-header full header-layout-logo-menu sticky-header-type-over no-page-header no-middle-header responsive-layout sticky-header layout-full tribe-theme-vamtam-consulting';
$currentPath = app_request_path();
$isSearchPage = in_array($currentPath, ['/pesquisa', '/pesquisa/'], true);
if ($isSearchPage) {
    $bodyClass .= ' aksanti-search-page';
}
$isHomePage = $currentPath === '/';
$isCareersPage = in_array($currentPath, ['/careers', '/careers/', '/carreiras', '/carreiras/'], true);
$isCompanyPage = in_array($currentPath, ['/about', '/about/', '/about/people', '/about/people/', '/contact', '/contact/', '/clientes', '/clientes/', '/actualizacoes', '/actualizacoes/', '/pesquisa', '/pesquisa/'], true) || strpos($currentPath, '/actualizacoes/') === 0 || $isCareersPage;
if ($isCareersPage) {
    $bodyClass .= ' aksanti-careers-page';
}
$isServicePage = in_array($currentPath, ['/services/strategy', '/services/strategy/', '/audit-and-evaluation', '/audit-and-evaluation/', '/services/corporate-finance-restructuring', '/services/corporate-finance-restructuring/', '/taxes-and-efficiency', '/taxes-and-efficiency/'], true);
$isArticleHeader = strpos($bodyClass, 'aksanti-article-page') !== false;
$isPhotoHeroPage = $isHomePage || $isCareersPage || in_array($currentPath, ['/clientes', '/clientes/', '/actualizacoes', '/actualizacoes/'], true);
if (!$isPhotoHeroPage && !$isArticleHeader && strpos($bodyClass, 'aksanti-header-light') === false) {
    $bodyClass .= ' aksanti-header-light';
}
$normalLogoFile = 'Aksanti_0110_Iconw.png';
$alternativeLogoFile = 'Aksanti_0110_Icon.png';
$seoOrigin = 'https://aksanti.xyz';
$searchLocale = app_locale();
$searchToggleLabel = $searchLocale === 'en' ? 'Open search' : ($searchLocale === 'fr' ? 'Ouvrir la recherche' : 'Abrir pesquisa');
$searchCloseLabel = $searchLocale === 'en' ? 'Close search' : ($searchLocale === 'fr' ? 'Fermer la recherche' : 'Fechar pesquisa');
$searchPlaceholder = $searchLocale === 'en' ? 'Search...' : ($searchLocale === 'fr' ? 'Rechercher...' : 'Pesquisar...');
$seoPath = rtrim($currentPath, '/') ?: '/';
if ($seoPath === '/carreiras' || strpos($seoPath, '/carreiras/') === 0) {
    $seoPath = '/careers' . substr($seoPath, strlen('/carreiras'));
}
$seoPathUrl = $seoOrigin . ($seoPath === '/' ? '/' : $seoPath . '/');
$seoCurrentLocale = app_locale();
$seoCanonical = $seoPathUrl . ($seoCurrentLocale === 'pt' ? '' : '?lang=' . rawurlencode($seoCurrentLocale));
$seoTitle = trim((string) ($pageTitle ?? 'Aksanti Investimentos'));
if (stripos($seoTitle, 'Aksanti') === false) {
    $seoTitle .= ' | Aksanti Investimentos';
}
$seoDescription = trim((string) ($pageDescription ?? 'Consultoria empresarial, auditoria, formação profissional e tecnologia em Angola.'));
$seoImage = (string) ($pageData['cover_image'] ?? $pageData['image'] ?? 'Banner_Aksanty_02.jpg');
if (preg_match('~^https?://~i', $seoImage) !== 1) {
    $seoImagePath = strpos($seoImage, 'assets/') === 0
        ? '/' . $seoImage
        : (strpos($seoImage, 'uploads/') === 0
            ? '/' . $seoImage
            : (strpos($seoImage, '/') === 0
                ? $seoImage
                : (strpos($seoImage, '/') !== false ? '/uploads/' . $seoImage : '/assets/images/' . $seoImage)));
    $seoImage = $seoOrigin . $seoImagePath;
}
$isNotFoundPage = http_response_code() === 404;
$seoRobots = ($isSearchPage || $isNotFoundPage) ? 'noindex,follow' : 'index,follow,max-image-preview:large';
$seoLocale = app_locale() === 'en' ? 'en_US' : (app_locale() === 'fr' ? 'fr_FR' : 'pt_AO');
$seoAlternates = [
    'pt-AO' => $seoPathUrl,
    'en' => $seoPathUrl . '?lang=en',
    'fr' => $seoPathUrl . '?lang=fr',
    'x-default' => $seoPathUrl,
];
$seoOrganization = [
    '@type' => 'Organization',
    '@id' => $seoOrigin . '/#organization',
    'name' => 'Aksanti Investimentos, Lda.',
    'url' => $seoOrigin . '/',
    'email' => 'geral@aksanti.xyz',
    'telephone' => '+244924903318',
    'address' => [
        '@type' => 'PostalAddress',
        'streetAddress' => 'Rua Garcia da Orta, Prédio Águia D’Ouro',
        'addressLocality' => 'Huambo',
        'addressCountry' => 'AO',
    ],
    'sameAs' => ['https://www.linkedin.com/company/aksanti-angola/home/?viewAsMember=true'],
];
$seoGraph = [
    '@context' => 'https://schema.org',
    '@graph' => [
        $seoOrganization,
        [
            '@type' => 'WebSite',
            '@id' => $seoOrigin . '/#website',
            'url' => $seoOrigin . '/',
            'name' => 'Aksanti Investimentos',
            'publisher' => ['@id' => $seoOrigin . '/#organization'],
            'potentialAction' => [
                '@type' => 'SearchAction',
                'target' => $seoOrigin . '/pesquisa/?q={search_term_string}',
                'query-input' => 'required name=search_term_string',
            ],
        ],
    ],
];
if (($pageType ?? '') === 'post' && !empty($pageData['title'])) {
    $seoGraph['@graph'][] = [
        '@type' => 'Article',
        'headline' => $pageData['title'],
        'description' => $pageData['summary'] ?? $seoDescription,
        'image' => $seoImage,
        'datePublished' => $pageData['published_at'] ?? null,
        'mainEntityOfPage' => $seoCanonical,
        'publisher' => ['@id' => $seoOrigin . '/#organization'],
    ];
}
if (($pageType ?? '') === 'vacancy' && !empty($pageData['title']) && !empty($pageData['body']) && !empty($pageData['published_at']) && !empty($pageData['location'])) {
    $employmentTypes = [
        'full time' => 'FULL_TIME', 'full-time' => 'FULL_TIME', 'tempo inteiro' => 'FULL_TIME',
        'part time' => 'PART_TIME', 'part-time' => 'PART_TIME', 'tempo parcial' => 'PART_TIME',
        'contract' => 'CONTRACTOR', 'contractor' => 'CONTRACTOR', 'contrato' => 'CONTRACTOR',
        'intern' => 'INTERN', 'internship' => 'INTERN', 'estágio' => 'INTERN', 'estagio' => 'INTERN',
    ];
    $employmentLabel = strtolower(trim((string) ($pageData['employment_type'] ?? '')));
    $jobPosting = [
        '@type' => 'JobPosting',
        'title' => $pageData['title'],
        'description' => '<p>' . nl2br(e((string) $pageData['body'])) . '</p>',
        'datePosted' => $pageData['published_at'] ?? null,
        'hiringOrganization' => ['@id' => $seoOrigin . '/#organization'],
        'jobLocation' => [
            '@type' => 'Place',
            'address' => ['@type' => 'PostalAddress', 'addressLocality' => $pageData['location'], 'addressCountry' => 'AO'],
        ],
        'directApply' => true,
        'mainEntityOfPage' => $seoCanonical,
    ];
    if (isset($employmentTypes[$employmentLabel])) {
        $jobPosting['employmentType'] = $employmentTypes[$employmentLabel];
    }
    if (!empty($pageData['closing_at'])) {
        $jobPosting['validThrough'] = $pageData['closing_at'];
    }
    $seoGraph['@graph'][] = $jobPosting;
}
try {
    // Do not mix administrator activity with public visitor statistics.
    if ($currentPath !== '/admin' && !str_starts_with($currentPath, '/admin/')) {
    $analyticsAgent = strtolower((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''));
    $analyticsDevice = preg_match('/ipad|tablet|kindle|silk/', $analyticsAgent) === 1
        ? 'tablet'
        : (preg_match('/mobile|iphone|android/', $analyticsAgent) === 1 ? 'mobile' : 'desktop');
    $analyticsSource = 'direct';
    $analyticsReferrerHost = parse_url((string) ($_SERVER['HTTP_REFERER'] ?? ''), PHP_URL_HOST);
    $analyticsRequestHost = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
    if (is_string($analyticsReferrerHost) && $analyticsReferrerHost !== '' && strcasecmp($analyticsReferrerHost, $analyticsRequestHost) !== 0) {
        $analyticsSource = substr(preg_replace('/[^A-Za-z0-9.-]/', '', strtolower($analyticsReferrerHost)) ?: 'external', 0, 160);
    }
    (new \Aksanti\Repositories\AnalyticsRepository(app_db()))->recordView(
        $currentPath,
        (string) ($pageType ?? 'page'),
        (int) ($pageData['id'] ?? 0),
        app_locale(),
        $analyticsDevice,
        $analyticsSource
    );
    }
} catch (\Throwable $analyticsException) {
    error_log('[Aksanti analytics] Page view could not be recorded.');
}
?>
<!doctype html>
<html lang="<?= e($seoCurrentLocale === 'pt' ? 'pt-AO' : $seoCurrentLocale) ?>">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="description" content="<?= e($seoDescription) ?>">
  <meta name="robots" content="<?= e($seoRobots) ?>">
  <link rel="canonical" href="<?= e($seoCanonical) ?>">
  <?php foreach ($seoAlternates as $language => $alternateUrl): ?>
  <link rel="alternate" hreflang="<?= e($language) ?>" href="<?= e($alternateUrl) ?>">
  <?php endforeach; ?>
  <meta property="og:type" content="<?= e(($pageType ?? '') === 'post' ? 'article' : 'website') ?>">
  <meta property="og:site_name" content="Aksanti Investimentos">
  <meta property="og:locale" content="<?= e($seoLocale) ?>">
  <meta property="og:url" content="<?= e($seoCanonical) ?>">
  <meta property="og:title" content="<?= e($seoTitle) ?>">
  <meta property="og:description" content="<?= e($seoDescription) ?>">
  <meta property="og:image" content="<?= e($seoImage) ?>">
  <meta name="twitter:card" content="summary_large_image">
  <meta name="twitter:title" content="<?= e($seoTitle) ?>">
  <meta name="twitter:description" content="<?= e($seoDescription) ?>">
  <meta name="twitter:image" content="<?= e($seoImage) ?>">
  <meta name="theme-color" content="#ffffff">
  <title><?= e($seoTitle) ?></title>
  <script type="application/ld+json"><?= json_encode($seoGraph, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?></script>
  <link rel="icon" href="<?= e(app_url('/assets/images/aksanti-favicon.svg?v=2')) ?>" type="image/svg+xml">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@300;400;500;600;700&amp;display=swap">
  <link rel="stylesheet" href="https://use.fontawesome.com/releases/v6.5.2/css/all.css">
  <link rel="stylesheet" href="<?= e(app_url('/assets/theme/css/all.css')) ?>">
  <link rel="stylesheet" href="<?= e(app_url('/assets/theme/css/home-inline.css')) ?>">
  <link rel="stylesheet" href="<?= e(app_url('/assets/theme/css/' . $layoutCssId . '-layout.css')) ?>">
  <link rel="stylesheet" href="<?= e(app_url('/assets/theme/css/13853-layout-partial.css')) ?>">
  <link rel="stylesheet" href="<?= e(app_url('/assets/theme/css/rs6.css')) ?>">
  <link rel="stylesheet" href="<?= e(app_url('/assets/theme/css/mobile-header.css')) ?>" media="(max-width: 900px)">
  <link rel="stylesheet" href="<?= e(app_url('/assets/theme/css/layout-max-low.css')) ?>" media="(min-width: 993px) and (max-width: 1260px)">
  <link rel="stylesheet" href="<?= e(app_url('/assets/theme/css/layout-max.css')) ?>" media="(min-width: 993px)">
  <link rel="stylesheet" href="<?= e(app_url('/assets/theme/css/layout-below-max.css')) ?>" media="(max-width: 992px)">
  <link rel="stylesheet" href="<?= e(app_url('/assets/theme/css/layout-small.css')) ?>" media="(max-width: 768px)">
  <link rel="stylesheet" href="<?= e(app_url('/assets/css/site-overrides.css?v=20261126-search-overlay-9')) ?>">
  <script src="<?= e(app_url('/assets/theme/js/jquery.min.js')) ?>"></script>
  <script src="<?= e(app_url('/assets/theme/js/jquery-migrate.min.js')) ?>"></script>
  <script src="<?= e(app_url('/assets/theme/js/theme-config.js')) ?>" data-jspath="<?= e(app_url('/assets/theme/js/')) ?>" data-base-url="<?= e(app_url('/')) ?>"></script>
</head>
<body class="<?= e($bodyClass) ?>" data-base-url="<?= e(app_url('/')) ?>" data-locale="<?= e(app_locale()) ?>">
  <div id="top"></div>
  <div class="fixed-header-box sticky-header-state-reset" style="height:0;">
    <header class="main-header layout-logo-menu layout-single-row header-content-wrapper header-background<?= $isArticleHeader ? ' aksanti-article-header-shell' : '' ?>">
      <div class="limit-wrapper header-maybe-limit-wrapper header-padding">
        <div class="header-contents">
          <div class="first-row">
            <div class="logo-wrapper">
              <div class="logo-tagline">
                <a href="<?= e(app_url('/')) ?>" title="Aksanti Investimentos" class="logo" style="min-width:183px">
                  <img src="<?= e(app_url('/assets/images/' . $normalLogoFile)) ?>" alt="Aksanti Investimentos" class="normal-logo" width="183" height="34" style="max-height:34px">
                  <img src="<?= e(app_url('/assets/images/' . $alternativeLogoFile)) ?>" alt="Aksanti Investimentos" class="alternative-logo" width="183" height="34" style="max-height:34px">
                </a>
              </div>
              <div class="mobile-logo-additions">
                <button type="button" class="aksanti-mobile-search-toggle" data-search-toggle aria-label="<?= e($searchToggleLabel) ?>" aria-expanded="false" aria-controls="aksanti-search-form"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><circle cx="10.8" cy="10.8" r="6.3"></circle><path d="m15.5 15.5 5 5"></path></svg></button>
                <div id="vamtam-megamenu-main-menu-toggle"></div>
              </div>
            </div>
          </div>
          <div class="second-row">
            <div id="menus">
              <nav id="main-menu" aria-label="Navegação principal">
                <a href="#main" title="Saltar para o conteúdo" class="visuallyhidden">Saltar para o conteúdo</a>
                <div id="mega-menu-wrap-menu-header" class="mega-menu-wrap">
                  <div class="mega-menu-toggle"><div class="mega-toggle-blocks-left"></div><div class="mega-toggle-blocks-center"></div><div class="mega-toggle-blocks-right"><div class="mega-toggle-block mega-menu-toggle-animated-block mega-toggle-block-0"><button aria-label="Abrir menu" class="mega-toggle-animated mega-toggle-animated-slider" type="button" aria-expanded="false"><span class="mega-toggle-animated-box"><span class="mega-toggle-animated-inner"></span></span></button></div></div></div>
                  <ul id="mega-menu-menu-header" class="mega-menu max-mega-menu mega-menu-horizontal mega-no-js" data-event="hover_intent" data-effect="slide" data-effect-speed="200" data-effect-mobile="disabled" data-effect-speed-mobile="0" data-mobile-force-width="false" data-second-click="go" data-document-click="collapse" data-vertical-behaviour="accordion" data-breakpoint="900" data-mobile-state="collapse_all" data-mobile-direction="vertical" data-hover-intent-timeout="300" data-hover-intent-interval="100">
                    <li class="mega-menu-item mega-menu-item-type-custom mega-menu-item-object-custom <?= $isHomePage ? 'mega-current-menu-item mega-current_page_item' : '' ?> mega-menu-item-home mega-align-bottom-left mega-menu-flyout"><a class="mega-menu-link" href="<?= e(app_url('/')) ?>">Inicial</a></li>
                    <li class="mega-menu-item mega-menu-item-type-post_type mega-menu-item-object-page mega-menu-item-has-children <?= $isCompanyPage ? 'mega-current-menu-item mega-current_page_item' : '' ?> mega-align-bottom-left mega-menu-flyout"><a class="mega-menu-link" href="<?= e(app_url('/about/')) ?>" aria-expanded="false">Quem somos<span class="mega-indicator" aria-hidden="true"></span></a>
                      <ul class="mega-sub-menu">
                        <li class="mega-menu-item"><a class="mega-menu-link" href="<?= e(app_url('/about/')) ?>">Visão geral</a></li>
                        <li class="mega-menu-item"><a class="mega-menu-link" href="<?= e(app_url('/about/people/')) ?>">Nossa equipa</a></li>
                        <li class="mega-menu-item"><a class="mega-menu-link" href="<?= e(app_url('/clientes/')) ?>">Clientes e parceiros</a></li>
                        <li class="mega-menu-item"><a class="mega-menu-link" href="<?= e(app_url('/actualizacoes/')) ?>">Notícias e projectos</a></li>
                        <li class="mega-menu-item"><a class="mega-menu-link" href="<?= e(app_url('/contact/')) ?>">Entre em contacto</a></li>
                        <li class="mega-menu-item"><a class="mega-menu-link" href="<?= e(app_url('/careers/')) ?>">Carreiras</a></li>
                      </ul>
                    </li>
                    <li class="mega-menu-item mega-menu-item-type-custom mega-menu-item-object-custom mega-menu-item-has-children <?= $isServicePage ? 'mega-current-menu-item mega-current_page_item' : '' ?> mega-align-bottom-left mega-menu-flyout"><a class="mega-menu-link" href="#" aria-expanded="false">O que fazemos<span class="mega-indicator" aria-hidden="true"></span></a>
                      <ul class="mega-sub-menu">
                        <li class="mega-menu-item"><a class="mega-menu-link" href="<?= e(app_url('/services/strategy/')) ?>">Aksanti Consulting</a></li>
                        <li class="mega-menu-item"><a class="mega-menu-link" href="<?= e(app_url('/audit-and-evaluation/')) ?>">Train Test</a></li>
                        <li class="mega-menu-item"><a class="mega-menu-link" href="<?= e(app_url('/services/corporate-finance-restructuring/')) ?>">Aksanti Tech</a></li>
                        <li class="mega-menu-item"><a class="mega-menu-link" href="<?= e(app_url('/taxes-and-efficiency/')) ?>">Aksanti Education</a></li>
                      </ul>
                    </li>
                    <li class="mega-menu-item mega-align-bottom-left aksanti-search-item"><button type="button" class="mega-menu-link aksanti-search-toggle" data-search-toggle aria-label="<?= e($searchToggleLabel) ?>" aria-expanded="false" aria-controls="aksanti-search-form"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><circle cx="10.8" cy="10.8" r="6.3"></circle><path d="m15.5 15.5 5 5"></path></svg></button></li>
                    <li class="mega-menu-item aksanti-language-item"><label class="visuallyhidden" for="aksanti-language-switcher">Idioma do site</label><select id="aksanti-language-switcher" data-language-switcher aria-label="Idioma do site"><option value="pt" <?= app_locale() === 'pt' ? 'selected' : '' ?>>PT</option><option value="en" <?= app_locale() === 'en' ? 'selected' : '' ?>>EN</option><option value="fr" <?= app_locale() === 'fr' ? 'selected' : '' ?>>FR</option></select></li>
                  </ul>
                  <form id="aksanti-search-form" class="aksanti-search-panel" action="<?= e(app_url('/pesquisa/')) ?>" method="get" role="search" hidden>
                    <button type="button" class="aksanti-search-close" data-search-close aria-label="<?= e($searchCloseLabel) ?>"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M5 5l14 14M19 5 5 19"></path></svg></button>
                    <label class="visuallyhidden" for="aksanti-search-input"><?= e($searchLocale === 'en' ? 'Search the site' : ($searchLocale === 'fr' ? 'Rechercher sur le site' : 'Pesquisar no site')) ?></label>
                    <input id="aksanti-search-input" type="search" name="q" placeholder="<?= e($searchPlaceholder) ?>" value="<?= e(($pageType ?? '') === 'search' ? ($pageData['query'] ?? '') : '') ?>" autocomplete="off">
                    <button type="submit">Pesquisar</button>
                    <?php
                    $quickSearchTerms = [
                        'pt' => ['Consultoria estratégica', 'Auditoria', 'Formação profissional', 'Tecnologia', 'Finanças', 'Notícias e projectos', 'Carreiras'],
                        'en' => ['Consulting', 'Audit', 'Professional training', 'Technology', 'Finance', 'News and projects', 'Careers'],
                        'fr' => ['Conseil', 'Audit', 'Formation professionnelle', 'Technologie', 'Finance', 'Actualités et projets', 'Carrières'],
                    ][$siteLocale] ?? ['Consultoria estratégica', 'Auditoria', 'Formação profissional', 'Tecnologia', 'Finanças', 'Notícias e projectos', 'Carreiras'];
                    ?>
                    <div class="aksanti-search-suggestions" aria-label="Sugestões de pesquisa rápida">
                      <span>Pesquisas rápidas</span>
                      <?php foreach ($quickSearchTerms as $term): ?>
                      <a href="<?= e(app_url('/pesquisa/') . '?' . http_build_query(['q' => $term, 'lang' => $siteLocale])) ?>"><?= e($term) ?></a>
                      <?php endforeach; ?>
                    </div>
                  </form>
                  <div class="mobile-top-bar"><?php require __DIR__ . '/../components/topbar.php'; ?></div>
                </div>
              </nav>
            </div>
          </div>
        </div>
      </div>
    </header>
  </div>
  <div id="page" class="main-container">
<?php if (!empty($showHeroSlider) && $isHomePage): ?>
    <header class="header-middle type-slider">
      <div id="header-slider-container" class="revslider"><div class="header-slider-wrapper"><?= $heroMarkup ?? '' ?></div></div>
    </header>
<?php endif; ?>
