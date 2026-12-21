<?php

namespace App\Services;

/**
 * SMTP mailer tối giản, không phụ thuộc thư viện ngoài.
 * Hỗ trợ Gmail SMTP (tls:587 hoặc ssl:465) và các nhà cung cấp SMTP khác.
 *
 * Cấu hình qua .env:
 *  MAIL_HOST, MAIL_PORT, MAIL_ENCRYPTION (tls|ssl), MAIL_USERNAME,
 *  MAIL_PASSWORD (App Password của Gmail), MAIL_FROM_ADDRESS, MAIL_FROM_NAME.
 *
 * Mật khẩu Gmail chỉ được đọc từ .env ở phía server, không bao giờ lộ ra ngoài.
 */
class Mailer
{
    private string $host;
    private int $port;
    private string $encryption;
    private string $username;
    private string $password;
    private string $fromAddress;
    private string $fromName;
    private int $timeout = 5;

    public function __construct()
    {
        $this->host = trim((string)($_ENV['MAIL_HOST'] ?? ''));
        $this->port = (int)($_ENV['MAIL_PORT'] ?? 587);
        $this->encryption = strtolower(trim((string)($_ENV['MAIL_ENCRYPTION'] ?? 'tls')));
        $this->username = trim((string)($_ENV['MAIL_USERNAME'] ?? ''));
        $this->password = (string)($_ENV['MAIL_PASSWORD'] ?? '');
        $fromAddress = trim((string)($_ENV['MAIL_FROM_ADDRESS'] ?? ''));
        $this->fromAddress = $fromAddress !== '' ? $fromAddress : $this->username;
        $this->fromName = trim((string)($_ENV['MAIL_FROM_NAME'] ?? ($_ENV['APP_NAME'] ?? 'Website')));
    }

    /**
     * Đã đủ cấu hình tối thiểu để gửi thư chưa?
     */
    public function isConfigured(): bool
    {
        return $this->host !== ''
            && $this->fromAddress !== ''
            && filter_var($this->fromAddress, FILTER_VALIDATE_EMAIL) !== false;
    }

    public function isConfiguredError(): ?string
    {
        if ($this->host === '') {
            return 'Thiếu MAIL_HOST trong .env';
        }
        if ($this->fromAddress === '' || filter_var($this->fromAddress, FILTER_VALIDATE_EMAIL) === false) {
            return 'MAIL_FROM_ADDRESS/MAIL_USERNAME chưa hợp lệ';
        }

        return null;
    }

    /**
     * Gửi email HTML.
     *
     * @param string[] $cc
     * @return array{success: bool, error: ?string}
     */
    public function send(
        string $to,
        string $subject,
        string $htmlBody,
        ?string $toName = null,
        array $cc = [],
        ?string $replyTo = null,
        array $attachments = []
    ): array {
        $configError = $this->isConfiguredError();
        if ($configError !== null) {
            return ['success' => false, 'error' => 'SMTP chưa được cấu hình: ' . $configError];
        }
        if (filter_var($to, FILTER_VALIDATE_EMAIL) === false) {
            return ['success' => false, 'error' => 'Địa chỉ người nhận không hợp lệ: ' . $to];
        }

        $recipients = [['email' => $to, 'name' => $toName]];
        foreach ($cc as $copy) {
            if (is_string($copy)
                && filter_var($copy, FILTER_VALIDATE_EMAIL) !== false
                && !in_array($copy, array_column($recipients, 'email'), true)) {
                $recipients[] = ['email' => $copy, 'name' => null];
            }
        }

        $socket = null;
        try {
            $socket = $this->connect();
            $hostname = $_SERVER['SERVER_NAME'] ?? 'localhost';

            $this->command($socket, 'EHLO ' . $hostname, [250]);

            if ($this->encryption === 'tls') {
                $this->command($socket, 'STARTTLS', [220]);
                $crypto = STREAM_CRYPTO_METHOD_TLS_CLIENT;
                if (defined('STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT')) {
                    $crypto |= STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT;
                }
                if (!stream_socket_enable_crypto($socket, true, $crypto)) {
                    throw new \RuntimeException('Không bật được mã hoá TLS cho kết nối SMTP.');
                }
                $this->command($socket, 'EHLO ' . $hostname, [250]);
            }

            if ($this->username !== '') {
                $this->command($socket, 'AUTH LOGIN', [334]);
                $this->command($socket, base64_encode($this->username), [334]);
                $this->command($socket, base64_encode($this->password), [235]);
            }

            $this->command($socket, 'MAIL FROM:<' . $this->fromAddress . '>', [250]);
            foreach ($recipients as $recipient) {
                $this->command($socket, 'RCPT TO:<' . $recipient['email'] . '>', [250, 251]);
            }

            $this->command($socket, 'DATA', [354]);
            fwrite($socket, $this->buildMessage($recipients, $subject, $htmlBody, $replyTo, $attachments) . "\r\n.\r\n");
            [$code, $data] = $this->readResponse($socket);
            if ($code !== 250) {
                throw new \RuntimeException('SMTP từ chối thư: ' . trim($data));
            }
            $this->command($socket, 'QUIT', [221]);
            fclose($socket);

            return ['success' => true, 'error' => null];
        } catch (\Throwable $e) {
            if (is_resource($socket)) {
                @fclose($socket);
            }

            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    private function connect()
    {
        $transport = $this->encryption === 'ssl' ? 'ssl://' : '';
        $context = stream_context_create([
            'ssl' => [
                'verify_peer' => true,
                'verify_peer_name' => true,
                'allow_self_signed' => false,
            ],
        ]);

        $socket = @stream_socket_client(
            $transport . $this->host . ':' . $this->port,
            $errno,
            $errstr,
            $this->timeout,
            STREAM_CLIENT_CONNECT,
            $context
        );
        if ($socket === false) {
            throw new \RuntimeException("Không kết nối được SMTP {$this->host}:{$this->port} ({$errstr})");
        }

        stream_set_timeout($socket, $this->timeout);
        [$code, $data] = $this->readResponse($socket);
        if ($code !== 220) {
            throw new \RuntimeException('SMTP không sẵn sàng: ' . trim($data));
        }

        return $socket;
    }

    /**
     * @param resource $socket
     */
    private function command($socket, string $command, array $expected): string
    {
        fwrite($socket, $command . "\r\n");
        [$code, $data] = $this->readResponse($socket);
        if (!in_array($code, $expected, true)) {
            throw new \RuntimeException('SMTP lỗi sau "' . trim($command) . '": ' . trim($data));
        }

        return $data;
    }

    /**
     * @param resource $socket
     * @return array{0:int,1:string}
     */
    private function readResponse($socket): array
    {
        $data = '';
        while (true) {
            $line = fgets($socket, 515);
            if ($line === false) {
                $meta = stream_get_meta_data($socket);
                throw new \RuntimeException(!empty($meta['timed_out'])
                    ? 'SMTP: quá thời gian chờ phản hồi.'
                    : 'SMTP: kết nối bị đóng.');
            }
            $data .= $line;
            if (strlen($line) < 4 || $line[3] !== '-') {
                break;
            }
        }

        return [(int)substr($data, 0, 3), $data];
    }

    private function buildMessage(
        array $recipients,
        string $subject,
        string $htmlBody,
        ?string $replyTo,
        array $attachments = []
    ): string
    {
        $eol = "\r\n";
        $headers = [
            'Date: ' . date('r'),
            'From: ' . $this->formatAddress($this->fromAddress, $this->fromName),
            // Deliver copies through SMTP without exposing their addresses in the visible header.
            'To: ' . $this->formatAddress($recipients[0]['email'], $recipients[0]['name']),
        ];
        if ($replyTo !== null && filter_var($replyTo, FILTER_VALIDATE_EMAIL) !== false) {
            $headers[] = 'Reply-To: ' . $replyTo;
        }
        $headers = array_merge($headers, [
            'Subject: ' . $this->encodeHeader($subject),
            'MIME-Version: 1.0',
        ]);
        if (!$attachments) {
            $headers[] = 'Content-Type: text/html; charset=UTF-8';
            $headers[] = 'Content-Transfer-Encoding: base64';
            $body = rtrim(chunk_split(base64_encode($htmlBody), 76, $eol), "\r\n");
            return implode($eol, $headers) . $eol . $eol . $body;
        }

        $mixedBoundary = 'BALL247-' . bin2hex(random_bytes(12));
        $relatedBoundary = 'BALL247-RELATED-' . bin2hex(random_bytes(12));
        $headers[] = 'Content-Type: multipart/mixed; boundary="' . $mixedBoundary . '"';
        $body = '--' . $mixedBoundary . $eol;
        $body .= 'Content-Type: multipart/related; boundary="' . $relatedBoundary . '"' . $eol . $eol;
        $body .= '--' . $relatedBoundary . $eol;
        $body .= 'Content-Type: text/html; charset=UTF-8' . $eol;
        $body .= 'Content-Transfer-Encoding: base64' . $eol . $eol;
        $body .= rtrim(chunk_split(base64_encode($htmlBody), 76, $eol), "\r\n") . $eol;

        foreach ($attachments as $attachment) {
            $filename = basename((string)($attachment['filename'] ?? 'attachment'));
            $cid = trim((string)($attachment['cid'] ?? ''));
            $content = (string)($attachment['content'] ?? '');
            $mime = trim((string)($attachment['mime'] ?? 'application/octet-stream'));
            if ($cid === '' || $content === '') {
                continue;
            }
            $body .= '--' . $relatedBoundary . $eol;
            $body .= 'Content-Type: ' . $mime . '; name="' . $filename . '"' . $eol;
            $body .= 'Content-Transfer-Encoding: base64' . $eol;
            $body .= 'Content-ID: <' . $cid . '>' . $eol;
            $body .= 'Content-Disposition: inline; filename="' . $filename . '"' . $eol . $eol;
            $body .= rtrim(chunk_split(base64_encode($content), 76, $eol), "\r\n") . $eol;
        }

        $body .= '--' . $relatedBoundary . '--' . $eol;
        $body .= '--' . $mixedBoundary . '--';
        return implode($eol, $headers) . $eol . $eol . $body;
    }

    private function formatAddress(string $email, ?string $name): string
    {
        if ($name === null || trim($name) === '') {
            return '<' . $email . '>';
        }

        return $this->encodeHeader($name) . ' <' . $email . '>';
    }

    private function encodeHeader(string $value): string
    {
        return '=?UTF-8?B?' . base64_encode($value) . '?=';
    }
}
