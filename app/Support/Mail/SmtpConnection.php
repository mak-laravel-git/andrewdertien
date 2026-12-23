<?php

namespace App\Support\Mail;

use Illuminate\Mail\MailManager;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mailer\Transport\Smtp\SmtpTransport;
use Throwable;

/**
 * Checks that a mail server accepts a mailbox's username and password, without sending anything.
 */
class SmtpConnection
{
    public function __construct(private MailManager $mail) {}

    /**
     * @param  array<string, mixed>  $config
     *
     * @throws SmtpConnectionException
     */
    public function verify(array $config): void
    {
        $transport = $this->mail->createSymfonyTransport($config);

        if (! $transport instanceof SmtpTransport) {
            return;
        }

        try {
            $transport->start();
            $transport->stop();
        } catch (TransportExceptionInterface $exception) {
            throw new SmtpConnectionException(self::explain($exception), previous: $exception);
        }
    }

    /**
     * What went wrong, in words an admin can act on.
     */
    public static function explain(Throwable $exception): string
    {
        $message = $exception->getMessage();

        return match (true) {
            str_contains($message, 'authenticate') => 'The mail server did not accept this username and password. Check the mailbox password and try again.',
            str_contains($message, 'Connection could not be established'), str_contains($message, 'timed out') => 'The site could not reach the mail server. Check the host, port and encryption.',
            default => 'The mail server refused the email. Check that the sender address belongs to this mailbox.',
        };
    }
}
