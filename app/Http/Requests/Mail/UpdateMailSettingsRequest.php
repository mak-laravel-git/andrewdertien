<?php

namespace App\Http\Requests\Mail;

use App\Support\Mail\MailSettings;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMailSettingsRequest extends FormRequest
{
    /**
     * A blank password means "keep the one that is already saved". That only works for the same
     * mailbox on the same server, so a saved password is never sent anywhere else.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(MailSettings $settings): array
    {
        $saved = $settings->saved();
        $isSameMailbox = $saved !== null
            && $saved->host === $this->input('host')
            && $saved->port === (int) $this->input('port')
            && $saved->encryption === $this->input('encryption')
            && $saved->username === $this->input('username');

        return [
            'host' => ['required', 'string', 'max:255', 'regex:/^[A-Za-z0-9]([A-Za-z0-9.-]*[A-Za-z0-9])?$/'],
            'port' => ['required', 'integer', 'between:1,65535'],
            'encryption' => ['required', Rule::in(['ssl', 'tls'])],
            'username' => ['required', 'string', 'max:255'],
            'password' => [Rule::requiredIf(! $isSameMailbox), 'nullable', 'string', 'max:255'],
            'from_address' => ['required', 'email', 'max:255'],
            'from_name' => ['required', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'host.regex' => 'Enter only the server name, such as smtp.hostinger.com.',
            'password.required' => 'Enter the mailbox password.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['from_address' => 'sender email', 'from_name' => 'sender name'];
    }
}
