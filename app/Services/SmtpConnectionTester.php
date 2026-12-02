<?php

namespace App\Services;

use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport;
use Symfony\Component\Mailer\Transport\Smtp\Stream\SocketStream;
use Throwable;

class SmtpConnectionTester
{
    /**
     * @param  array<string, string>  $values
     * @return array{ok: bool, message: string}
     */
    public function test(array $values): array
    {
        $mailer = $values['MAIL_MAILER'] ?? (string) config('mail.default');

        if ($mailer !== 'smtp') {
            return [
                'ok' => true,
                'message' => 'Mailer bukan SMTP; tes koneksi SMTP dilewati.',
            ];
        }

        $host = $values['MAIL_HOST'] ?? '127.0.0.1';
        $port = (int) ($values['MAIL_PORT'] ?? 2525);
        $scheme = $values['MAIL_SCHEME'] ?? null;
        $tls = $scheme === 'smtps' || $port === 465 ? true : null;
        $timeout = max(1, (int) config('env_editor.smtp_test_timeout'));

        try {
            $transport = new EsmtpTransport($host, $port, $tls);
            $stream = $transport->getStream();

            if ($stream instanceof SocketStream) {
                $stream->setTimeout($timeout);
            }

            $username = $values['MAIL_USERNAME'] ?? '';

            if ($username !== '') {
                $transport->setUsername($username);
                $transport->setPassword($values['MAIL_PASSWORD'] ?? '');
            }

            $transport->start();
            $transport->stop();

            return [
                'ok' => true,
                'message' => 'Koneksi dan autentikasi SMTP berhasil.',
            ];
        } catch (Throwable) {
            return [
                'ok' => false,
                'message' => 'Koneksi atau autentikasi SMTP gagal. Periksa host, port, enkripsi, dan kredensial.',
            ];
        }
    }
}
