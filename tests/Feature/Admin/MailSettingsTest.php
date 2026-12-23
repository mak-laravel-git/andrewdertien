<?php

use App\Enums\RoleEnum;
use App\Mail\TestEmail;
use App\Models\MailSetting;
use App\Models\User;
use App\Support\Mail\MailSettings;
use App\Support\Mail\SmtpConnection;
use App\Support\Mail\SmtpConnectionException;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Mail\MailManager;
use Illuminate\Queue\Events\JobProcessing;
use Illuminate\Queue\Jobs\SyncJob;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Symfony\Component\Mailer\Exception\TransportException;

beforeEach(function () {
    $this->admin = User::factory()->create(['email' => 'ada@example.com']);
    $this->admin->assignRole(RoleEnum::ADMIN->value);

    $this->mailbox = [
        'host' => 'smtp.hostinger.com',
        'port' => 465,
        'encryption' => 'ssl',
        'username' => 'hello@askuponapond.com',
        'password' => 'a-secret-password',
        'from_address' => 'hello@askuponapond.com',
        'from_name' => 'Ask Upon a Pond',
    ];
});

/** A mail server that accepts every mailbox, or refuses with the given message. */
function fakeMailServer(?string $refusal = null): void
{
    test()->mock(SmtpConnection::class, function ($mock) use ($refusal) {
        $expectation = $mock->shouldReceive('verify');
        $refusal === null ? $expectation->andReturnNull() : $expectation->andThrow(new SmtpConnectionException($refusal));
    });
}

test('only an admin can see or change the email settings', function () {
    $member = User::factory()->adult()->create();
    $member->assignRole(RoleEnum::USER->value);

    $this->get(route('admin.mail.edit'))->assertRedirect(route('login'));

    $this->actingAs($member)->get(route('admin.mail.edit'))->assertForbidden();
    $this->put(route('admin.mail.update'), $this->mailbox)->assertForbidden();
    $this->post(route('admin.mail.test'), ['test_email' => 'a@example.com'])->assertForbidden();
    $this->delete(route('admin.mail.destroy'))->assertForbidden();

    expect(MailSetting::count())->toBe(0);
});

test('the form starts with the site\'s own mailbox, so only the password is missing', function () {
    $this->actingAs($this->admin)->get(route('admin.mail.edit'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('pond/admin/mail-settings')
            ->where('mailbox.host', 'smtp.hostinger.com')
            ->where('mailbox.username', 'hello@askuponapond.com')
            ->missing('mailbox.password')
            ->where('source', 'none')
            ->where('testEmail', 'ada@example.com')
            ->where('canEdit', true));
});

test('saving a mailbox stores the password encrypted and sends the site\'s email through it', function () {
    fakeMailServer();

    $this->actingAs($this->admin)->put(route('admin.mail.update'), $this->mailbox)
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.mail.edit'));

    expect(DB::table('mail_settings')->value('password'))->not->toContain('a-secret-password')
        ->and(MailSetting::sole()->password)->toBe('a-secret-password')
        ->and(config('mail.default'))->toBe('dashboard')
        ->and(config('mail.from'))->toBe(['address' => 'hello@askuponapond.com', 'name' => 'Ask Upon a Pond']);

    $transport = app('mail.manager')->mailer()->getSymfonyTransport();

    expect((string) $transport)->toBe('smtps://smtp.hostinger.com')
        ->and($transport->getUsername())->toBe('hello@askuponapond.com')
        ->and($transport->getPassword())->toBe('a-secret-password');

    $this->get(route('admin.mail.edit'))
        ->assertDontSee('a-secret-password')
        ->assertInertia(fn (Assert $page) => $page->where('source', 'dashboard')->missing('mailbox.password'));
});

test('a TLS mailbox never sends the password over an open connection', function () {
    $transport = app('mail.manager')->createSymfonyTransport(
        app(MailSettings::class)->mailer([...$this->mailbox, 'port' => 587, 'encryption' => 'tls'])
    );

    expect((string) $transport)->toBe('smtp://smtp.hostinger.com:587')
        ->and($transport->isTlsRequired())->toBeTrue();
});

test('a mailbox the mail server refuses is not saved', function () {
    fakeMailServer('The mail server did not accept this username and password.');

    $this->actingAs($this->admin)->put(route('admin.mail.update'), $this->mailbox)
        ->assertSessionHasErrors(['connection' => 'The mail server did not accept this username and password.']);

    expect(MailSetting::count())->toBe(0)
        ->and(config('mail.default'))->toBe('array');
});

test('a blank password keeps the saved one, but only for the same mailbox', function () {
    fakeMailServer();
    MailSetting::factory()->create([...$this->mailbox, 'password' => 'saved-password']);

    $this->actingAs($this->admin)
        ->put(route('admin.mail.update'), [...$this->mailbox, 'password' => '', 'from_name' => 'The Pond'])
        ->assertSessionHasNoErrors();

    expect(MailSetting::sole())->from_name->toBe('The Pond')->password->toBe('saved-password');

    $this->put(route('admin.mail.update'), [...$this->mailbox, 'password' => '', 'host' => 'smtp.elsewhere.com'])
        ->assertSessionHasErrors('password');

    expect(MailSetting::sole()->host)->toBe('smtp.hostinger.com');
});

test('mistakes in the form are caught', function (string $field, mixed $value) {
    fakeMailServer();

    $this->actingAs($this->admin)
        ->put(route('admin.mail.update'), [...$this->mailbox, $field => $value])
        ->assertSessionHasErrors($field);
})->with([
    'a web address as host' => ['host', 'https://smtp.hostinger.com'],
    'an impossible port' => ['port', 70000],
    'no encryption' => ['encryption', 'none'],
    'no password the first time' => ['password', ''],
    'a sender that is not an email' => ['from_address', 'hello'],
]);

test('an admin can send a test email', function () {
    Mail::fake();

    $this->actingAs($this->admin)->post(route('admin.mail.test'), ['test_email' => 'someone@example.com'])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.mail.edit'));

    Mail::assertSent(TestEmail::class, 'someone@example.com');
});

test('the test email explains what went wrong', function (string $error, string $explanation) {
    Mail::shouldReceive('to->send')->andThrow(new TransportException($error));

    $this->actingAs($this->admin)->post(route('admin.mail.test'), ['test_email' => 'someone@example.com'])
        ->assertSessionHasErrors('test_email');

    expect(session('errors')->first('test_email'))->toContain($explanation);
})->with([
    'wrong password' => ['Failed to authenticate on SMTP server with username "hello@askuponapond.com"', 'username and password'],
    'unreachable' => ['Connection could not be established with host "ssl://smtp.hostinger.com:465"', 'could not reach'],
    'sender refused' => ['Expected response code "250" but got code "553"', 'sender address'],
]);

test('removing the mailbox goes back to the server\'s own settings', function () {
    $from = config('mail.from');
    MailSetting::factory()->create();

    expect(config('mail.default'))->toBe('dashboard');

    $this->actingAs($this->admin)->delete(route('admin.mail.destroy'))->assertRedirect(route('admin.mail.edit'));

    expect(MailSetting::count())->toBe(0)
        ->and(config('mail.default'))->toBe('array')
        ->and(config('mail.from'))->toBe($from);
});

test('a running queue worker picks up a mailbox that was changed elsewhere', function () {
    app(MailManager::class);
    DB::table('mail_settings')->insert([...$this->mailbox, 'password' => encrypt('a-secret-password', false)]);

    expect(config('mail.default'))->toBe('array');

    event(new JobProcessing('database', new SyncJob(app(), '{}', 'sync', 'default')));

    expect(config('mail.default'))->toBe('dashboard');
});

test('a password that can no longer be decrypted falls back to the server\'s settings', function () {
    DB::table('mail_settings')->insert([...$this->mailbox, 'password' => 'not-encrypted']);

    app(MailSettings::class)->apply();

    expect(config('mail.default'))->toBe('array');
});

test('a member can reset their password through the saved mailbox', function () {
    MailSetting::factory()->create();
    Notification::fake();
    $member = User::factory()->create();

    $this->post(route('password.email'), ['email' => $member->email])->assertSessionHasNoErrors();

    Notification::assertSentTo($member, ResetPassword::class);
});

test('a mail server that is down gives a clear message and lets the member try again at once', function () {
    // Nothing listens on this port, so the connection is refused straight away.
    MailSetting::factory()->create(['host' => '127.0.0.1', 'port' => 1]);
    $member = User::factory()->create();

    $this->post(route('password.email'), ['email' => $member->email])
        ->assertSessionHasErrors(['email' => 'We could not send the email just now. Please try again in a few minutes.']);

    expect(DB::table('password_reset_tokens')->where('email', $member->email)->exists())->toBeFalse();
});

test('an enquiry is kept even when the mail server is down', function () {
    MailSetting::factory()->create(['host' => '127.0.0.1', 'port' => 1]);

    $this->post(route('advertising-inquiries.store'), [
        'name' => 'Pat Podcaster',
        'email' => 'pat@example.com',
        'message' => 'I would like to promote my podcast on the Pond.',
    ])->assertSessionHasNoErrors()->assertRedirect();

    $this->assertDatabaseHas('advertising_inquiries', ['email' => 'pat@example.com']);
});
