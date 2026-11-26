<?php
declare(strict_types=1);

namespace Aksanti\Services;

use RuntimeException;

final class SmtpMailer
{
    private array $config;

    public function __construct(array $config)
    {
        $this->config = $config;
    }

    public function sendDemoRequest(array $request, array $post): void
    {
        $recipient = 'geral@aksanti.xyz';
        $subject = 'Pedido de demonstração: ' . $post['title'];
        $body = implode("\r\n", [
            'Foi recebido um pedido de demonstração através do site Aksanti.',
            '',
            'Projecto: ' . $post['title'],
            'Tipo de contacto: ' . ($request['contact_type'] === 'company' ? 'Empresa' : 'Pessoa singular'),
            'Nome: ' . $request['contact_name'],
            'E-mail: ' . $request['contact_email'],
            'Telefone: ' . $request['contact_phone'],
            'Empresa/organização: ' . ($request['organization'] !== '' ? $request['organization'] : 'Não indicado'),
            '',
            'Mensagem:',
            $request['message'] !== '' ? $request['message'] : 'Sem mensagem adicional.',
        ]);

        $host = trim((string) ($this->config['host'] ?? ''));
        if ($host !== '') {
            $this->sendSmtp($host, $recipient, $subject, $body, $request['contact_email']);
            return;
        }

        $from = trim((string) ($this->config['from'] ?? ''));
        if ($from === '' || !filter_var($from, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('O serviço de e-mail não está configurado.');
        }
        $fromName = $this->headerValue((string) ($this->config['from_name'] ?? 'Aksanti Investimentos'));
        $headers = [
            'From: ' . mb_encode_mimeheader($fromName, 'UTF-8') . ' <' . $from . '>',
            'Reply-To: ' . $this->headerValue($request['contact_email']),
            'MIME-Version: 1.0',
            'Content-Type: text/plain; charset=UTF-8',
        ];
        if (!mail($recipient, mb_encode_mimeheader($subject, 'UTF-8'), $body, implode("\r\n", $headers))) {
            throw new RuntimeException('O servidor recusou o envio do e-mail.');
        }
    }

    public function sendVacancyApplication(array $request, array $vacancy): void
    {
        $recipient = 'geral@aksanti.xyz';
        $subject = 'Candidatura: ' . $vacancy['title'];
        $body = implode("\r\n", [
            'Foi recebida uma candidatura através do site Aksanti.',
            '',
            'Vaga: ' . $vacancy['title'],
            'Nome: ' . $request['name'],
            'E-mail: ' . $request['email'],
            'Telefone: ' . ($request['phone'] !== '' ? $request['phone'] : 'Não indicado'),
            'Perfil social: ' . (($request['profile_url'] ?? '') !== '' ? $request['profile_url'] : 'Não indicado'),
            'Anexos: ' . (count($request['attachments'] ?? []) > 0 ? implode(', ', array_column($request['attachments'], 'name')) : 'Nenhum'),
            '',
            'Mensagem:',
            $request['message'] !== '' ? $request['message'] : 'Sem mensagem adicional.',
        ]);

        $host = trim((string) ($this->config['host'] ?? ''));
        if ($host !== '') {
            $this->sendSmtp($host, $recipient, $subject, $body, $request['email'], $request['attachments'] ?? []);
            return;
        }

        $from = trim((string) ($this->config['from'] ?? ''));
        if ($from === '' || !filter_var($from, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('O serviço de e-mail não está configurado.');
        }
        $fromName = $this->headerValue((string) ($this->config['from_name'] ?? 'Aksanti Investimentos'));
        [$contentType, $messageBody] = $this->mimeBody($body, $request['attachments'] ?? []);
        $headers = [
            'From: ' . mb_encode_mimeheader($fromName, 'UTF-8') . ' <' . $from . '>',
            'Reply-To: ' . $this->headerValue($request['email']),
            'MIME-Version: 1.0',
            'Content-Type: ' . $contentType,
        ];
        if (!mail($recipient, mb_encode_mimeheader($subject, 'UTF-8'), $messageBody, implode("\r\n", $headers))) {
            throw new RuntimeException('O servidor recusou o envio do e-mail.');
        }
    }

    private function sendSmtp(string $host, string $recipient, string $subject, string $body, string $replyTo, array $attachments = []): void
    {
        $port = (int) ($this->config['port'] ?? 587);
        $encryption = strtolower((string) ($this->config['encryption'] ?? 'tls'));
        if (!in_array($encryption, ['tls', 'ssl', 'none'], true)) {
            throw new RuntimeException('O modo de segurança do SMTP é inválido.');
        }
        $target = ($encryption === 'ssl' ? 'ssl://' : 'tcp://') . $host . ':' . $port;
        $socket = @stream_socket_client($target, $errorNumber, $errorMessage, 15, STREAM_CLIENT_CONNECT);
        if (!is_resource($socket)) {
            throw new RuntimeException('Não foi possível ligar ao servidor SMTP: ' . $errorMessage, $errorNumber);
        }
        stream_set_timeout($socket, 15);

        try {
            $this->expect($socket, [220]);
            $ehlo = preg_replace('/[^a-z0-9.-]/i', '', (string) ($this->config['ehlo'] ?? 'aksanti.xyz')) ?: 'aksanti.xyz';
            $this->command($socket, 'EHLO ' . $ehlo, [250]);
            if ($encryption === 'tls') {
                $this->command($socket, 'STARTTLS', [220]);
                if (!stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                    throw new RuntimeException('Não foi possível activar a ligação TLS ao SMTP.');
                }
                $this->command($socket, 'EHLO ' . $ehlo, [250]);
            }

            $username = (string) ($this->config['username'] ?? '');
            $password = (string) ($this->config['password'] ?? '');
            if ($username !== '' || $password !== '') {
                if ($username === '' || $password === '') {
                    throw new RuntimeException('As credenciais SMTP estão incompletas.');
                }
                $this->command($socket, 'AUTH LOGIN', [334]);
                $this->command($socket, base64_encode($username), [334]);
                $this->command($socket, base64_encode($password), [235]);
            }

            $from = trim((string) ($this->config['from'] ?? ''));
            if (!filter_var($from, FILTER_VALIDATE_EMAIL)) {
                throw new RuntimeException('O endereço remetente do SMTP não está configurado.');
            }
            $this->command($socket, 'MAIL FROM:<' . $from . '>', [250]);
            $this->command($socket, 'RCPT TO:<' . $recipient . '>', [250, 251]);
            $this->command($socket, 'DATA', [354]);

            $fromName = mb_encode_mimeheader($this->headerValue((string) ($this->config['from_name'] ?? 'Aksanti Investimentos')), 'UTF-8');
            $encodedSubject = '=?UTF-8?B?' . base64_encode($this->headerValue($subject)) . '?=';
            [$contentType, $messageBody] = $this->mimeBody($body, $attachments);
            $headers = [
                'Date: ' . gmdate('D, d M Y H:i:s') . ' +0000',
                'From: ' . $fromName . ' <' . $from . '>',
                'To: ' . $recipient,
                'Reply-To: ' . $this->headerValue($replyTo),
                'Subject: ' . $encodedSubject,
                'MIME-Version: 1.0',
                'Content-Type: ' . $contentType,
            ];
            if ($attachments === []) {
                $messageBody = chunk_split(base64_encode($body), 76, "\r\n");
                $headers[] = 'Content-Transfer-Encoding: base64';
            }
            $message = implode("\r\n", $headers) . "\r\n\r\n" . $messageBody;
            $message = preg_replace('/(?m)^\./', '..', $message) ?? $message;
            fwrite($socket, $message . ".\r\n");
            $this->expect($socket, [250]);
            $this->command($socket, 'QUIT', [221]);
        } finally {
            fclose($socket);
        }
    }

    private function command($socket, string $command, array $expected): string
    {
        fwrite($socket, $command . "\r\n");
        return $this->expect($socket, $expected);
    }

    private function expect($socket, array $expected): string
    {
        $response = '';
        do {
            $line = fgets($socket, 515);
            if ($line === false) {
                throw new RuntimeException('O servidor SMTP encerrou a ligação.');
            }
            $response .= $line;
            if (preg_match('/^([0-9]{3})([ -])/', $line, $match) !== 1) {
                throw new RuntimeException('O servidor SMTP enviou uma resposta inválida.');
            }
            $code = (int) $match[1];
            $more = $match[2] === '-';
        } while ($more);

        if (!in_array($code, $expected, true)) {
            throw new RuntimeException('O servidor SMTP recusou a operação (' . $code . ').');
        }
        return $response;
    }

    private function headerValue(string $value): string
    {
        return trim(str_replace(["\r", "\n"], '', $value));
    }

    private function mimeBody(string $body, array $attachments): array
    {
        if ($attachments === []) {
            return ['text/plain; charset=UTF-8', $body];
        }
        $boundary = 'aksanti_' . bin2hex(random_bytes(16));
        $parts = [
            '--' . $boundary,
            'Content-Type: text/plain; charset=UTF-8',
            'Content-Transfer-Encoding: base64',
            '',
            chunk_split(base64_encode($body), 76, "\r\n"),
        ];
        foreach ($attachments as $attachment) {
            $path = (string) ($attachment['path'] ?? '');
            $contents = $path !== '' ? file_get_contents($path) : false;
            if ($contents === false) {
                throw new RuntimeException('Não foi possível preparar um dos anexos da candidatura.');
            }
            $name = preg_replace('/[^A-Za-z0-9._-]/', '_', (string) ($attachment['name'] ?? 'documento')) ?: 'documento';
            $mime = preg_replace('/[^A-Za-z0-9.+-\/]/', '', (string) ($attachment['mime'] ?? 'application/octet-stream')) ?: 'application/octet-stream';
            $parts[] = '--' . $boundary;
            $parts[] = 'Content-Type: ' . $mime . '; name="' . $name . '"';
            $parts[] = 'Content-Transfer-Encoding: base64';
            $parts[] = 'Content-Disposition: attachment; filename="' . $name . '"';
            $parts[] = '';
            $parts[] = chunk_split(base64_encode($contents), 76, "\r\n");
        }
        $parts[] = '--' . $boundary . '--';
        $parts[] = '';
        return ['multipart/mixed; boundary="' . $boundary . '"', implode("\r\n", $parts)];
    }
}
