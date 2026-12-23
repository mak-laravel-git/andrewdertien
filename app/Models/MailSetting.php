<?php

namespace App\Models;

use App\Support\Mail\MailSettings;
use Database\Factories\MailSettingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * The mailbox the site sends its email from, as an admin entered it in the dashboard. There is
 * only ever one row, and the password is encrypted at rest.
 */
#[Fillable(['host', 'port', 'encryption', 'username', 'password', 'from_address', 'from_name'])]
#[Hidden(['password'])]
class MailSetting extends Model
{
    /** @use HasFactory<MailSettingFactory> */
    use HasFactory;

    protected static function booted(): void
    {
        // Email sent later in the same request, such as a test email, must use what was just saved.
        static::saved(fn () => app(MailSettings::class)->apply());
        static::deleted(fn () => app(MailSettings::class)->apply());
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'port' => 'integer',
            'password' => 'encrypted',
        ];
    }
}
