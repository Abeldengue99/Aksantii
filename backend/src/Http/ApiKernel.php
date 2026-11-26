<?php
declare(strict_types=1);

namespace Aksanti\Http;

use Aksanti\Repositories\AdminRepository;
use Aksanti\Repositories\AdminInsightsRepository;
use Aksanti\Repositories\AnalyticsRepository;
use Aksanti\Repositories\ClientRepository;
use Aksanti\Repositories\DemoRequestRepository;
use Aksanti\Repositories\MetricRepository;
use Aksanti\Repositories\PostRepository;
use Aksanti\Repositories\VacancyRepository;
use Aksanti\Repositories\VacancyApplicationRepository;
use Aksanti\Security\Auth;
use Aksanti\Services\PostService;
use Aksanti\Services\DeepLTranslator;
use Aksanti\Services\SmtpMailer;
use DateTimeImmutable;
use DateTimeZone;
use Throwable;

final class ApiKernel
{
    private PostRepository $posts;
    private VacancyRepository $vacancies;
    private MetricRepository $metrics;
    private ClientRepository $clients;
    private Auth $auth;
    private PostService $postService;
    private DemoRequestRepository $demoRequests;
    private VacancyApplicationRepository $applications;
    private SmtpMailer $mailer;
    private DeepLTranslator $translator;
    private AdminInsightsRepository $insights;
    private AnalyticsRepository $analytics;

    public function __construct()
    {
        $pdo = \app_db();
        $this->posts = new PostRepository($pdo);
        $this->vacancies = new VacancyRepository($pdo);
        $this->metrics = new MetricRepository($pdo);
        $this->clients = new ClientRepository($pdo);
        $this->auth = new Auth(new AdminRepository($pdo));
        $this->postService = new PostService($this->posts);
        $this->demoRequests = new DemoRequestRepository($pdo);
        $this->applications = new VacancyApplicationRepository($pdo);
        $this->insights = new AdminInsightsRepository($pdo);
        $this->analytics = new AnalyticsRepository($pdo);
        $config = require dirname(__DIR__, 2) . '/config/config.php';
        $this->mailer = new SmtpMailer($config['mail'] ?? []);
        $this->translator = new DeepLTranslator($config['translation'] ?? []);
    }

    public function handle(): void
    {
        try {
            $method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
            $path = \app_request_path();

            if ($path === '/api/session' && $method === 'GET') {
                Response::json(['data' => $this->auth->status()]);
                return;
            }
            if ($path === '/api/login' && $method === 'POST') {
                $this->auth->verifyCsrf();
                $input = $this->jsonInput();
                $admin = $this->auth->login((string) ($input['email'] ?? ''), (string) ($input['password'] ?? ''));
                Response::json(['data' => ['admin' => $admin, 'csrf_token' => $this->auth->csrfToken(), 'environment' => APP_ENV]]);
                return;
            }
            if ($path === '/api/logout' && $method === 'POST') {
                $this->auth->requireAdmin();
                $this->auth->verifyCsrf();
                $this->auth->logout();
                Response::json(['data' => ['authenticated' => false]]);
                return;
            }
            if ($path === '/api/admin/translate' && $method === 'POST') {
                $this->auth->requireAdmin();
                $this->auth->verifyCsrf();
                $input = $this->jsonInput();
                $type = (string) ($input['type'] ?? '');
                $field = (string) ($input['field'] ?? '');
                $allowedFields = $type === 'post'
                    ? ['title', 'summary', 'body']
                    : ($type === 'vacancy' ? ['title', 'department', 'location', 'employment_type', 'summary', 'body'] : []);
                $text = trim((string) ($input['text'] ?? ''));
                if (!in_array($field, $allowedFields, true) || $text === '' || mb_strlen($text, 'UTF-8') > 30000) {
                    throw new HttpException(422, 'Preencha um campo em português com até 30 000 caracteres.');
                }
                Response::json(['data' => ['translations' => $this->translator->translateBoth($text)]]);
                return;
            }

            if ($path === '/api/posts' && $method === 'GET') {
                $limit = min(24, max(1, (int) ($_GET['limit'] ?? 12)));
                $offset = min(1000, max(0, (int) ($_GET['offset'] ?? 0)));
                $category = (string) ($_GET['category'] ?? '');
                if ($category !== '' && !in_array($category, ['news', 'project'], true)) {
                    throw new HttpException(422, 'Categoria inválida.');
                }
                Response::json(['data' => $this->presentPublicRows($this->posts->published($category, $limit, $offset), ['title', 'summary', 'body'])]);
                return;
            }
            if ($path === '/api/demo-requests' && $method === 'POST') {
                $input = $this->jsonInput();
                if (trim((string) ($input['website'] ?? '')) !== '') {
                    Response::json(['data' => ['received' => true]], 201);
                    return;
                }
                $slug = trim((string) ($input['post_slug'] ?? ''));
                if (preg_match('/^[a-z0-9-]{1,190}$/', $slug) !== 1) {
                    throw new HttpException(422, 'Seleccione um projecto válido.');
                }
                $post = $this->posts->findPublishedBySlug($slug);
                if ($post === null || $post['category'] !== 'project' || !filter_var($post['demo_enabled'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
                    throw new HttpException(404, 'Este projecto não está a receber pedidos de demonstração.');
                }
                $request = $this->validateDemoRequest($input);
                if ($this->demoRequests->submittedRecently($request['contact_email'])) {
                    throw new HttpException(429, 'Já recebemos um pedido recente com este e-mail. Tente novamente mais tarde.');
                }
                $this->demoRequests->create((int) $post['id'], $request);
                $this->analytics->recordConversion('demo_requests', (int) $post['id'], '/actualizacoes/' . $post['slug'] . '/', \app_locale());
                try {
                    $this->mailer->sendDemoRequest($request, $post);
                } catch (Throwable $mailException) {
                    error_log('[Aksanti demo request email] ' . $mailException->getMessage());
                    throw new HttpException(503, 'O pedido foi registado, mas não foi possível notificar a equipa por e-mail agora. Contacte geral@aksanti.xyz.');
                }
                Response::json(['data' => ['received' => true, 'email_sent' => true]], 201);
                return;
            }
            if ($path === '/api/vacancy-applications' && $method === 'POST') {
                $contentType = strtolower((string) ($_SERVER['CONTENT_TYPE'] ?? ''));
                $input = str_starts_with($contentType, 'multipart/form-data') ? $_POST : $this->jsonInput();
                if (trim((string) ($input['website'] ?? '')) !== '') {
                    Response::json(['data' => ['received' => true]], 201);
                    return;
                }
                $slug = trim((string) ($input['vacancy_slug'] ?? ''));
                if (preg_match('/^[a-z0-9-]{1,190}$/', $slug) !== 1) {
                    throw new HttpException(422, 'Seleccione uma vaga válida.');
                }
                $vacancy = $this->vacancies->findPublicBySlug($slug);
                if ($vacancy === null) {
                    throw new HttpException(404, 'Esta vaga já não está disponível.');
                }
                $application = $this->validateVacancyApplication($input);
                $uploads = array_values(array_filter([
                    $this->applicationUpload('cv', ['pdf', 'doc', 'docx']),
                    $this->applicationUpload('certificate', ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png']),
                ]));
                $storedFiles = [];
                try {
                    foreach ($uploads as $upload) {
                        $storedFiles[] = $this->storePrivateApplicationFile($upload);
                    }
                    foreach ($storedFiles as $stored) {
                        $application[$stored['field'] . '_storage_key'] = $stored['key'];
                        $application[$stored['field'] . '_original_name'] = $stored['name'];
                        $application['attachments'][] = ['path' => $stored['path'], 'name' => $stored['name'], 'mime' => $stored['mime']];
                    }
                    $application['attachments'] = $application['attachments'] ?? [];
                    $this->applications->create((int) $vacancy['id'], $application);
                } catch (Throwable $exception) {
                    foreach ($storedFiles as $stored) {
                        if (is_file($stored['path'])) @unlink($stored['path']);
                    }
                    throw $exception;
                }
                $this->analytics->recordConversion('applications', (int) $vacancy['id'], '/careers/' . $vacancy['slug'], \app_locale());
                try {
                    $this->mailer->sendVacancyApplication($application, $vacancy);
                } catch (Throwable $mailException) {
                    error_log('[Aksanti vacancy application email] ' . $mailException->getMessage());
                    throw new HttpException(503, 'Não foi possível enviar a candidatura por e-mail agora. Contacte geral@aksanti.xyz.');
                }
                Response::json(['data' => ['received' => true, 'email_sent' => true]], 201);
                return;
            }
            if ($path === '/api/metrics' && $method === 'GET') {
                Response::json(['data' => $this->presentPublicRows($this->metrics->publicList(), ['label'])]);
                return;
            }
            if ($path === '/api/clients' && $method === 'GET') {
                Response::json(['data' => $this->presentPublicRows($this->clients->publicList(), ['sector'])]);
                return;
            }
            if ($path === '/api/vacancies' && $method === 'GET') {
                Response::json(['data' => $this->presentPublicRows($this->vacancies->publicList(), ['title', 'department', 'location', 'employment_type', 'summary', 'body'])]);
                return;
            }
            if (preg_match('#^/api/posts/([a-z0-9-]+)$#', $path, $matches) === 1 && $method === 'GET') {
                $post = $this->posts->findPublishedBySlug($matches[1]);
                if ($post === null) {
                    throw new HttpException(404, 'Esta publicação não foi encontrada.');
                }
                Response::json(['data' => $this->presentPublic($post, ['title', 'summary', 'body'])]);
                return;
            }
            if (preg_match('#^/api/vacancies/([a-z0-9-]+)$#', $path, $matches) === 1 && $method === 'GET') {
                $vacancy = $this->vacancies->findPublicBySlug($matches[1]);
                if ($vacancy === null) {
                    throw new HttpException(404, 'Esta vaga não foi encontrada.');
                }
                Response::json(['data' => $this->presentPublic($vacancy, ['title', 'department', 'location', 'employment_type', 'summary', 'body'])]);
                return;
            }

            if (str_starts_with($path, '/api/admin/')) {
                $this->auth->requireAdmin();
                if ($path === '/api/admin/analytics' && $method === 'GET') {
                    Response::json(['data' => $this->analytics->summary((int) ($_GET['days'] ?? 30))]);
                    return;
                }
                if ($path === '/api/admin/inbox' && $method === 'GET') {
                    $items = $this->insights->inbox();
                    foreach ($items as &$item) {
                        $item['cv_url'] = !empty($item['cv_storage_key']) ? \app_url('/api/admin/files/application/' . (int) $item['id'] . '/cv') : null;
                        $item['certificate_url'] = !empty($item['certificate_storage_key']) ? \app_url('/api/admin/files/application/' . (int) $item['id'] . '/certificate') : null;
                        unset($item['cv_storage_key'], $item['certificate_storage_key']);
                    }
                    unset($item);
                    Response::json(['data' => $items]);
                    return;
                }
                if ($path === '/api/admin/activity' && $method === 'GET') {
                    Response::json(['data' => $this->insights->activity()]);
                    return;
                }
                if ($path === '/api/admin/revisions' && $method === 'GET') {
                    $revisions = array_map(static function (array $row): array {
                        unset($row['snapshot']);
                        $row['can_restore'] = in_array($row['can_restore'] ?? false, [true, 1, '1', 't', 'true', 'yes', 'on'], true);
                        return $row;
                    }, $this->insights->revisions());
                    Response::json(['data' => $revisions]);
                    return;
                }
                if (preg_match('#^/api/admin/inbox/(demo|application)/(\d+)$#', $path, $matches) === 1 && $method === 'PUT') {
                    $this->auth->verifyCsrf();
                    $input = $this->jsonInput();
                    $status = (string) ($input['status'] ?? '');
                    if (!$this->insights->setInboxStatus($matches[1], (int) $matches[2], $status)) {
                        throw new HttpException(422, 'O estado do registo não é válido.');
                    }
                    $this->insights->audit((int) $_SESSION['admin_id'], 'status', $matches[1], (int) $matches[2], 'Estado do pedido actualizado para ' . $status . '.');
                    Response::json(['data' => ['updated' => true]]);
                    return;
                }
                if (preg_match('#^/api/admin/revisions/(\d+)/restore$#', $path, $matches) === 1 && $method === 'POST') {
                    $this->auth->verifyCsrf();
                    $revisionId = (int) $matches[1];
                    $revisionRow = $this->insights->revision($revisionId);
                    $snapshot = $this->insights->restoreRevision($revisionId);
                    if ($revisionRow === null || $snapshot === null) throw new HttpException(404, 'A revisão não foi encontrada.');
                    $entityId = (int) $revisionRow['entity_id'];
                    $type = (string) $revisionRow['entity_type'];
                    if ($type === 'post') {
                        $current = $this->posts->findById($entityId);
                        if ($current === null) throw new HttpException(404, 'A publicação original já não existe.');
                        $this->insights->snapshot('post', $entityId, $current, (int) $_SESSION['admin_id']);
                        $this->posts->update($entityId, $this->postService->validate($snapshot, $entityId));
                        $this->posts->updateCover($entityId, $snapshot['cover_image'] ?? null);
                    } else {
                        $current = $this->vacancies->find($entityId);
                        if ($current === null) throw new HttpException(404, 'A vaga original já não existe.');
                        $this->insights->snapshot('vacancy', $entityId, $current, (int) $_SESSION['admin_id']);
                        $this->vacancies->update($entityId, $this->validateVacancy($snapshot, $entityId));
                        $this->vacancies->updateCover($entityId, $snapshot['cover_image'] ?? null);
                    }
                    $this->insights->audit((int) $_SESSION['admin_id'], 'restore', $type, $entityId, 'Conteúdo restaurado a partir da revisão ' . $revisionId . '.');
                    Response::json(['data' => ['restored' => true]]);
                    return;
                }
                if (preg_match('#^/api/admin/files/application/(\d+)/(cv|certificate)$#', $path, $matches) === 1 && $method === 'GET') {
                    $attachment = $this->applications->attachment((int) $matches[1], $matches[2]);
                    if ($attachment === null) throw new HttpException(404, 'O anexo não foi encontrado.');
                    $key = (string) $attachment['storage_key'];
                    if (preg_match('/^[a-f0-9]{40}\.(pdf|doc|docx|jpg|jpeg|png)$/', $key) !== 1) throw new HttpException(404, 'O anexo não foi encontrado.');
                    $file = dirname(__DIR__, 2) . '/storage/applications/' . APP_ENV . '/' . $key;
                    if (!is_file($file)) throw new HttpException(404, 'O anexo não foi encontrado.');
                    $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($file) ?: 'application/octet-stream';
                    $filename = preg_replace('/[^\pL\pN._ -]/u', '_', (string) $attachment['original_name']) ?: 'documento';
                    header('Content-Type: ' . $mime);
                    header('Content-Length: ' . filesize($file));
                    header('Content-Disposition: attachment; filename="' . addcslashes($filename, '"\\') . '"; filename*=UTF-8\'\'' . rawurlencode($filename));
                    header('X-Content-Type-Options: nosniff');
                    header('Cache-Control: no-store');
                    readfile($file);
                    return;
                }
                if ($path === '/api/admin/export' && $method === 'GET') {
                    $type = (string) ($_GET['type'] ?? '');
                    if ($type === 'analytics') {
                        $rows = $this->analytics->exportRows((int) ($_GET['days'] ?? 30));
                        Response::csv('aksanti-analytics.csv', ['Data', 'Página', 'Tipo', 'Conteúdo', 'Idioma', 'Dispositivo', 'Origem externa', 'Visualizações', 'Demos', 'Candidaturas'], $rows);
                        return;
                    }
                    if ($type === 'inbox') {
                        $rows = array_map(static function (array $item): array {
                            unset($item['cv_storage_key'], $item['certificate_storage_key']);
                            return $item;
                        }, $this->insights->inbox());
                        Response::csv('aksanti-pedidos.csv', array_keys($rows[0] ?? ['tipo' => '', 'id' => '']), $rows);
                        return;
                    }
                    if ($type === 'posts' || $type === 'vacancies') {
                        $rows = $type === 'posts' ? $this->posts->allForAdmin() : $this->vacancies->all();
                        Response::csv('aksanti-' . $type . '.csv', array_keys($rows[0] ?? ['id' => '', 'titulo' => '']), $rows);
                        return;
                    }
                    throw new HttpException(422, 'Seleccione um tipo de exportação válido.');
                }
            }

            if ($path === '/api/admin/posts') {
                $this->auth->requireAdmin();
                if ($method === 'GET') {
                    Response::json(['data' => $this->presentRows($this->posts->allForAdmin())]);
                    return;
                }
                if ($method === 'POST') {
                    $this->auth->verifyCsrf();
                    $post = $this->postService->validate($this->jsonInput());
                    $id = $this->posts->create($post, (int) $_SESSION['admin_id']);
                    $this->insights->audit((int) $_SESSION['admin_id'], 'create', 'post', $id, 'Publicação criada: ' . $post['title']);
                    Response::json(['data' => $this->present($this->posts->findById($id))], 201);
                    return;
                }
            }
            if ($path === '/api/admin/vacancies') {
                $this->auth->requireAdmin();
                if ($method === 'GET') {
                    Response::json(['data' => $this->presentRows($this->vacancies->all())]);
                    return;
                }
                if ($method === 'POST') {
                    $this->auth->verifyCsrf();
                    $vacancy = $this->validateVacancy($this->jsonInput());
                    $id = $this->vacancies->create($vacancy, (int) $_SESSION['admin_id']);
                    $this->insights->audit((int) $_SESSION['admin_id'], 'create', 'vacancy', $id, 'Vaga criada: ' . $vacancy['title']);
                    Response::json(['data' => $this->present($this->vacancies->find($id))], 201);
                    return;
                }
            }
            if ($path === '/api/admin/metrics') {
                $this->auth->requireAdmin();
                if ($method === 'GET') {
                    Response::json(['data' => $this->presentRows($this->metrics->all())]);
                    return;
                }
                if ($method === 'POST') {
                    $this->auth->verifyCsrf();
                    $metric = $this->validateMetric($this->jsonInput());
                    $id = $this->metrics->create($metric);
                    $this->insights->audit((int) $_SESSION['admin_id'], 'create', 'metric', $id, 'Indicador criado: ' . $metric['metric_key']);
                    Response::json(['data' => $this->present($this->metrics->find($id))], 201);
                    return;
                }
            }
            if ($path === '/api/admin/clients') {
                $this->auth->requireAdmin();
                if ($method === 'GET') {
                    Response::json(['data' => $this->presentRows($this->clients->all())]);
                    return;
                }
                if ($method === 'POST') {
                    $this->auth->verifyCsrf();
                    $client = $this->validateClient($this->jsonInput());
                    $id = $this->clients->create($client);
                    $this->insights->audit((int) $_SESSION['admin_id'], 'create', 'client', $id, 'Cliente criado: ' . $client['name']);
                    Response::json(['data' => $this->present($this->clients->find($id))], 201);
                    return;
                }
            }

            if (preg_match('#^/api/admin/posts/(\d+)(?:/(cover))?$#', $path, $matches) === 1) {
                $this->auth->requireAdmin();
                $id = (int) $matches[1];
                $isCover = !empty($matches[2]);
                $post = $this->posts->findById($id);
                if ($post === null) {
                    throw new HttpException(404, 'Esta publicação não foi encontrada.');
                }
                if ($isCover && $method === 'POST') {
                    $this->auth->verifyCsrf();
                    $this->insights->snapshot('post', $id, $post, (int) $_SESSION['admin_id']);
                    $filePath = $this->storeImage($_FILES['cover'] ?? null);
                    $this->posts->updateCover($id, $filePath);
                    $this->insights->audit((int) $_SESSION['admin_id'], 'image', 'post', $id, 'Imagem de capa da publicação actualizada.');
                    Response::json(['data' => $this->present($this->posts->findById($id))]);
                    return;
                }
                if (!$isCover && $method === 'PUT') {
                    $this->auth->verifyCsrf();
                    $this->insights->snapshot('post', $id, $post, (int) $_SESSION['admin_id']);
                    $updatedPost = $this->postService->validate($this->jsonInput(), $id);
                    $this->posts->update($id, $updatedPost);
                    $this->insights->audit((int) $_SESSION['admin_id'], 'update', 'post', $id, 'Publicação actualizada: ' . $updatedPost['title']);
                    Response::json(['data' => $this->present($this->posts->findById($id))]);
                    return;
                }
                if (!$isCover && $method === 'DELETE') {
                    $this->auth->verifyCsrf();
                    $this->insights->snapshot('post', $id, $post, (int) $_SESSION['admin_id']);
                    $this->insights->audit((int) $_SESSION['admin_id'], 'delete', 'post', $id, 'Publicação eliminada: ' . $post['title']);
                    $this->posts->delete($id);
                    Response::json(['data' => ['deleted' => true]]);
                    return;
                }
            }
            if (preg_match('#^/api/admin/vacancies/(\d+)(?:/(cover))?$#', $path, $matches) === 1) {
                $this->auth->requireAdmin();
                $id = (int) $matches[1];
                if ($this->vacancies->find($id) === null) {
                    throw new HttpException(404, 'Esta vaga não foi encontrada.');
                }
                $isCover = !empty($matches[2]);
                if ($isCover && $method === 'POST') {
                    $this->auth->verifyCsrf();
                    $currentVacancy = $this->vacancies->find($id);
                    $this->insights->snapshot('vacancy', $id, $currentVacancy ?? [], (int) $_SESSION['admin_id']);
                    $filePath = $this->storeImage($_FILES['cover'] ?? null);
                    $this->vacancies->updateCover($id, $filePath);
                    $this->insights->audit((int) $_SESSION['admin_id'], 'image', 'vacancy', $id, 'Imagem da vaga actualizada.');
                    Response::json(['data' => $this->present($this->vacancies->find($id))]);
                    return;
                }
                if (!$isCover && $method === 'PUT') {
                    $this->auth->verifyCsrf();
                    $currentVacancy = $this->vacancies->find($id);
                    $this->insights->snapshot('vacancy', $id, $currentVacancy ?? [], (int) $_SESSION['admin_id']);
                    $updatedVacancy = $this->validateVacancy($this->jsonInput(), $id);
                    $this->vacancies->update($id, $updatedVacancy);
                    $this->insights->audit((int) $_SESSION['admin_id'], 'update', 'vacancy', $id, 'Vaga actualizada: ' . $updatedVacancy['title']);
                    Response::json(['data' => $this->present($this->vacancies->find($id))]);
                    return;
                }
                if (!$isCover && $method === 'DELETE') {
                    $this->auth->verifyCsrf();
                    $currentVacancy = $this->vacancies->find($id);
                    $this->insights->snapshot('vacancy', $id, $currentVacancy ?? [], (int) $_SESSION['admin_id']);
                    $this->insights->audit((int) $_SESSION['admin_id'], 'delete', 'vacancy', $id, 'Vaga eliminada: ' . ($currentVacancy['title'] ?? ''));
                    $this->vacancies->delete($id);
                    Response::json(['data' => ['deleted' => true]]);
                    return;
                }
            }
            if (preg_match('#^/api/admin/metrics/(\d+)$#', $path, $matches) === 1) {
                $this->auth->requireAdmin();
                $id = (int) $matches[1];
                $currentMetric = $this->metrics->find($id);
                if ($currentMetric === null) {
                    throw new HttpException(404, 'Esta métrica não foi encontrada.');
                }
                if ($method === 'PUT') {
                    $this->auth->verifyCsrf();
                    $metric = $this->validateMetric($this->jsonInput(), $id);
                    $this->metrics->update($id, $metric);
                    $this->insights->audit((int) $_SESSION['admin_id'], 'update', 'metric', $id, 'Indicador actualizado: ' . $metric['metric_key']);
                    Response::json(['data' => $this->present($this->metrics->find($id))]);
                    return;
                }
                if ($method === 'DELETE') {
                    $this->auth->verifyCsrf();
                    $this->insights->audit((int) $_SESSION['admin_id'], 'delete', 'metric', $id, 'Indicador eliminado: ' . $currentMetric['metric_key']);
                    $this->metrics->delete($id);
                    Response::json(['data' => ['deleted' => true]]);
                    return;
                }
            }
            if (preg_match('#^/api/admin/clients/(\d+)(?:/(logo))?$#', $path, $matches) === 1) {
                $this->auth->requireAdmin();
                $id = (int) $matches[1];
                $isLogo = !empty($matches[2]);
                $client = $this->clients->find($id);
                if ($client === null) {
                    throw new HttpException(404, 'Este cliente não foi encontrado.');
                }
                if ($isLogo && $method === 'POST') {
                    $this->auth->verifyCsrf();
                    $newPath = $this->storeImage($_FILES['logo'] ?? null);
                    $this->clients->updateLogo($id, $newPath);
                    $this->removeImage((string) ($client['logo_path'] ?? ''));
                    $this->insights->audit((int) $_SESSION['admin_id'], 'image', 'client', $id, 'Logótipo do cliente actualizado: ' . $client['name']);
                    Response::json(['data' => $this->present($this->clients->find($id))]);
                    return;
                }
                if (!$isLogo && $method === 'PUT') {
                    $this->auth->verifyCsrf();
                    $updatedClient = $this->validateClient($this->jsonInput(), $id);
                    $this->clients->update($id, $updatedClient);
                    $this->insights->audit((int) $_SESSION['admin_id'], 'update', 'client', $id, 'Cliente actualizado: ' . $updatedClient['name']);
                    Response::json(['data' => $this->present($this->clients->find($id))]);
                    return;
                }
                if (!$isLogo && $method === 'DELETE') {
                    $this->auth->verifyCsrf();
                    $this->insights->audit((int) $_SESSION['admin_id'], 'delete', 'client', $id, 'Cliente eliminado: ' . $client['name']);
                    $this->clients->delete($id);
                    $this->removeImage((string) ($client['logo_path'] ?? ''));
                    Response::json(['data' => ['deleted' => true]]);
                    return;
                }
            }

            throw new HttpException(404, 'Endereço não encontrado.');
        } catch (HttpException $exception) {
            Response::json(['error' => ['message' => $exception->getMessage()]], $exception->status());
        } catch (Throwable $exception) {
            error_log('[Aksanti API] ' . $exception->getMessage());
            Response::json(['error' => ['message' => 'Ocorreu um erro interno. Tente novamente.']], 500);
        }
    }

    private function jsonInput(): array
    {
        $raw = file_get_contents('php://input');
        if ($raw === false || trim($raw) === '') {
            throw new HttpException(400, 'O pedido está vazio.');
        }
        $decoded = json_decode($raw, true);
        if (!is_array($decoded) || json_last_error() !== JSON_ERROR_NONE) {
            throw new HttpException(400, 'O formato do pedido é inválido.');
        }
        return $decoded;
    }

    private function validateMetric(array $input, ?int $id = null): array
    {
        $current = $id !== null ? $this->metrics->find($id) : null;
        if ($id !== null && $current === null) {
            throw new HttpException(404, 'Esta métrica não foi encontrada.');
        }
        $value = trim((string) ($input['value'] ?? ''));
        $label = trim((string) ($input['label'] ?? ''));
        $translations = $this->validateShortTranslations($input['translations'] ?? [], 'label', 120, true);
        $metricKey = $current['metric_key'] ?? $this->slugify((string) ($input['metric_key'] ?? $label));
        if (!preg_match('/^(?:\d+(?:[.,]\d+)?%?|\d+°|∞)$/u', $value) || mb_strlen($value, 'UTF-8') > 80 || $label === '' || mb_strlen($label, 'UTF-8') > 120) {
            throw new HttpException(422, 'Introduza um valor numérico ou um indicador válido e um rótulo para a métrica.');
        }
        if ($current !== null && isset($input['metric_key']) && $input['metric_key'] !== $metricKey) {
            throw new HttpException(422, 'A chave da métrica do site não pode ser alterada.');
        }
        if (!in_array($metricKey, ['sectors', 'clients', 'projects', 'specialists', 'compliance', 'business_units', 'coverage', 'local_impact'], true)) {
            throw new HttpException(422, 'Esta chave não corresponde a uma métrica apresentada no site.');
        }
        if ($metricKey === '' || mb_strlen($metricKey, 'UTF-8') > 80 || $this->metrics->keyExists($metricKey, $id)) {
            throw new HttpException(422, 'A chave desta métrica é inválida ou já está a ser utilizada.');
        }
        return [
            'metric_key' => $metricKey,
            'value' => $value,
            'label' => $label,
            'translations' => $translations,
            'sort_order' => $this->sortOrder($input['sort_order'] ?? 0),
            'is_visible' => $this->booleanValue($input['is_visible'] ?? true),
        ];
    }

    private function validateClient(array $input, ?int $id = null): array
    {
        $name = trim((string) ($input['name'] ?? ''));
        $sector = trim((string) ($input['sector'] ?? ''));
        $translations = $this->validateShortTranslations($input['translations'] ?? [], 'sector', 140, $sector !== '');
        $website = trim((string) ($input['website_url'] ?? ''));
        if ($name === '' || mb_strlen($name, 'UTF-8') > 180 || mb_strlen($sector, 'UTF-8') > 140) {
            throw new HttpException(422, 'O nome do cliente é obrigatório; confirme também o sector.');
        }
        if ($this->clients->nameExists($name, $id)) {
            throw new HttpException(422, 'Já existe um cliente com este nome.');
        }
        if ($website !== '' && (!filter_var($website, FILTER_VALIDATE_URL) || !in_array(strtolower((string) parse_url($website, PHP_URL_SCHEME)), ['http', 'https'], true))) {
            throw new HttpException(422, 'O endereço do site deve começar por http:// ou https://.');
        }
        if (mb_strlen($website, 'UTF-8') > 500) {
            throw new HttpException(422, 'O endereço do site é demasiado longo.');
        }
        return [
            'name' => $name,
            'sector' => $sector,
            'translations' => $translations,
            'website_url' => $website !== '' ? $website : null,
            'sort_order' => $this->sortOrder($input['sort_order'] ?? 0),
            'is_visible' => $this->booleanValue($input['is_visible'] ?? true),
        ];
    }

    private function validateVacancy(array $input, ?int $id = null): array
    {
        $title = trim((string) ($input['title'] ?? ''));
        $summary = trim((string) ($input['summary'] ?? ''));
        $body = trim((string) ($input['body'] ?? ''));
        $email = strtolower(trim((string) ($input['application_email'] ?? '')));
        $status = (string) ($input['status'] ?? 'draft');
        if ($title === '' || mb_strlen($title, 'UTF-8') > 180 || $summary === '' || mb_strlen($summary, 'UTF-8') > 320 || $body === '' || mb_strlen($body, 'UTF-8') > 30000) {
            throw new HttpException(422, 'Título, resumo e conteúdo são obrigatórios.');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
            throw new HttpException(422, 'Introduza um e-mail válido para receber candidaturas.');
        }
        if (!in_array($status, ['draft', 'published', 'closed'], true)) {
            throw new HttpException(422, 'Estado da vaga inválido.');
        }
        $department = trim((string) ($input['department'] ?? ''));
        $location = trim((string) ($input['location'] ?? 'Huambo, Angola'));
        $employmentType = trim((string) ($input['employment_type'] ?? ''));
        $translations = $this->validateVacancyTranslations($input['translations'] ?? [], $status, [
            'title' => $title,
            'department' => $department,
            'location' => $location !== '' ? $location : 'Huambo, Angola',
            'employment_type' => $employmentType,
            'summary' => $summary,
            'body' => $body,
        ]);
        if (mb_strlen($department, 'UTF-8') > 140 || mb_strlen($location, 'UTF-8') > 140 || mb_strlen($employmentType, 'UTF-8') > 80) {
            throw new HttpException(422, 'Confirme o tamanho dos campos da vaga.');
        }
        $slug = $this->slugify($title);
        $baseSlug = $slug;
        $suffix = 2;
        while ($this->vacancies->slugExists($slug, $id)) {
            $slug = $baseSlug . '-' . $suffix++;
        }
        return [
            'title' => $title,
            'slug' => $slug,
            'department' => $department,
            'location' => $location !== '' ? $location : 'Huambo, Angola',
            'employment_type' => $employmentType,
            'summary' => $summary,
            'body' => $body,
            'translations' => $translations,
            'application_email' => $email,
            'closing_at' => $this->dateOrNull($input['closing_at'] ?? null),
            'published_at' => $this->dateOrNull($input['published_at'] ?? null),
            'status' => $status,
        ];
    }

    private function validateVacancyTranslations($input, string $status, array $sourceFields): array
    {
        if (!is_array($input)) {
            throw new HttpException(422, 'As traduções da vaga têm um formato inválido.');
        }
        $limits = ['title' => 360, 'department' => 280, 'location' => 280, 'employment_type' => 160, 'summary' => 640, 'body' => 60000];
        $required = ['title', 'summary', 'body'];
        foreach (['department', 'location', 'employment_type'] as $field) {
            if (trim((string) ($sourceFields[$field] ?? '')) !== '') {
                $required[] = $field;
            }
        }
        $translations = [];
        foreach (['en', 'fr'] as $locale) {
            $language = is_array($input[$locale] ?? null) ? $input[$locale] : [];
            $translations[$locale] = [];
            foreach ($limits as $field => $limit) {
                $value = trim((string) ($language[$field] ?? ''));
                if (mb_strlen($value, 'UTF-8') > $limit) {
                    throw new HttpException(422, 'Confirme o tamanho dos campos traduzidos da vaga.');
                }
                if ($status === 'published' && in_array($field, $required, true) && $value === '') {
                    throw new HttpException(422, 'Preencha as informações da vaga em inglês e francês antes de publicar.');
                }
                $translations[$locale][$field] = $value;
            }
        }
        return $translations;
    }

    private function validateShortTranslations($input, string $field, int $limit, bool $required): array
    {
        if (!is_array($input)) {
            throw new HttpException(422, 'As tradu\u00e7\u00f5es t\u00eam um formato inv\u00e1lido.');
        }
        $translations = [];
        foreach (['en', 'fr'] as $locale) {
            $language = is_array($input[$locale] ?? null) ? $input[$locale] : [];
            $value = trim((string) ($language[$field] ?? ''));
            if (mb_strlen($value, 'UTF-8') > $limit) {
                throw new HttpException(422, 'O texto traduzido excede o limite permitido.');
            }
            if ($required && $value === '') {
                throw new HttpException(422, 'Preencha os r\u00f3tulos em ingl\u00eas e franc\u00eas para manter o site completo nos tr\u00eas idiomas.');
            }
            $translations[$locale][$field] = $value;
        }
        return $translations;
    }

    private function validateDemoRequest(array $input): array
    {
        $name = trim((string) ($input['contact_name'] ?? ''));
        $email = strtolower(trim((string) ($input['contact_email'] ?? '')));
        $phone = trim((string) ($input['contact_phone'] ?? ''));
        $type = (string) ($input['contact_type'] ?? '');
        $organization = trim((string) ($input['organization'] ?? ''));
        $message = trim((string) ($input['message'] ?? ''));
        if ($name === '' || mb_strlen($name, 'UTF-8') > 160) {
            throw new HttpException(422, 'Indique o seu nome (até 160 caracteres).');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
            throw new HttpException(422, 'Indique um endereço de e-mail válido.');
        }
        if ($phone === '' || mb_strlen($phone, 'UTF-8') > 80) {
            throw new HttpException(422, 'Indique um telefone válido.');
        }
        if (!in_array($type, ['company', 'individual'], true)) {
            throw new HttpException(422, 'Indique se o contacto é de uma empresa ou pessoa singular.');
        }
        if (mb_strlen($organization, 'UTF-8') > 180 || mb_strlen($message, 'UTF-8') > 3000) {
            throw new HttpException(422, 'A organização ou mensagem excede o limite permitido.');
        }
        if ($type === 'company' && $organization === '') {
            throw new HttpException(422, 'Indique o nome da empresa ou organização.');
        }
        return [
            'contact_name' => $name,
            'contact_email' => $email,
            'contact_phone' => $phone,
            'contact_type' => $type,
            'organization' => $organization,
            'message' => $message,
        ];
    }

    private function validateVacancyApplication(array $input): array
    {
        $name = trim((string) ($input['name'] ?? ''));
        $email = strtolower(trim((string) ($input['email'] ?? '')));
        $phone = trim((string) ($input['phone'] ?? ''));
        $profileUrl = trim((string) ($input['profile_url'] ?? ''));
        $message = trim((string) ($input['message'] ?? ''));
        if ($name === '' || mb_strlen($name, 'UTF-8') > 160) {
            throw new HttpException(422, 'Indique o seu nome (até 160 caracteres).');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
            throw new HttpException(422, 'Indique um endereço de e-mail válido.');
        }
        if ($phone === '' || mb_strlen($phone, 'UTF-8') > 80) {
            throw new HttpException(422, 'Indique um telefone válido.');
        }
        if (mb_strlen($message, 'UTF-8') > 3000) {
            throw new HttpException(422, 'A mensagem excede o limite de 3000 caracteres.');
        }
        if (mb_strlen($profileUrl, 'UTF-8') > 500 || ($profileUrl !== '' && (!filter_var($profileUrl, FILTER_VALIDATE_URL) || !in_array(strtolower((string) parse_url($profileUrl, PHP_URL_SCHEME)), ['http', 'https'], true)))) {
            throw new HttpException(422, 'Introduza um link válido para o seu perfil social.');
        }
        return ['name' => $name, 'email' => $email, 'phone' => $phone, 'profile_url' => $profileUrl, 'message' => $message];
    }

    private function applicationUpload(string $field, array $allowedExtensions): ?array
    {
        $file = $_FILES[$field] ?? null;
        if (!is_array($file) || (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        $uploadError = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if (in_array($uploadError, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
            throw new HttpException(422, 'Cada anexo deve ter no máximo 2 MB.');
        }
        if ($uploadError !== UPLOAD_ERR_OK || !isset($file['tmp_name']) || !is_uploaded_file((string) $file['tmp_name'])) {
            throw new HttpException(422, 'Não foi possível receber o ficheiro de ' . ($field === 'cv' ? 'currículo' : 'certificado') . '. Seleccione-o novamente.');
        }
        $path = (string) $file['tmp_name'];
        $size = filesize($path);
        if ($size === false || $size < 1 || $size > 2 * 1024 * 1024) {
            throw new HttpException(422, 'Cada anexo deve ter no máximo 2 MB.');
        }
        $originalName = basename((string) ($file['name'] ?? 'documento'));
        $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        if (!in_array($extension, $allowedExtensions, true)) {
            throw new HttpException(422, 'O formato de um dos anexos não é aceite.');
        }
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($path) ?: 'application/octet-stream';
        $allowedMime = match ($extension) {
            'pdf' => ['application/pdf'],
            'doc' => ['application/msword', 'application/x-ole-storage'],
            'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip'],
            'jpg', 'jpeg' => ['image/jpeg'],
            'png' => ['image/png'],
            default => [],
        };
        if (!in_array($mime, $allowedMime, true)) {
            throw new HttpException(422, 'O conteúdo do ficheiro não corresponde ao formato indicado.');
        }
        if ($extension === 'docx' && $mime === 'application/zip') {
            if (!class_exists(\ZipArchive::class)) {
                throw new HttpException(422, 'Não foi possível validar este documento Word. Envie-o em PDF.');
            }
            $archive = new \ZipArchive();
            if ($archive->open($path) !== true || $archive->locateName('word/document.xml') === false || $archive->locateName('[Content_Types].xml') === false) {
                if ($archive->status === \ZipArchive::ER_OK) {
                    $archive->close();
                }
                throw new HttpException(422, 'O ficheiro não é um documento Word válido.');
            }
            $archive->close();
        }
        $safeName = preg_replace('/[^A-Za-z0-9._-]+/', '_', $originalName) ?: 'documento.' . $extension;
        $safeName = trim($safeName, '._-');
        return ['path' => $path, 'name' => $safeName, 'mime' => $mime, 'field' => $field, 'extension' => $extension];
    }

    private function storePrivateApplicationFile(array $upload): array
    {
        $extension = strtolower((string) ($upload['extension'] ?? ''));
        if (!in_array($extension, ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png'], true)) {
            throw new HttpException(422, 'O formato de um dos anexos não é aceite.');
        }
        $storageKey = bin2hex(random_bytes(20)) . '.' . $extension;
        $directory = dirname(__DIR__, 2) . '/storage/applications/' . APP_ENV;
        if (!is_dir($directory) && !mkdir($directory, 0700, true) && !is_dir($directory)) {
            throw new HttpException(500, 'Não foi possível guardar os anexos da candidatura.');
        }
        $target = $directory . '/' . $storageKey;
        if (!move_uploaded_file((string) $upload['path'], $target)) {
            throw new HttpException(500, 'Não foi possível guardar os anexos da candidatura.');
        }
        @chmod($target, 0600);
        return [
            'field' => (string) $upload['field'],
            'key' => $storageKey,
            'path' => $target,
            'name' => (string) $upload['name'],
            'mime' => (string) $upload['mime'],
        ];
    }

    private function sortOrder($value): int
    {
        if (!is_numeric($value) || (int) $value < 0 || (int) $value > 10000) {
            throw new HttpException(422, 'A ordem deve ser um número entre 0 e 10 000.');
        }
        return (int) $value;
    }

    private function booleanValue($value): bool
    {
        $parsed = filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
        if ($parsed === null) {
            throw new HttpException(422, 'O valor de visibilidade é inválido.');
        }
        return $parsed;
    }

    private function dateOrNull($value): ?string
    {
        if ($value === null || trim((string) $value) === '') {
            return null;
        }
        try {
            $date = new DateTimeImmutable((string) $value, new DateTimeZone('Africa/Luanda'));
            return $date->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:sP');
        } catch (Throwable $exception) {
            throw new HttpException(422, 'A data de encerramento não é válida.');
        }
    }

    private function slugify(string $value): string
    {
        $ascii = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value);
        $slug = strtolower((string) $ascii);
        $slug = preg_replace('/[^a-z0-9]+/', '-', $slug) ?: '';
        return trim(substr($slug, 0, 180), '-');
    }

    private function presentRows(array $rows): array
    {
        return array_map(function (array $row): array {
            return $this->present($row);
        }, $rows);
    }

    private function presentPublicRows(array $rows, array $fields): array
    {
        return array_map(fn(array $row): array => $this->presentPublic($row, $fields), $rows);
    }

    private function presentPublic(?array $row, array $fields): array
    {
        $data = $this->present($row);
        $locale = \app_locale();
        if ($locale !== 'pt') {
            $localized = is_array($data['translations'][$locale] ?? null) ? $data['translations'][$locale] : [];
            foreach ($fields as $field) {
                if (!isset($data[$field]) || !is_string($data[$field]) || $data[$field] === '') {
                    continue;
                }
                $sourceValue = $data[$field];
                $localizedValue = trim((string) ($localized[$field] ?? ''));
                $catalogValue = \app_translate_string($sourceValue, $locale);
                $catalogLocalizedValue = $localizedValue !== ''
                    ? \app_translate_string($localizedValue, $locale)
                    : '';
                $data[$field] = $catalogValue !== $sourceValue
                    ? $catalogValue
                    : ($catalogLocalizedValue !== '' && $catalogLocalizedValue !== $localizedValue
                        ? $catalogLocalizedValue
                        : ($localizedValue !== '' ? $localizedValue : $sourceValue));
            }
        }
        unset($data['translations']);
        return $data;
    }

    private function present(?array $row): array
    {
        if ($row === null) {
            throw new HttpException(500, 'Não foi possível carregar o conteúdo.');
        }
        foreach (['published_at', 'created_at', 'updated_at', 'closing_at'] as $field) {
            if (!empty($row[$field])) {
                try {
                    $row[$field] = (new DateTimeImmutable((string) $row[$field]))
                        ->setTimezone(new DateTimeZone('UTC'))
                        ->format('Y-m-d\TH:i:s\Z');
                } catch (Throwable $exception) {
                    $row[$field] = null;
                }
            }
        }
        if (array_key_exists('is_visible', $row)) {
            $row['is_visible'] = in_array($row['is_visible'], [true, 1, '1', 't', 'true'], true);
        }
        if (array_key_exists('demo_enabled', $row)) {
            $row['demo_enabled'] = filter_var($row['demo_enabled'], FILTER_VALIDATE_BOOLEAN);
        }
        if (array_key_exists('translations', $row) && is_string($row['translations'])) {
            $decodedTranslations = json_decode($row['translations'], true);
            $row['translations'] = is_array($decodedTranslations) ? $decodedTranslations : [];
        }
        if (array_key_exists('translations', $row) && is_array($row['translations'])) {
            $localizedFields = array_key_exists('category', $row)
                ? ['title', 'summary', 'body']
                : (array_key_exists('metric_key', $row)
                    ? ['label']
                    : (array_key_exists('name', $row) && array_key_exists('sector', $row)
                        ? ['sector']
                        : ['title', 'department', 'location', 'employment_type', 'summary', 'body']));
            foreach (['en', 'fr'] as $locale) {
                if (!is_array($row['translations'][$locale] ?? null)) {
                    $row['translations'][$locale] = [];
                }
                foreach ($localizedFields as $field) {
                    if (trim((string) ($row['translations'][$locale][$field] ?? '')) !== '' || trim((string) ($row[$field] ?? '')) === '') {
                        continue;
                    }
                    $translation = \app_translate_string((string) $row[$field], $locale);
                    if ($translation !== (string) $row[$field]) {
                        $row['translations'][$locale][$field] = $translation;
                    }
                }
            }
        }
        if (!empty($row['cover_image'])) {
            $row['cover_url'] = $this->imageUrl((string) $row['cover_image']);
        }
        if (!empty($row['logo_path'])) {
            $row['logo_url'] = $this->imageUrl((string) $row['logo_path']);
        }
        return $row;
    }

    private function imageUrl(string $path): string
    {
        $parts = array_map('rawurlencode', explode('/', trim($path, '/')));
        $path = implode('/', $parts);
        if (strpos($path, 'assets/') === 0) {
            return \app_url('/' . $path);
        }
        return \app_url('/uploads/' . $path);
    }

    private function storeImage($file): string
    {
        if (!is_array($file) || !isset($file['error']) || (int) $file['error'] !== UPLOAD_ERR_OK) {
            throw new HttpException(422, 'Seleccione uma imagem válida.');
        }
        if ((int) ($file['size'] ?? 0) > 6 * 1024 * 1024 || (int) ($file['size'] ?? 0) < 1) {
            throw new HttpException(422, 'A imagem deve ter no máximo 6 MB.');
        }
        $temporaryPath = (string) ($file['tmp_name'] ?? '');
        if (!is_uploaded_file($temporaryPath)) {
            throw new HttpException(422, 'O ficheiro enviado não é válido.');
        }
        $imageInfo = @getimagesize($temporaryPath);
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($temporaryPath);
        $types = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        if ($imageInfo === false || !isset($types[$mime]) || $imageInfo[0] * $imageInfo[1] > 25000000) {
            throw new HttpException(422, 'Use uma imagem JPG, PNG ou WebP até 25 megapíxeis.');
        }
        $directory = APP_ROOT . '/uploads/' . APP_ENV;
        if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
            throw new HttpException(500, 'Não foi possível preparar o armazenamento das imagens.');
        }
        $filename = bin2hex(random_bytes(20)) . '.' . $types[$mime];
        if (!move_uploaded_file($temporaryPath, $directory . '/' . $filename)) {
            throw new HttpException(500, 'Não foi possível guardar a imagem.');
        }
        return APP_ENV . '/' . $filename;
    }

    private function removeImage(string $relativePath): void
    {
        $prefix = APP_ENV . '/';
        if (strpos($relativePath, $prefix) !== 0 || basename($relativePath) !== substr($relativePath, strlen($prefix))) {
            return;
        }
        $path = APP_ROOT . '/uploads/' . APP_ENV . '/' . basename($relativePath);
        if (is_file($path)) {
            @unlink($path);
        }
    }
}
