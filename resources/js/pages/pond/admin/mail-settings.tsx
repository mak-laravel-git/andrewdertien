import { Head, router, useForm, usePage } from '@inertiajs/react';
import {
    CircleAlert,
    CircleCheck,
    Save,
    Send,
    ServerCog,
    ShieldCheck,
    Trash2,
} from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import { Modal, PondShell } from '@/components/pond/ui';
import adminMail from '@/routes/admin/mail';

type Props = {
    mailbox: {
        host: string;
        port: number;
        encryption: 'ssl' | 'tls';
        username: string;
        from_address: string;
        from_name: string;
    };
    source: 'dashboard' | 'environment' | 'none';
    testEmail: string;
    canEdit: boolean;
};

function FieldError({ message }: { message?: string }) {
    return message ? (
        <p className="pd-field-error" role="alert">
            {message}
        </p>
    ) : null;
}

function MailStatus({
    source,
    from,
}: {
    source: Props['source'];
    from: string;
}) {
    if (source === 'dashboard') {
        return (
            <div className="pd-notice pd-notice-ok" data-test="mail-status">
                <CircleCheck size={19} />
                <div>
                    <strong>Email is set up</strong>
                    <p>The site sends its email from {from}.</p>
                </div>
            </div>
        );
    }

    if (source === 'environment') {
        return (
            <div className="pd-notice pd-notice-warn" data-test="mail-status">
                <ServerCog size={19} />
                <div>
                    <strong>Email is using the server settings</strong>
                    <p>Save a mailbox below to manage it from here instead.</p>
                </div>
            </div>
        );
    }

    return (
        <div className="pd-notice pd-notice-error" data-test="mail-status">
            <CircleAlert size={19} />
            <div>
                <strong>Email is not set up</strong>
                <p>
                    Password resets and notifications do not reach anyone until
                    you save a mailbox below.
                </p>
            </div>
        </div>
    );
}

/** Sends one short email, so an admin can see that the site's email really arrives. */
function TestEmailPanel({ testEmail }: { testEmail: string }) {
    const form = useForm({ test_email: testEmail });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.submit(adminMail.test(), { preserveScroll: true });
    };

    return (
        <form
            onSubmit={submit}
            className="pond-panel"
            data-test="test-email-panel"
        >
            <div className="pond-panel-header">
                <div>
                    <h2>Send a test email</h2>
                    <p>
                        Send one to an inbox you can open. If it lands in spam,
                        mark it as not spam.
                    </p>
                </div>
            </div>
            <label className="pond-form-label">
                Send it to
                <input
                    className="pond-input"
                    type="email"
                    value={form.data.test_email}
                    onChange={(event) =>
                        form.setData('test_email', event.target.value)
                    }
                    required
                    data-test="test-email"
                />
                <FieldError message={form.errors.test_email} />
            </label>
            <div className="pd-settings-actions">
                <button
                    type="submit"
                    className="pond-btn pond-btn-outline-dark"
                    disabled={form.processing}
                    data-test="send-test-email"
                >
                    <Send size={16} />{' '}
                    {form.processing ? 'Sending…' : 'Send test email'}
                </button>
            </div>
        </form>
    );
}

export default function MailSettings({
    mailbox,
    source,
    testEmail,
    canEdit,
}: Props) {
    const [isRemoving, setIsRemoving] = useState(false);
    const isSaved = source === 'dashboard';
    const { errors } = usePage().props as {
        errors: Record<string, string | undefined>;
    };
    const form = useForm({
        ...mailbox,
        port: String(mailbox.port),
        password: '',
    });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.submit(adminMail.update(), {
            preserveScroll: true,
            onSuccess: () => form.reset('password'),
        });
    };

    /** Each kind of encryption has its own usual port, so switch the two together. */
    const chooseEncryption = (encryption: 'ssl' | 'tls') =>
        form.setData((data) => ({
            ...data,
            encryption,
            port: encryption === 'ssl' ? '465' : '587',
        }));

    const removeMailbox = () =>
        router.delete(adminMail.destroy.url(), {
            preserveScroll: true,
            // Start the form over, so it does not go on showing the removed mailbox.
            preserveState: false,
        });

    return (
        <>
            <Head title="Email settings" />
            <PondShell
                page="Email settings"
                subheading="The mailbox the site sends password resets and notifications from."
                demo={false}
            >
                <MailStatus source={source} from={mailbox.from_address} />

                <div className="pd-settings-grid">
                    <form
                        onSubmit={submit}
                        className="pond-panel"
                        data-test="mailbox-panel"
                    >
                        <div className="pond-panel-header">
                            <div>
                                <h2>Mailbox</h2>
                                <p>
                                    Your email provider lists these under SMTP
                                    or outgoing mail settings.
                                </p>
                            </div>
                        </div>

                        <label className="pond-form-label">
                            SMTP host
                            <input
                                className="pond-input"
                                value={form.data.host}
                                onChange={(event) =>
                                    form.setData('host', event.target.value)
                                }
                                autoComplete="off"
                                spellCheck={false}
                                disabled={!canEdit}
                                name="host"
                            />
                            <FieldError message={form.errors.host} />
                        </label>

                        <div className="fl-grid">
                            <label className="pond-form-label">
                                Encryption
                                <select
                                    className="pond-input"
                                    value={form.data.encryption}
                                    onChange={(event) =>
                                        chooseEncryption(
                                            event.target.value as 'ssl' | 'tls',
                                        )
                                    }
                                    disabled={!canEdit}
                                    name="encryption"
                                >
                                    <option value="ssl">SSL</option>
                                    <option value="tls">TLS (STARTTLS)</option>
                                </select>
                                <FieldError message={form.errors.encryption} />
                            </label>
                            <label className="pond-form-label">
                                Port
                                <input
                                    className="pond-input"
                                    type="number"
                                    min={1}
                                    max={65535}
                                    inputMode="numeric"
                                    value={form.data.port}
                                    onChange={(event) =>
                                        form.setData('port', event.target.value)
                                    }
                                    disabled={!canEdit}
                                    name="port"
                                />
                                <FieldError message={form.errors.port} />
                            </label>
                        </div>

                        <label className="pond-form-label">
                            Username
                            <input
                                className="pond-input"
                                value={form.data.username}
                                onChange={(event) =>
                                    form.setData('username', event.target.value)
                                }
                                autoComplete="off"
                                spellCheck={false}
                                disabled={!canEdit}
                                name="username"
                            />
                            <FieldError message={form.errors.username} />
                        </label>

                        <label className="pond-form-label">
                            Mailbox password
                            <input
                                className="pond-input"
                                type="password"
                                value={form.data.password}
                                onChange={(event) =>
                                    form.setData('password', event.target.value)
                                }
                                autoComplete="new-password"
                                disabled={!canEdit}
                                name="password"
                            />
                            {isSaved && (
                                <span className="fl-hint">
                                    A password is saved. Leave blank to keep it.
                                </span>
                            )}
                            <FieldError message={form.errors.password} />
                        </label>

                        <label className="pond-form-label">
                            Sender email
                            <input
                                className="pond-input"
                                type="email"
                                value={form.data.from_address}
                                onChange={(event) =>
                                    form.setData(
                                        'from_address',
                                        event.target.value,
                                    )
                                }
                                disabled={!canEdit}
                                name="from_address"
                            />
                            <span className="fl-hint">
                                Usually the same as the username. Most providers
                                refuse any other address.
                            </span>
                            <FieldError message={form.errors.from_address} />
                        </label>

                        <label className="pond-form-label">
                            Sender name
                            <input
                                className="pond-input"
                                value={form.data.from_name}
                                onChange={(event) =>
                                    form.setData(
                                        'from_name',
                                        event.target.value,
                                    )
                                }
                                disabled={!canEdit}
                                name="from_name"
                            />
                            <FieldError message={form.errors.from_name} />
                        </label>

                        <FieldError message={errors.connection} />

                        {canEdit && (
                            <div className="pd-settings-actions">
                                <button
                                    type="submit"
                                    className="pond-btn pond-btn-primary"
                                    disabled={form.processing}
                                    data-test="save-mail-settings"
                                >
                                    <Save size={16} />{' '}
                                    {form.processing
                                        ? 'Checking the mailbox…'
                                        : 'Save settings'}
                                </button>
                                {isSaved && (
                                    <button
                                        type="button"
                                        className="pond-text-btn pd-danger-text"
                                        onClick={() => setIsRemoving(true)}
                                    >
                                        <Trash2 size={14} /> Remove mailbox
                                    </button>
                                )}
                            </div>
                        )}

                        <div className="pond-form-note">
                            <ShieldCheck size={15} /> The password is encrypted
                            before it is saved and is never sent back to your
                            browser.
                        </div>
                    </form>

                    {canEdit && source !== 'none' && (
                        <TestEmailPanel testEmail={testEmail} />
                    )}
                </div>

                {isRemoving && (
                    <Modal
                        title="Remove this mailbox?"
                        subtitle="Password resets and notifications may stop arriving until a mailbox is saved again."
                        onClose={() => setIsRemoving(false)}
                    >
                        <button
                            className="pond-btn pond-btn-primary pond-wide"
                            onClick={removeMailbox}
                            data-test="confirm-remove-mailbox"
                        >
                            <Trash2 size={16} /> Remove mailbox
                        </button>
                    </Modal>
                )}
            </PondShell>
        </>
    );
}
