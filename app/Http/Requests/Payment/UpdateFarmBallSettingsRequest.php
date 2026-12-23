<?php

namespace App\Http\Requests\Payment;

use App\Models\User;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Whose wallet Farm Balls go to, given as a username or email address, and whether they carry the platform fee.
 */
class UpdateFarmBallSettingsRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'recipient' => [
                'nullable',
                'string',
                'max:255',
                function (string $attribute, mixed $value, Closure $fail): void {
                    $recipient = $this->recipient();

                    if (! $recipient) {
                        $fail('No member has that username or email address.');
                    } elseif (! $recipient->canBeTossedABall()) {
                        $fail("A ball cannot be tossed to {$recipient->name}.");
                    }
                },
            ],
            'fee_free' => ['required', 'boolean'],
        ];
    }

    /**
     * The member that was entered, or null when the field was left empty.
     */
    public function recipient(): ?User
    {
        $entered = ltrim(trim((string) $this->input('recipient')), '@');

        return $entered === ''
            ? null
            : User::query()->where('username', $entered)->orWhere('email', $entered)->first();
    }
}
