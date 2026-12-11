<?php
declare(strict_types=1);

namespace App\Support;

use RuntimeException;

final class SmtpMailer
{
    public static function send(array $settings, string $recipient, string $subject, string $htmlBody): void
    {
        $host = trim((string)($settings['host'] ?? ''));
        $port = (int)($settings['port'] ?? 587);
        $username = (string)($settings['username'] ?? '');
        $password = (string)($settings['password'] ?? '');
        $fromAddress = trim((string)($settings['from_address'] ?? ''));
        $fromName = trim((string)($settings['from_name'] ?? 'NEMSU Manuscript Review'));
        $encryption = strtolower((string)($settings['encryption'] ?? 'tls'));

        if ($host === '' || $port < 1 || $username === '' || $password === '' || $fromAddress === '') {
            throw new RuntimeException('SMTP settings are incomplete.');
        }

        $remote = ($encryption === 'ssl' ? 'ssl://' : '') . $host;
        $socket = @fsockopen($remote, $port, $errorNumber, $errorMessage, 12);
        if (!is_resource($socket)) {
            throw new RuntimeException('Could not connect to the SMTP server.');
        }

        try {
            self::readResponse($socket);
            self::writeCommand($socket, 'EHLO localhost');
            $response = self::readResponse($socket);

            if ($encryption === 'tls') {
                if (stripos($response, 'STARTTLS') === false) {
                    throw new RuntimeException('The SMTP server does not support STARTTLS.');
                }
                self::writeCommand($socket, 'STARTTLS');
                self::readResponse($socket);
                if (!stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                    throw new RuntimeException('TLS encryption could not be established.');
                }
                self::writeCommand($socket, 'EHLO localhost');
                self::readResponse($socket);
            }

            self::writeCommand($socket, 'AUTH LOGIN');
            self::readResponse($socket);
            self::writeCommand($socket, base64_encode($username));
            self::readResponse($socket);
            self::writeCommand($socket, base64_encode($password));
            self::readResponse($socket);

            self::writeCommand($socket, 'MAIL FROM:<' . $fromAddress . '>');
            self::readResponse($socket);
            self::writeCommand($socket, 'RCPT TO:<' . $recipient . '>');
            self::readResponse($socket);
            self::writeCommand($socket, 'DATA');
            self::readResponse($socket);

            $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
            $headers = [
                'From: ' . self::formatAddress($fromName, $fromAddress),
                'To: <' . $recipient . '>',
                'Subject: ' . $encodedSubject,
                'MIME-Version: 1.0',
                'Content-Type: text/html; charset=UTF-8',
                'Content-Transfer-Encoding: 8bit',
            ];
            $message = implode("\r\n", $headers) . "\r\n\r\n" . $htmlBody . "\r\n.";
            fwrite($socket, $message . "\r\n");
            self::readResponse($socket);
            self::writeCommand($socket, 'QUIT');
            self::readResponse($socket);
        } finally {
            fclose($socket);
        }
    }

    private static function formatAddress(string $name, string $address): string
    {
        return $name !== '' ? '"' . str_replace('"', '\\"', $name) . '" <' . $address . '>' : $address;
    }

    private static function writeCommand($socket, string $command): void
    {
        if (fwrite($socket, $command . "\r\n") === false) {
            throw new RuntimeException('Could not communicate with the SMTP server.');
        }
    }

    private static function readResponse($socket): string
    {
        $response = '';
        while (($line = fgets($socket, 515)) !== false) {
            $response .= $line;
            if (isset($line[3]) && $line[3] === ' ') {
                break;
            }
        }
        if (preg_match('/\A([45])\d{2}(?:\\s|$)/', $response) === 1) {
            throw new RuntimeException('The SMTP server rejected the request.');
        }
        if ($response === '') {
            throw new RuntimeException('The SMTP server returned an empty response.');
        }
        return $response;
    }
}
