<?php
$pageData = $pageData ?? [];
$sourcePageFile = $sourcePageFile ?? '';
$allowedSourcePages = [
    'about.html',
    'team.html',
    'contact.html',
    'consulting.html',
    'train-test.html',
    'tech.html',
    'education.html',
];

if (!in_array($sourcePageFile, $allowedSourcePages, true)) {
    http_response_code(404);
    exit;
}

$sourcePath = __DIR__ . '/pages/' . $sourcePageFile;
$sourceMarkup = is_file($sourcePath) ? file_get_contents($sourcePath) : false;

if (!is_string($sourceMarkup)) {
    http_response_code(500);
    exit('Não foi possível carregar o conteúdo desta página.');
}

$appOrigin = rtrim(app_url('/'), '/');
$assetBase = rtrim(app_url('/assets/images/'), '/');
$sourceMarkup = str_replace(
    ['__AKSANTI_APP_ORIGIN__', '__AKSANTI_ASSET_BASE__'],
    [$appOrigin, $assetBase],
    $sourceMarkup
);

$loadForm = static function (string $fileName, string $subject): string {
    $formPath = __DIR__ . '/pages/forms/' . $fileName;
    $formMarkup = is_file($formPath) ? file_get_contents($formPath) : false;

    if (!is_string($formMarkup)) {
        return '';
    }

    $attributes = 'data-footer-mailto data-mail-subject="' . e($subject) . '"';
    return preg_replace('/<form(?=[\s>])/', '<form ' . $attributes, $formMarkup, 1) ?? $formMarkup;
};

$sourceMarkup = str_replace(
    ['__AKSANTI_REQUEST_FORM__', '__AKSANTI_CONTACT_FORM__'],
    [
        $loadForm('request.html', 'Contacto pelo site da Aksanti'),
        $loadForm('contact.html', 'Contacto pelo site da Aksanti'),
    ],
    $sourceMarkup
);

$replaceElementContents = static function (string $markup, string $tag, string $needle, string $replacement): string {
    $needlePosition = strpos($markup, $needle);
    if ($needlePosition === false) {
        return $markup;
    }

    $openingPosition = strrpos(substr($markup, 0, $needlePosition), '<' . $tag);
    if ($openingPosition === false) {
        return $markup;
    }

    $openingEnd = strpos($markup, '>', $openingPosition);
    $closingPosition = strpos($markup, '</' . $tag . '>', $needlePosition);
    if ($openingEnd === false || $closingPosition === false) {
        return $markup;
    }

    return substr($markup, 0, $openingEnd + 1)
        . $replacement
        . substr($markup, $closingPosition);
};

if (($pageData['variant'] ?? '') === 'about') {
    $sourceMarkup = $replaceElementContents(
        $sourceMarkup,
        'h4',
        'Oferecer serviços personalizados',
        '<span style="font-weight: 400;">' . e($pageData['mission'] ?? '') . '</span>'
    );
    $sourceMarkup = $replaceElementContents(
        $sourceMarkup,
        'h4',
        'Capacitar as empresas e instituições angolanas',
        e($pageData['vision'] ?? '')
    );

    foreach (($pageData['market_segments'] ?? []) as $segment) {
        $needle = match ($segment[0] ?? '') {
            'Sector Corporativo' => 'Setor Corporativo',
            'Governo e Sector Público' => 'Governo e Setor Público',
            'PMEs e ONGs' => 'PMEs e ONGs',
            default => '',
        };

        if ($needle !== '') {
            $sourceMarkup = $replaceElementContents(
                $sourceMarkup,
                'li',
                $needle,
                '<b>' . e($segment[0]) . '</b><span style="font-weight: 400;">: ' . e($segment[1]) . '</span>'
            );
        }
    }

    foreach (($pageData['target_audiences'] ?? []) as $index => $audience) {
        $needle = $index === 0 ? 'Tomadores de decisão:' : 'Profissionais em busca';
        $sourceMarkup = $replaceElementContents(
            $sourceMarkup,
            'li',
            $needle,
            '<span style="font-weight: 400;">' . e($audience) . '</span>'
        );
    }

    foreach ([
        '<!-- aksanti-about-purpose-content -->' => 'about-purpose-content.php',
        '<!-- aksanti-about-founders-content -->' => 'about-founders-content.php',
    ] as $contentMarker => $componentFile) {
        if (strpos($sourceMarkup, $contentMarker) === false) {
            continue;
        }

        ob_start();
        require __DIR__ . '/components/' . $componentFile;
        $componentMarkup = ob_get_clean();
        $sourceMarkup = str_replace($contentMarker, $componentMarkup, $sourceMarkup);
    }
}

if (($pageData['variant'] ?? '') === 'consulting') {
    $contentMarker = '<!-- aksanti-consulting-why-content -->';
    if (strpos($sourceMarkup, $contentMarker) !== false) {
        ob_start();
        require __DIR__ . '/components/consulting-why-content.php';
        $componentMarkup = ob_get_clean();
        $sourceMarkup = str_replace($contentMarker, $componentMarkup, $sourceMarkup);
    }
}

if (($pageData['variant'] ?? '') === 'education') {
    $sourceMarkup = $replaceElementContents(
        $sourceMarkup,
        'li',
        'Gestão de arquivos',
        e('Gestão de Ativos')
    );
}

if (($pageData['variant'] ?? '') === 'team') {
    $sourceMarkup = $replaceElementContents(
        $sourceMarkup,
        'p',
        'Somos uma equipa jovem',
        e($pageData['team_summary'] ?? '')
    );
}

if (in_array(($pageData['variant'] ?? ''), ['team', 'contact'], true)) {
    $heroLead = trim((string) ($pageData['lead'] ?? ''));
    if ($heroLead !== '') {
        $sourceMarkup = preg_replace_callback(
            '~</h1>~i',
            static fn (array $match): string => $match[0]
                . "\n<div class=\"desc aksanti-source-hero-lead\" style=\"color:#ffffff\"><p>"
                . e($heroLead)
                . '</p></div>',
            $sourceMarkup,
            1
        ) ?? $sourceMarkup;
    }
}

$contentMarker = '<!-- aksanti-page-content -->';
$contentPosition = strpos($sourceMarkup, $contentMarker);
if ($contentPosition === false) {
    http_response_code(500);
    exit('A estrutura desta página está incompleta.');
}

$sourceHeader = substr($sourceMarkup, 0, $contentPosition);
$sourceContent = substr($sourceMarkup, $contentPosition + strlen($contentMarker));

require __DIR__ . '/layout/header.php';
?>
<?= $sourceHeader ?>
<main id="main-content">
  <div id="main" role="main" class="vamtam-main layout-full">
    <div class="page-wrapper">
      <article id="post-<?= e($layoutCssId ?? '11419') ?>" class="full page type-page">
        <div class="page-content clearfix the-content-parent">
          <?= $sourceContent ?>
        </div>
      </article>
    </div>
  </div>
</main>
<?php require __DIR__ . '/layout/footer.php'; ?>
