<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/bootstrap.php';

$config = require dirname(__DIR__) . '/config/config.php';
if (($config['environment'] ?? '') !== 'update') {
    fwrite(STDERR, "Este carregamento só pode correr no ambiente de actualização.\n");
    exit(1);
}

$posts = [
    [
        'title' => 'Novo site institucional da Aksanti já está disponível',
        'slug' => 'lancamento-site-institucional-aksanti',
        'category' => 'news',
        'summary' => 'A Aksanti apresenta o seu novo site institucional, com informação actualizada sobre a empresa, as suas unidades, projectos e oportunidades.',
        'body' => "A Aksanti Investimentos, Lda. apresenta o seu novo site institucional. A plataforma reúne informação sobre a empresa e as unidades Aksanti Consulting, Aksanti Education, Aksanti Tech e Train Test.\n\nO site passa também a disponibilizar uma área de notícias e lançamentos, bem como informação sobre oportunidades de emprego. O objectivo é facilitar o contacto com clientes, parceiros e profissionais interessados no trabalho da Aksanti.",
        'cover_image' => 'assets/images/Slide_01_01-1.jpg',
    ],
    [
        'title' => 'Aksanti lança sistema de gestão de pedidos',
        'slug' => 'lancamento-sistema-gestao-pedidos',
        'category' => 'project',
        'summary' => 'Uma nova solução digital organiza o registo e o acompanhamento de pedidos, dando às equipas uma visão mais clara do seu tratamento.',
        'body' => "A Aksanti lança um sistema de gestão de pedidos concebido para apoiar a recepção, o registo e o acompanhamento de solicitações numa plataforma centralizada.\n\nA solução contribui para organizar o fluxo de trabalho, acompanhar o estado dos pedidos e melhorar a visibilidade das tarefas pelas equipas responsáveis.",
        'cover_image' => 'assets/images/banner_TechAksanti_Latest.webp',
    ],
    [
        'title' => 'Aksanti apresenta sistema de gestão de Recursos Humanos',
        'slug' => 'lancamento-sistema-gestao-recursos-humanos',
        'category' => 'project',
        'summary' => 'A nova plataforma apoia a organização de informação e processos de Recursos Humanos num espaço digital integrado.',
        'body' => "A Aksanti apresenta um sistema de gestão de Recursos Humanos desenvolvido para apoiar a organização digital dos processos da área.\n\nA plataforma oferece às equipas um ponto central para gerir informação de Recursos Humanos e acompanhar os respectivos processos, com foco em organização, acesso e controlo.",
        'cover_image' => 'assets/images/Especialistas_01.webp',
    ],
];

$pdo = \Aksanti\Database\Connection::make();
$insert = $pdo->prepare(
    "INSERT INTO posts (title, slug, category, summary, body, cover_image, status, published_at)
     VALUES (:title, :slug, :category, :summary, :body, :cover_image, 'published', NOW())
     ON CONFLICT (slug) DO NOTHING"
);

$created = 0;
$pdo->beginTransaction();
try {
    foreach ($posts as $post) {
        $insert->execute($post);
        $created += $insert->rowCount();
    }
    $pdo->commit();
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    throw $exception;
}

fwrite(STDOUT, sprintf("Pré-visualização pronta: %d notícia(s)/projecto(s) adicionados; %d já existiam.\n", $created, count($posts) - $created));
