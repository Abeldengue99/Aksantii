<?php
declare(strict_types=1);

namespace Aksanti\Services;

use Aksanti\Http\HttpException;
use JsonException;
use RuntimeException;

final class DeepLTranslator
{
    private string $apiKey;
    private string $endpoint;

    public function __construct(array $config = [])
    {
        $this->apiKey = trim((string) ($config['api_key'] ?? getenv('DEEPL_API_KEY') ?: ''));
        $this->endpoint = trim((string) ($config['endpoint'] ?? getenv('DEEPL_API_ENDPOINT') ?: 'https://api-free.deepl.com/v2/translate'));
    }

    public function translateBoth(string $text): array
    {
        if ($this->apiKey === '') {
            throw new HttpException(503, 'A tradução automática ainda não está configurada. Adicione a chave DeepL no ambiente local do servidor.');
        }
        $host = strtolower((string) parse_url($this->endpoint, PHP_URL_HOST));
        if (!in_array($host, ['api.deepl.com', 'api-free.deepl.com'], true) || parse_url($this->endpoint, PHP_URL_SCHEME) !== 'https') {
            throw new HttpException(503, 'O endereço do serviço de tradução não é válido.');
        }

        return [
            'en' => $this->translate($text, 'EN-GB'),
            'fr' => $this->translate($text, 'FR'),
        ];
    }

    private function translate(string $text, string $targetLanguage): string
    {
        // Content fields are limited to 30,000 characters by the admin API.
        // Send each field as one DeepL text item so sentences and paragraphs
        // retain their original spacing and context.
        $parts = [$text];
        $requestBody = json_encode([
            'text' => $parts,
            'source_lang' => 'PT',
            'target_lang' => $targetLanguage,
            'context' => 'Aksanti Investimentos, Lda., empresa angolana. Traduza para comunicação institucional e empresarial, mantendo nomes próprios, marcas e siglas.',
            'preserve_formatting' => true,
            'formality' => 'prefer_more',
        ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        $context = stream_context_create([
            'http' => [
                'method' => 'POST',
                'header' => "Authorization: DeepL-Auth-Key {$this->apiKey}\r\nContent-Type: application/json\r\nAccept: application/json\r\n",
                'content' => $requestBody,
                'timeout' => 25,
                'ignore_errors' => true,
            ],
            'ssl' => ['verify_peer' => true, 'verify_peer_name' => true],
        ]);

        $response = @file_get_contents($this->endpoint, false, $context);
        $statusLine = $http_response_header[0] ?? '';
        preg_match('/\s(\d{3})\s/', $statusLine, $matches);
        $status = (int) ($matches[1] ?? 0);
        if (!is_string($response) || $status < 200 || $status >= 300) {
            $message = in_array($status, [429, 456], true)
                ? 'O serviço de tradução atingiu o limite de utilização. Tente novamente mais tarde.'
                : ($status === 403
                    ? 'A chave do serviço de tradução foi recusada. Confirme a configuração DeepL.'
                    : 'Não foi possível traduzir este campo agora. Confirme a ligação ao serviço DeepL.');
            throw new HttpException(503, $message);
        }

        try {
            $payload = json_decode($response, true, 32, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new RuntimeException('Resposta inválida do serviço de tradução.', 0, $exception);
        }
        $translatedParts = $payload['translations'] ?? null;
        if (!is_array($translatedParts) || count($translatedParts) !== count($parts)) {
            throw new HttpException(503, 'O serviço de tradução devolveu uma resposta incompleta. Tente novamente.');
        }

        $translated = '';
        foreach ($translatedParts as $part) {
            $translated .= (string) ($part['text'] ?? '');
        }
        if (trim($translated) === '') {
            throw new HttpException(503, 'O serviço de tradução não devolveu texto. Tente novamente.');
        }
        return $translated;
    }
}
