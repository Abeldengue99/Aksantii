<?php
declare(strict_types=1);

namespace Aksanti\Services;

use Aksanti\Http\HttpException;
use Aksanti\Repositories\PostRepository;

final class PostService
{
    private PostRepository $posts;

    public function __construct(PostRepository $posts)
    {
        $this->posts = $posts;
    }

    public function validate(array $input, ?int $postId = null): array
    {
        $title = trim((string) ($input['title'] ?? ''));
        $category = (string) ($input['category'] ?? '');
        $summary = trim((string) ($input['summary'] ?? ''));
        $body = trim((string) ($input['body'] ?? ''));
        $status = (string) ($input['status'] ?? 'draft');
        $demoEnabled = filter_var($input['demo_enabled'] ?? false, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
        $translations = $this->validateTranslations($input['translations'] ?? [], $status);

        if ($title === '' || mb_strlen($title, 'UTF-8') > 180) {
            throw new HttpException(422, 'O título é obrigatório e deve ter até 180 caracteres.');
        }
        if (!in_array($category, ['news', 'project'], true)) {
            throw new HttpException(422, 'Escolha Notícias ou Projectos como categoria.');
        }
        if ($summary === '' || mb_strlen($summary, 'UTF-8') > 320) {
            throw new HttpException(422, 'O resumo é obrigatório e deve ter até 320 caracteres.');
        }
        if ($body === '' || mb_strlen($body, 'UTF-8') > 30000) {
            throw new HttpException(422, 'O conteúdo é obrigatório e deve ter até 30 000 caracteres.');
        }
        if (!in_array($status, ['draft', 'published'], true)) {
            throw new HttpException(422, 'Estado de publicação inválido.');
        }

        if ($demoEnabled === null) {
            throw new HttpException(422, 'A opção de demonstração é inválida.');
        }

        $slug = $this->slugify($title);
        $baseSlug = $slug;
        $suffix = 2;
        while ($this->posts->slugExists($slug, $postId)) {
            $slug = $baseSlug . '-' . $suffix;
            $suffix++;
        }

        return [
            'title' => $title,
            'slug' => $slug,
            'category' => $category,
            'summary' => $summary,
            'body' => $body,
            'translations' => $translations,
            'status' => $status,
            'demo_enabled' => $category === 'project' && $demoEnabled,
            'published_at' => $this->dateOrNull($input['published_at'] ?? null),
        ];
    }

    private function dateOrNull($value): ?string
    {
        if (!is_string($value) || trim($value) === '') {
            return null;
        }
        try {
            $date = new \DateTimeImmutable($value, new \DateTimeZone('Africa/Luanda'));
            return $date->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d H:i:sP');
        } catch (\Throwable $exception) {
            throw new HttpException(422, 'Indique uma data de publicação válida.');
        }
    }

    private function validateTranslations($input, string $status): array
    {
        if (!is_array($input)) {
            throw new HttpException(422, 'As traduções da publicação têm um formato inválido.');
        }
        $translations = [];
        foreach (['en', 'fr'] as $locale) {
            $language = is_array($input[$locale] ?? null) ? $input[$locale] : [];
            $translations[$locale] = [];
            foreach (['title' => 360, 'summary' => 640, 'body' => 60000] as $field => $limit) {
                $value = trim((string) ($language[$field] ?? ''));
                if (mb_strlen($value, 'UTF-8') > $limit) {
                    throw new HttpException(422, 'Confirme o tamanho dos campos traduzidos da publicação.');
                }
                if ($status === 'published' && $value === '') {
                    throw new HttpException(422, 'Preencha título, resumo e conteúdo em inglês e francês antes de publicar.');
                }
                $translations[$locale][$field] = $value;
            }
        }
        return $translations;
    }

    private function slugify(string $value): string
    {
        $ascii = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value);
        $slug = strtolower((string) $ascii);
        $slug = preg_replace('/[^a-z0-9]+/', '-', $slug) ?: '';
        $slug = trim($slug, '-');
        $slug = substr($slug, 0, 180);

        return $slug !== '' ? $slug : 'publicacao';
    }
}
