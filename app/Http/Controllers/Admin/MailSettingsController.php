<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PermissionEnum;
use App\Http\Controllers\Controller;
use App\Http\Requests\Mail\SendTestEmailRequest;
use App\Http\Requests\Mail\UpdateMailSettingsRequest;
use App\Mail\TestEmail;
use App\Models\MailSetting;
use App\Support\Mail\MailSettings;
use App\Support\Mail\SmtpConnection;
use App\Support\Mail\SmtpConnectionException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

/**
 * Where an admin connects the site to the mailbox it sends email from. The password is never sent
 * back to the browser.
 */
class MailSettingsController extends Controller
{
    /**
     * What the form starts with before anything is saved: the site's own mailbox, so only the
     * password is left to enter.
     *
     * @var array<string, string|int>
     */
    private const SUGGESTED = [
        'host' => 'smtp.hostinger.com',
        'port' => 465,
        'encryption' => 'ssl',
        'username' => 'hello@askuponapond.com',
        'from_address' => 'hello@askuponapond.com',
        'from_name' => 'Ask Upon a Pond',
    ];

    public function edit(Request $request, MailSettings $settings): Response
    {
        $saved = $settings->saved();

        return Inertia::render('pond/admin/mail-settings', [
            'mailbox' => $saved?->only(array_keys(self::SUGGESTED)) ?? self::SUGGESTED,
            'source' => $settings->source(),
            'testEmail' => $request->user()->email,
            'canEdit' => $request->user()->can(PermissionEnum::MAIL_SETTINGS_EDIT->value),
        ]);
    }

    /**
     * Save the mailbox, but only once the mail server has accepted it.
     */
    public function update(UpdateMailSettingsRequest $request, MailSettings $settings, SmtpConnection $connection): RedirectResponse
    {
        $data = $request->validated();
        $setting = $settings->saved() ?? new MailSetting;

        if (blank($data['password'] ?? null)) {
            $data['password'] = $setting->password;
        }

        try {
            $connection->verify($settings->mailer($data));
        } catch (SmtpConnectionException $exception) {
            throw ValidationException::withMessages(['connection' => $exception->getMessage()]);
        }

        $setting->fill($data)->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Email settings saved. Send yourself a test email to check that it arrives.']);

        return to_route('admin.mail.edit');
    }

    /**
     * Send a short email straight away, to see that it really arrives.
     */
    public function test(SendTestEmailRequest $request): RedirectResponse
    {
        $address = $request->validated('test_email');

        try {
            Mail::to($address)->send(new TestEmail);
        } catch (TransportExceptionInterface $exception) {
            report($exception);

            throw ValidationException::withMessages(['test_email' => SmtpConnection::explain($exception)]);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => "Test email sent to {$address}. Check the spam folder if it does not show up."]);

        return to_route('admin.mail.edit');
    }

    /**
     * Forget the saved mailbox.
     */
    public function destroy(MailSettings $settings): RedirectResponse
    {
        $settings->saved()?->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Email settings removed.']);

        return to_route('admin.mail.edit');
    }
}
