<?php

namespace App\Services;

/**
 * SMTP mailer tối giản, không phụ thuộc thư viện ngoài.
 * Hỗ trợ Gmail SMTP (tls:587 hoặc ssl:465) và các nhà cung cấp SMTP khác.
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
    private int $timeout = 20;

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

    public function isConfigured(): bool
    {
        return $this->host !== ''
            && $this->fromAddress !== ''
            && filter_var($this->fromAddress, FILTER_VALIDATE_EMAIL) !== false;
    }

    /**
     * Gửi email HTML. Trả về true nếu SMTP chấp nhận thư.
     */
    public function send(string $to, string $subject, string $htmlBody, ?string $toName = null, array $cc = []): bool
    {
        if (!$this->isConfigured()) {
            error_log('Mailer: chưa cấu hình MAIL_HOST/MAIL_FROM_ADDRESS nên bỏ qua gửi email.');
            return false;
        }
        if (filter_var($to, FILTER_VALIDATE_EMAIL) === false) {
            error_log('Mailer: địa chỉ người nhận không hợp lệ: ' . $to);
            return false;
        }

        $recipients = [['email' => $to, 'name' => $toName]];
        foreach ($cc as $copy) {
            if (is_string($copy) && filter_var($copy, FILTER_VALIDATE_EMAIL) !== false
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
            fwrite($socket, $this->buildMessage($recipients, $subject, $htmlBody) . "\r\n.\r\n");
            [$code, $data] = $this->readResponse($socket);
            if ($code !== 250) {
                throw new \RuntimeException('SMTP từ chối thư: ' . trim($data));
            }
            $this->command($socket, 'QUIT', [221]);
            fclose($socket);

            return true;
        } catch (\Throwable $e) {
            if (is_resource($socket)) {
                @fclose($socket);
            }
            error_log('Mailer: gửi email thất bại: ' . $e->getMessage());
            return false;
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

    private function buildMessage(array $recipients, string $subject, string $htmlBody): string
    {
        $eol = "\r\n";
        $headers = [
            'Date: ' . date('r'),
            'From: ' . $this->formatAddress($this->fromAddress, $this->fromName),
            'To: ' . implode(', ', array_map(
                fn (array $recipient) => $this->formatAddress($recipient['email'], $recipient['name']),
                $recipients
            )),
            'Subject: ' . $this->encodeHeader($subject),
            'MIME-Version: 1.0',
            'Content-Type: text/html; charset=UTF-8',
            'Content-Transfer-Encoding: base64',
        ];

        $body = rtrim(chunk_split(base64_encode($htmlBody), 76, $eol), "\r\n");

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
