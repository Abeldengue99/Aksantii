<?php
declare(strict_types=1);

require_once __DIR__ . '/backend/src/Support/helpers.php';

header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('X-Frame-Options: SAMEORIGIN');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data: blob:; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://use.fontawesome.com; font-src 'self' data: https://fonts.gstatic.com https://use.fontawesome.com; script-src 'self' 'unsafe-inline' 'unsafe-eval' blob:; frame-src https://maps.google.com https://www.google.com; form-action 'self'; base-uri 'self'; frame-ancestors 'self'");

$path = app_request_path();

function aksanti_load_public_detail(string $type, string $slug): ?array
{
    require_once __DIR__ . '/backend/src/Database/Connection.php';
    $pdo = \Aksanti\Database\Connection::make();
    if ($type === 'post') {
        $sql = "SELECT id, title, slug, category, summary, body, translations, cover_image, demo_enabled, published_at, created_at
                FROM posts WHERE slug = :slug AND status = 'published' AND published_at <= NOW() LIMIT 1";
        $fields = ['title', 'summary', 'body'];
    } else {
        $sql = "SELECT id, title, slug, department, location, employment_type, summary, body, translations, cover_image, closing_at, published_at
                FROM vacancies WHERE slug = :slug AND status = 'published' AND published_at <= NOW()
                  AND (closing_at IS NULL OR closing_at >= NOW()) LIMIT 1";
        $fields = ['title', 'summary', 'body', 'department', 'location', 'employment_type'];
    }

    $statement = $pdo->prepare($sql);
    $statement->execute(['slug' => $slug]);
    $row = $statement->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        return null;
    }

    $translations = $row['translations'] ?? [];
    if (is_string($translations)) {
        $translations = json_decode($translations, true) ?: [];
    }
    $locale = app_locale();
    if ($locale !== 'pt') {
        $localized = is_array($translations[$locale] ?? null) ? $translations[$locale] : [];
        foreach ($fields as $field) {
            if (!isset($row[$field]) || !is_string($row[$field]) || $row[$field] === '') {
                continue;
            }
            $sourceValue = $row[$field];
            $localizedValue = trim((string) ($localized[$field] ?? ''));
            $catalogValue = app_translate_string($sourceValue, $locale);
            $catalogLocalizedValue = $localizedValue !== '' ? app_translate_string($localizedValue, $locale) : '';
            $row[$field] = $catalogValue !== $sourceValue
                ? $catalogValue
                : ($catalogLocalizedValue !== '' && $catalogLocalizedValue !== $localizedValue
                    ? $catalogLocalizedValue
                    : ($localizedValue !== '' ? $localizedValue : $sourceValue));
        }
    }
    unset($row['translations']);

    foreach (['published_at', 'created_at', 'closing_at'] as $dateField) {
        if (!empty($row[$dateField])) {
            try {
                $row[$dateField] = (new DateTimeImmutable((string) $row[$dateField]))
                    ->setTimezone(new DateTimeZone('UTC'))
                    ->format('Y-m-d\\TH:i:s\\Z');
            } catch (Throwable $exception) {
                $row[$dateField] = null;
            }
        }
    }
    $row['cover_url'] = aksanti_public_image_url((string) ($row['cover_image'] ?? ''));
    return $row;
}

function aksanti_public_image_url(string $image): string
{
    if ($image === '') {
        return '';
    }
    if (preg_match('~^https?://~i', $image) === 1) {
        return $image;
    }
    $path = strpos($image, 'assets/') === 0
        ? '/' . $image
        : (strpos($image, 'uploads/') === 0 ? '/' . $image : '/uploads/' . ltrim($image, '/'));
    $segments = explode('/', $path);
    $path = implode('/', array_map('rawurlencode', $segments));
    return app_url($path);
}

if ($path === '/api' || strpos($path, '/api/') === 0) {
    require_once __DIR__ . '/backend/bootstrap.php';
    try {
        (new \Aksanti\Http\ApiKernel())->handle();
    } catch (Throwable $exception) {
        error_log('[Aksanti API bootstrap] ' . $exception->getMessage());
        \Aksanti\Http\Response::json(['error' => ['message' => 'A API não conseguiu ligar à base de dados.']], 500);
    }
    exit;
}

if ($path === '/admin' || $path === '/admin/') {
    require __DIR__ . '/frontend/views/admin.php';
    exit;
}

$siteLocale = app_locale();
if ($siteLocale !== 'pt') {
    ob_start('app_translate_markup');
}

if ($path === '/') {
    require __DIR__ . '/frontend/views/home.php';
    exit;
}

if ($path === '/pesquisa' || $path === '/pesquisa/') {
    $query = trim((string) ($_GET['q'] ?? ''));
    $pageTitle = $query !== '' ? 'Pesquisa: ' . $query : 'Pesquisa';
    $pageDescription = 'Pesquise páginas, notícias e projectos da Aksanti Investimentos.';
    $pageType = 'search';
    $pageData = [
        'title' => 'Pesquisa',
        'eyebrow' => 'Pesquisar no site',
        'lead' => $query !== '' ? 'Resultados para: ' . $query : 'Introduza um termo para encontrar informação no site.',
        'query' => $query,
        'image' => 'Banner_Aksanty_02.jpg',
        'image_alt' => 'Aksanti Investimentos',
    ];
    $bodyClass = 'wp-singular page-template-default page wp-custom-logo wp-embed-responsive wp-theme-vamtam-consulting theme-vamtam-consulting fl-builder fl-builder-lite-2-9-2-1 fl-no-js woocommerce-no-js mega-menu-menu-header full header-layout-logo-menu sticky-header-type-over no-page-header no-middle-header responsive-layout sticky-header layout-full tribe-theme-vamtam-consulting';
    require __DIR__ . '/frontend/views/standard-page.php';
    exit;
}

if ($path === '/actualizacoes' || $path === '/actualizacoes/') {
    $pageTitle = 'Notícias e projectos';
    $pageDescription = 'Notícias, iniciativas e lançamentos de projectos da Aksanti Investimentos.';
    $bodyClass = 'wp-singular page-template-default page wp-custom-logo wp-embed-responsive wp-theme-vamtam-consulting theme-vamtam-consulting fl-builder fl-no-js mega-menu-menu-header full header-layout-logo-menu sticky-header-type-over responsive-layout sticky-header layout-full';
    $pageType = 'updates';
    require __DIR__ . '/frontend/views/standard-page.php';
    exit;
}

if ($path === '/clientes' || $path === '/clientes/') {
    $pageTitle = 'Clientes e parceiros';
    $pageDescription = 'Conheça alguns dos clientes e parceiros da Aksanti Investimentos.';
    $bodyClass = 'wp-singular page-template-default page wp-custom-logo wp-embed-responsive wp-theme-vamtam-consulting theme-vamtam-consulting fl-builder fl-no-js mega-menu-menu-header full header-layout-logo-menu sticky-header-type-over responsive-layout sticky-header layout-full';
    $pageType = 'clients';
    $pageData = [
        'title' => 'Clientes e parceiros',
        'eyebrow' => 'Relações de confiança',
        'lead' => 'Conheça algumas das organizações que confiam na Aksanti.',
        'image' => 'Banner_Aksanty_02.jpg',
        'image_alt' => 'Aksanti Investimentos e os seus parceiros',
    ];
    require __DIR__ . '/frontend/views/standard-page.php';
    exit;
}

if (preg_match('#^/actualizacoes/([a-z0-9-]+)/?$#', $path, $matches) === 1) {
    $postSlug = rawurldecode($matches[1]);
    $pageTitle = 'Publicação';
    $pageDescription = 'Notícias e projectos da Aksanti Investimentos.';
    $pageType = 'post';
    try {
        $pageData = aksanti_load_public_detail('post', $postSlug);
    } catch (Throwable $exception) {
        error_log('[Aksanti post SEO render] ' . $exception->getMessage());
        $pageData = null;
    }
    if ($pageData === null) {
        http_response_code(404);
        $pageData = [];
    } else {
        $pageTitle = (string) $pageData['title'];
        $summary = trim((string) ($pageData['summary'] ?? ''));
        if ($summary !== '') {
            $pageDescription = $summary;
        }
    }
    require __DIR__ . '/frontend/views/post.php';
    exit;
}

if (in_array($path, ['/careers', '/careers/', '/carreiras', '/carreiras/'], true)) {
    $pageTitle = 'Carreiras';
    $pageDescription = 'Consulte as vagas abertas na Aksanti Investimentos.';
    $pageType = 'careers';
    $bodyClass = 'wp-singular page-template-default page wp-custom-logo wp-embed-responsive wp-theme-vamtam-consulting theme-vamtam-consulting fl-builder fl-no-js mega-menu-menu-header full header-layout-logo-menu sticky-header-type-over responsive-layout sticky-header layout-full';
    $pageData = [
        'title' => 'Carreiras',
        'eyebrow' => 'Faça parte da equipa',
        'lead' => 'Conheça as oportunidades de carreira abertas na Aksanti.',
        'image' => 'Banner_Aksanty_Team.webp',
        'image_alt' => 'Equipa Aksanti',
    ];
    require __DIR__ . '/frontend/views/standard-page.php';
    exit;
}

if (preg_match('#^/(?:careers|carreiras)/([a-z0-9-]+)/?$#', $path, $matches) === 1) {
    $vacancySlug = rawurldecode($matches[1]);
    $pageTitle = 'Vaga de emprego';
    $pageDescription = 'Detalhes e candidatura a uma vaga na Aksanti Investimentos.';
    $pageType = 'vacancy';
    try {
        $pageData = aksanti_load_public_detail('vacancy', $vacancySlug);
    } catch (Throwable $exception) {
        error_log('[Aksanti vacancy SEO render] ' . $exception->getMessage());
        $pageData = null;
    }
    if ($pageData === null) {
        http_response_code(404);
        $pageData = [];
    } else {
        $pageTitle = (string) $pageData['title'];
        $summary = trim((string) ($pageData['summary'] ?? ''));
        if ($summary !== '') {
            $pageDescription = $summary;
        }
    }
    require __DIR__ . '/frontend/views/vacancy.php';
    exit;
}

$pages = [
    '/about' => [
        'layout_id' => '11410', 'variant' => 'about', 'source_file' => 'about.html',
        'pageTitle' => 'Quem somos', 'pageDescription' => 'Conheça a Aksanti Investimentos, Lda.',
        'title' => 'Quem somos', 'eyebrow' => 'A nossa empresa',
        'lead' => 'A Aksanti Investimentos, Lda. é uma empresa angolana com sede na Província do Huambo. Acreditamos que o futuro das organizações depende da sua capacidade de se adaptar, inovar e crescer de forma sustentável.',
        'image' => 'Banner_Aksanty_02.jpg', 'image_alt' => 'Aksanti Investimentos',
        'paragraphs' => [
            'Com uma equipa multidisciplinar de especialistas em Contabilidade, Auditoria, Finanças, Gestão de Risco, Data Analytics, Inteligência Artificial, Machine Learning e IT, reunimos profissionais com experiência comprovada em projectos de grande impacto para empresas privadas e instituições públicas.',
        ],
        'mission' => 'Oferecer serviços de consultoria e formação personalizados, promovendo inovação e desenvolvimento humano com foco em resultados concretos para empresas e instituições públicas.',
        'vision' => 'Ser uma referência nacional em consultoria e formação, reconhecida pela capacidade de transformar empresas através da tecnologia, dados e capacitação de pessoas.',
        'values' => ['Ética e transparência', 'Inovação contínua', 'Rigor técnico', 'Foco em resultados', 'Desenvolvimento humano'],
        'objectives' => [
            ['Expansão de mercado', 'Expandir a presença de mercado, com foco nos sectores-chave da educação, saúde e finanças.'],
            ['Parceiro estratégico', 'Posicionar a Aksanti como parceiro de confiança em soluções de Data Analytics e consultoria estratégica.'],
            ['Capacitação local', 'Fortalecer a capacitação local através de formação especializada e empoderamento tecnológico.'],
            ['Transformação digital', 'Promover a transformação digital e a eficiência operacional nas organizações clientes.'],
        ],
        'market_segments' => [
            ['Sector Corporativo', 'Bancos, seguradoras, hospitais, clínicas, universidades e escolas.'],
            ['Governo e Sector Público', 'Ministérios da Saúde, Educação e Finanças.'],
            ['PMEs e ONGs', 'Organizações em processo de digitalização, reestruturação e capacitação.'],
        ],
        'target_audiences' => [
            'Tomadores de Decisão: CEOs, CFOs, Directores de TI, Gestores Operacionais, Reitores e Directores-Gerais.',
            'Profissionais que buscam o aprimoramento de competências práticas em finanças, TI e análise de dados.',
        ],
        'contact_cta' => 'Agende uma reunião com a equipa executiva e conheça como podemos apoiar o desenvolvimento sustentável da sua organização.',
        'methodology' => [
            ['Diagnóstico inicial', 'Levantamento da situação do cliente, identificando necessidades, riscos operacionais e prioridades estratégicas.'],
            ['Planeamento', 'Plano de acção personalizado, com objectivos claros, cronogramas realistas e definição de recursos.'],
            ['Execução', 'Implementação das soluções com rigor técnico e alinhamento com os indicadores definidos.'],
            ['Acompanhamento', 'Monitorização contínua, avaliação de resultados e transferência de conhecimento para a autonomia do cliente.'],
        ],
    ],
    '/about/people' => [
        'layout_id' => '12345', 'variant' => 'team', 'source_file' => 'team.html',
        'pageTitle' => 'Nossa equipa', 'pageDescription' => 'Conheça as áreas de especialização da equipa Aksanti.',
        'title' => 'Nossa equipa', 'eyebrow' => 'Pessoas e conhecimento',
        'lead' => 'A Aksanti reúne especialistas em Contabilidade, Auditoria, Finanças, Gestão de Risco, Data Analytics, Inteligência Artificial, Machine Learning e IT, com experiência comprovada em projectos de grande impacto.',
        'image' => 'Banner_Aksanty_Team.webp', 'image_alt' => 'Equipa Aksanti',
        'paragraphs' => ['A equipa apoia projectos de consultoria, formação e inovação científica nas diferentes unidades da empresa.'],
        'team_summary' => 'Profissionais com sólido background académico e vasta experiência técnica e executiva em mercados internacionais e nacionais de elevado rigor. Os fundadores contam com 7+ anos de experiência internacional cada.',
        'features' => ['Contabilidade e auditoria', 'Finanças e gestão de risco', 'Data Analytics', 'Inteligência Artificial e Machine Learning', 'Tecnologias de informação'],
        'leaders' => [],
    ],
    '/contact' => [
        'layout_id' => '11412', 'variant' => 'contact', 'source_file' => 'contact.html',
        'pageTitle' => 'Entre em contacto', 'pageDescription' => 'Contacte a Aksanti Investimentos no Huambo, Angola.',
        'title' => 'Entre em contacto', 'eyebrow' => 'Fale connosco',
        'lead' => 'Agende uma reunião com a nossa equipa executiva e descubra como a Aksanti pode apoiar a sua organização na redução de custos, transformação digital e gestão financeira inteligente.',
        'image' => 'Banner_Aksanty_Contactos.webp', 'image_alt' => 'Contactos Aksanti',
        'paragraphs' => ['Sede: Huambo (Cidade Baixa), Prédio Águia D’ouro, 1.º andar.'],
        'tax_number' => '5001617885',
        'accreditation' => 'Licenciado pelo INEFOP',
        'registry' => 'Diário da República, III Série, n.º 175, de 15 de Setembro de 2023',
    ],
    '/services/strategy' => [
        'layout_id' => '12350', 'variant' => 'consulting', 'source_file' => 'consulting.html',
        'pageTitle' => 'Aksanti Consulting', 'pageDescription' => 'Consultoria estratégica, operacional, financeira e de tecnologias de informação.',
        'title' => 'Aksanti Consulting', 'eyebrow' => 'Consultoria',
        'lead' => 'Consultoria estratégica, operacional, financeira e de tecnologias de informação.',
        'image' => 'Banner_Aksanty_Consulting_01-2.webp', 'image_alt' => 'Consultoria Aksanti',
        'secondary_image' => 'Banner_Aksanty_Consulting.webp', 'secondary_alt' => 'Aksanti Consulting',
        'paragraphs' => ['Apoiamos empresas na criação e optimização de processos e serviços e na digitalização integrada, com soluções personalizadas e orientadas para resultados.'],
        'features' => ['Planeamento estratégico e financeiro', 'Auditoria e análise de relatórios financeiros', 'Estruturação de processos e políticas internas', 'Migração e gestão de sistemas de IT', 'Transformação digital e optimização operacional'],
        'service_groups' => [
            ['Estratégia e governação', ['Consultoria estratégica e operacional', 'Planeamento estratégico e financeiro', 'Estruturação de processos e políticas internas']],
            ['Finanças', ['Consultoria financeira', 'Auditoria e análise de relatórios financeiros']],
            ['Tecnologia', ['Consultoria de TI', 'Migração e gestão de sistemas de IT', 'Transformação digital e optimização operacional']],
        ],
        'methodology' => [
            ['Diagnóstico inicial', 'Levantamento detalhado da situação actual do cliente, identificando necessidades, riscos operacionais e prioridades estratégicas de negócio.'],
            ['Planeamento', 'Desenvolvimento de um plano de acção personalizado, com objectivos claros, cronogramas realistas e definição de recursos tecnológicos e financeiros.'],
            ['Execução', 'Implementação eficiente das soluções com rigor técnico e metodológico, alinhadas com os indicadores definidos.'],
            ['Acompanhamento', 'Monitorização contínua, avaliação dos resultados alcançados e transferência de conhecimento para a autonomia do cliente.'],
        ],
        'unit_image' => 'Banner_Aksanty_Consulting.webp', 'unit_image_alt' => 'Aksanti Consulting em sessão de consultoria',
        'differentials' => [
            'Equipa multidisciplinar com experiência nacional e internacional.',
            'Licenciamento oficial pelo INEFOP.',
            'Abordagem prática, inovadora e orientada a resultados.',
            'Experiência em Data Analytics, TI, Auditoria, Contabilidade e Inteligência Artificial.',
            'Experiência combinada em projectos de alto impacto.',
        ],
        'value_proposition' => 'A Aksanti posiciona-se como parceira estratégica no desenvolvimento sustentável das organizações, oferecendo soluções que combinam inovação, tecnologia e conhecimento especializado.',
        'value_cards' => [
            ['Optimização de processos', 'Através do mapeamento dos processos, garantindo eficiência operacional, maximizando os lucros e reduzindo os custos.'],
            ['Transformação digital', 'Com base em dados e tecnologias inovadoras, impulsionando a maturidade digital da organização.'],
            ['Capacitação profissional', 'Formações práticas e aplicáveis em áreas financeiras, TI e análise de dados.'],
            ['Gestão financeira inteligente', 'Melhoria contínua dos processos de gestão e suporte analítico para a tomada de decisão.'],
            ['Competitividade e inovação', 'Aumento da eficácia organizacional e reforço da posição de mercado.'],
        ],
        'methodology_lead' => 'Adoptamos uma abordagem estruturada em quatro etapas, orientada a resultados e desenhada para garantir transparência, rigor técnico e impacto sustentável.',
        'why_metrics' => [
            ['compliance', '100%', 'Conformidade legal e INEFOP'],
            ['business_units', '4', 'Unidades de negócio especializadas'],
            ['coverage', '360°', 'Cobertura: finanças, AI e gestão'],
            ['local_impact', '∞', 'Impacto no crescimento local'],
        ],
    ],
    '/audit-and-evaluation' => [
        'layout_id' => '12505', 'variant' => 'train-test', 'source_file' => 'train-test.html',
        'pageTitle' => 'Train Test', 'pageDescription' => 'Investigação e desenvolvimento de soluções científicas.',
        'title' => 'Train Test', 'eyebrow' => 'Investigação e desenvolvimento',
        'lead' => 'A Train Test transforma investigação e conhecimento científico em soluções tecnológicas aplicáveis ao mercado.',
        'image' => 'Traintest-1.webp', 'image_alt' => 'Investigação e desenvolvimento Train Test',
        'paragraphs' => ['Unidade focada na investigação científica e no desenvolvimento de novas soluções tecnológicas.'],
        'unit_image' => 'Traintest.webp', 'unit_image_alt' => 'Investigação e desenvolvimento Train Test',
        'features' => ['Pesquisa aplicada ao sector empresarial', 'Testes e validação de novas metodologias', 'Desenvolvimento de soluções inovadoras'],
    ],
    '/services/corporate-finance-restructuring' => [
        'layout_id' => '12356', 'variant' => 'tech', 'source_file' => 'tech.html',
        'pageTitle' => 'Aksanti Tech', 'pageDescription' => 'Inovação e soluções de tecnologias de informação da Aksanti Tech.',
        'title' => 'Aksanti Tech', 'eyebrow' => 'Tecnologia',
        'lead' => 'A Aksanti Tech impulsiona a inovação e garante a operação contínua da infraestrutura tecnológica das organizações.',
        'image' => 'banner_TechAksanti_Latest.webp', 'image_alt' => 'Tecnologia Aksanti',
        'secondary_image' => 'Photo_Tech_Latest.webp', 'secondary_alt' => 'Soluções tecnológicas da Aksanti Tech',
        'paragraphs' => ['A unidade impulsiona a inovação tecnológica e garante a operação contínua da infraestrutura digital das empresas.'],
        'unit_image' => 'Photo_Tech_Latest.webp', 'unit_image_alt' => 'Soluções tecnológicas da Aksanti Tech',
        'features' => ['Gestão e monitorização de sistemas de IT', 'Automação de processos', 'Inteligência Artificial e Machine Learning', 'Desenvolvimento e integração de soluções digitais'],
        'service_groups' => [
            ['Sistemas e infraestrutura', ['Gestão e monitorização de sistemas de IT', 'Migração e integração de sistemas']],
            ['Automação e inteligência artificial', ['Automação de processos', 'Inteligência Artificial e Machine Learning']],
            ['Soluções digitais', ['Desenvolvimento de soluções digitais', 'Integração com os processos da organização']],
        ],
        'supporting_sections' => [
            ['title' => 'Segmentos que servimos', 'body' => 'Apoiamos organizações públicas e privadas que pretendem reforçar a gestão dos seus sistemas, automatizar processos e desenvolver soluções digitais.', 'items' => []],
        ],
    ],
    '/taxes-and-efficiency' => [
        'layout_id' => '12507', 'variant' => 'education', 'source_file' => 'education.html',
        'pageTitle' => 'Aksanti Education', 'pageDescription' => 'Formação técnica e profissional licenciada pelo INEFOP.',
        'title' => 'Aksanti Education', 'eyebrow' => 'Educação e formação',
        'lead' => 'A Aksanti Education apoia a capacitação de quadros através de formações técnicas e profissionais em diversas áreas.',
        'image' => 'Banner_Aksanty_Education_01.webp', 'image_alt' => 'Formação Aksanti Education',
        'paragraphs' => ['Capacitamos quadros com formações técnicas e profissionais licenciadas pelo INEFOP, em formatos presenciais e online.'],
        'unit_image' => 'Banner_Aksanty_Education_02.webp', 'unit_image_alt' => 'Formação profissional Aksanti Education',
        'features' => ['Auditoria financeira e interna', 'Elaboração de relatórios', 'Excel avançado', 'Gestão de activos', 'Informática na óptica do utilizador'],
        'service_groups' => [
            ['Auditoria e finanças', ['Auditoria financeira e interna', 'Elaboração de relatórios']],
            ['Gestão e produtividade', ['Excel avançado', 'Gestão de activos']],
            ['Competências digitais', ['Informática na óptica do utilizador']],
        ],
        'supporting_sections' => [
            ['title' => 'Formação profissional licenciada pelo INEFOP', 'body' => 'A Aksanti Education realiza formação técnica e profissional em formatos presenciais e online, com programas adaptados às necessidades de empresas e instituições.', 'items' => []],
            ['title' => 'Formações sob medida', 'body' => 'Os conteúdos e o formato podem ser ajustados aos objectivos das equipas e ao contexto de cada organização.', 'items' => []],
        ],
        'inefop_logo' => 'INEFOP_azul-1-scaled.png', 'inefop_logo_alt' => 'Formação licenciada pelo INEFOP',
    ],
];

$normalizedPath = rtrim($path, '/');
if ($normalizedPath === '') $normalizedPath = '/';
if (isset($pages[$normalizedPath])) {
    $pageData = $pages[$normalizedPath];
    $pageTitle = $pageData['pageTitle'];
    $pageDescription = $pageData['pageDescription'];
    $layoutCssId = $pageData['layout_id'];
    $sourcePageFile = $pageData['source_file'];
    $bodyClass = 'wp-singular page-template-default page page-id-' . $layoutCssId . ' wp-custom-logo wp-embed-responsive wp-theme-vamtam-consulting theme-vamtam-consulting fl-builder fl-builder-lite-2-9-2-1 fl-no-js woocommerce-no-js mega-menu-menu-header mega-menu-overlay-menu full header-layout-logo-menu pagination-load-more sticky-header-type-normal has-page-header no-middle-header no-header-slider responsive-layout sticky-header layout-full tribe-theme-vamtam-consulting';
    $pageType = 'source';
    require __DIR__ . '/frontend/views/source-page.php';
    exit;
}

http_response_code(404);
$pageTitle = 'Página não encontrada';
$pageDescription = 'A página solicitada não existe.';
$pageData = [
    'title' => 'Página não encontrada',
    'eyebrow' => 'Erro 404',
    'lead' => 'A página que procura não está disponível.',
    'image' => 'Banner_Aksanty_02.jpg',
    'image_alt' => 'Aksanti Investimentos',
];
$bodyClass = 'wp-singular page-template-default page wp-custom-logo wp-embed-responsive wp-theme-vamtam-consulting theme-vamtam-consulting fl-builder fl-no-js mega-menu-menu-header full header-layout-logo-menu sticky-header-type-over responsive-layout sticky-header layout-full';
$pageType = 'standard';
require __DIR__ . '/frontend/views/standard-page.php';
