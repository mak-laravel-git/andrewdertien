<?php

namespace App\Support\Mail;

use App\Models\MailSetting;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Foundation\Application;

/**
 * Sends the site's email through the mailbox an admin saved in the dashboard. Until one is saved,
 * or once it is removed, email goes out the way the server's own settings say.
 */
class MailSettings
{
    /** The name the dashboard's mailbox has among Laravel's mailers. */
    private const MAILER = 'dashboard';

    /** Seconds to wait for the mail server, so a visitor is never left hanging. */
    private const TIMEOUT = 15;

    /** @var array{default: ?string, from: array{address: ?string, name: ?string}} */
    private array $server;

    public function __construct(private Application $app, private Repository $config)
    {
        $this->server = ['default' => $config->get('mail.default'), 'from' => $config->get('mail.from')];
    }

    public function saved(): ?MailSetting
    {
        return MailSetting::query()->first();
    }

    /**
     * Where the mailbox in use was set up: in the dashboard, on the server, or nowhere, in which
     * case email is only written to a log.
     *
     * @return 'dashboard'|'environment'|'none'
     */
    public function source(): string
    {
        return match (true) {
            $this->saved() !== null => 'dashboard',
            in_array($this->server['default'], [null, 'log', 'array'], true) => 'none',
            default => 'environment',
        };
    }

    /**
     * Point Laravel at the saved mailbox. Safe to call as often as needed: nothing is rebuilt
     * unless the settings changed.
     */
    public function apply(): void
    {
        // A mailbox that cannot be read must not stop the page or job that wanted to send an email.
        $setting = rescue(fn (): ?MailSetting => $this->saved());
        $mail = [
            ...$this->server,
            'mailers.'.self::MAILER => null,
            ...($setting ? rescue(fn (): array => $this->configFor($setting), []) : []),
        ];
        $changed = array_filter($mail, fn (mixed $value, string $key): bool => $this->config->get("mail.{$key}") !== $value, ARRAY_FILTER_USE_BOTH);

        if ($changed === []) {
            return;
        }

        foreach ($changed as $key => $value) {
            $this->config->set("mail.{$key}", $value);
        }

        if ($this->app->resolved('mail.manager')) {
            $this->app->make('mail.manager')->forgetMailers();
        }
    }

    /**
     * How Laravel reaches a mailbox.
     *
     * @param  array{host: string, port: int|string, encryption: string, username: string, password: string}  $mailbox
     * @return array<string, mixed>
     */
    public function mailer(array $mailbox): array
    {
        return [
            'transport' => 'smtp',
            'scheme' => $mailbox['encryption'] === 'ssl' ? 'smtps' : 'smtp',
            'host' => $mailbox['host'],
            'port' => (int) $mailbox['port'],
            'username' => $mailbox['username'],
            'password' => $mailbox['password'],
            // Never send the password over a connection that is not encrypted.
            'require_tls' => $mailbox['encryption'] !== 'ssl',
            'timeout' => self::TIMEOUT,
            'local_domain' => $this->config->get('mail.mailers.smtp.local_domain'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function configFor(MailSetting $setting): array
    {
        return [
            'default' => self::MAILER,
            'from' => ['address' => $setting->from_address, 'name' => $setting->from_name],
            'mailers.'.self::MAILER => $this->mailer($setting->only(['host', 'port', 'encryption', 'username', 'password'])),
        ];
    }
}
