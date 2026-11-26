<?php
$pageTitle = 'Consultoria empresarial, tecnologia e formação em Angola';
$pageDescription = 'Consultoria empresarial no Huambo e em Angola: estratégia, finanças, auditoria, formação profissional, tecnologia e análise de dados.';
$bodyClass = 'home wp-singular page-template-default page page-id-11419 wp-custom-logo wp-embed-responsive wp-theme-vamtam-consulting theme-vamtam-consulting fl-builder fl-builder-lite-2-9-2-1 fl-no-js woocommerce-no-js mega-menu-menu-header full header-layout-logo-menu sticky-header-type-over no-page-header no-middle-header has-header-slider responsive-layout sticky-header layout-full tribe-theme-vamtam-consulting';
$showHeroSlider = true;
$hero = file_get_contents(__DIR__ . '/components/hero-slider.php');
$hero = str_replace('__AKSANTI_SERVICES_URL__', e(app_url('/#aksanti-services')), $hero);
$hero = str_replace('assets/theme/images/dummy.png', app_url('/assets/theme/images/loader-ring.gif'), $hero);
$hero = str_replace('assets/images/', app_url('/assets/images/'), $hero);
$hero = preg_replace('/-100x50(?=\.jpg)/', '', $hero);
$hero = preg_replace('#<script[^>]*>.*?</script>#si', '', $hero);
$hero = str_replace('https://aksanti.xyz/taxes-and-efficiency/', app_url('/taxes-and-efficiency/'), $hero);
$heroMarkup = $hero;
require __DIR__ . '/layout/header.php';
?>
<main id="main-content"><div id="main" role="main" class="vamtam-main layout-full"><div class="page-wrapper"><article id="post-11419" class="full post-11419 page type-page status-publish hentry"><div class="page-content clearfix the-content-parent">
<?php

$builder = file_get_contents(__DIR__ . '/components/home-builder.php');
$builder = str_replace(
    'https://aksanti.xyz/wp-content/uploads/2024/08/',
    app_url('/assets/images/'),
    $builder
);
// The local image set contains the original full-size photos, but not the
// WordPress-generated thumbnail variants. Keep the full-size local source so
// responsive browsers do not select missing srcset URLs on mobile.
$builder = preg_replace('/\\s+(?:sizes|srcset)="[^"]*"/', '', $builder) ?? $builder;
$builder = preg_replace_callback('/href="(\/(?!\/)[^"]*)"/', function (array $match): string {
    return 'href="' . e(app_url($match[1])) . '"';
}, $builder);
$builder = str_replace('https://aksanti.xyz/', app_url('/'), $builder);
$metricMarkup = [
    '<span class="fl-number-int" data-metric-key="sectors">3</span>',
    '<span class="fl-number-int" data-metric-key="clients">4</span>',
    '<span class="fl-number-int" data-metric-key="projects">6</span>',
    '<span class="fl-number-int" data-metric-key="specialists">3</span>',
];
$legacyMetrics = [
    '<span class="fl-number-int"><noscript>3</noscript></span>',
    '<span class="fl-number-int"><noscript>4</noscript></span>',
    '<span class="fl-number-int"><noscript>6</noscript></span>',
    '<span class="fl-number-int"><noscript>7</noscript></span>',
];
$builder = str_replace($legacyMetrics, $metricMarkup, $builder);
echo $builder;
?>
<div id="conteudo-gerido">
</div>
</div></article></div></div></main>
<?php require __DIR__ . '/layout/footer.php'; ?>
