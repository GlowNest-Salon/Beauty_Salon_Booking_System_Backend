<?php

namespace App\Services;

use Google\Client;
use Google\Service\Gmail;
use Google\Service\Gmail\Message;
use Illuminate\Mail\Mailable;
use Exception;

class GmailService
{
    protected function getClient(): Client
    {
        $client = new Client();

        $client->setClientId(config('services.google.client_id'));
        $client->setClientSecret(config('services.google.client_secret'));

        $client->setScopes([
            Gmail::GMAIL_SEND
        ]);

        $client->setAccessType('offline');

        $refreshToken = config('services.google.refresh_token');

        if (!$refreshToken) {
            throw new Exception('Google refresh token is not configured.');
        }

        $token = $client->fetchAccessTokenWithRefreshToken(
            $refreshToken
        );

        if (isset($token['error'])) {
            throw new Exception(
                $token['error_description'] ?? 'Google authentication failed.'
            );
        }

        $client->setAccessToken($token);

        return $client;
    }

    public function send(string $recipient, Mailable $mail): void
    {
        $client = $this->getClient();

        $gmail = new Gmail($client);

        // Render existing Laravel email template
        $html = $mail->render();

        // Get email subject
        $envelope = $mail->envelope();

        $subject = $envelope->subject;

        $sender = config('services.google.mail_address');

        // Build email message
        $rawMessage = implode("\r\n", [
            "From: My Beauty Salon <{$sender}>",
            "To: {$recipient}",
            "Subject: {$subject}",
            "MIME-Version: 1.0",
            "Content-Type: text/html; charset=UTF-8",
            "Content-Transfer-Encoding: base64",
            "",
            chunk_split(base64_encode($html))
        ]);

        // Encode message for Gmail API
        $encodedMessage = rtrim(
            strtr(base64_encode($rawMessage), '+/', '-_'),
            '='
        );

        $message = new Message();

        $message->setRaw($encodedMessage);

        // Send email
        $gmail->users_messages->send('me', $message);
    }
}