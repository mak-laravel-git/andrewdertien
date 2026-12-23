<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Enums\GuardEnum;
use App\Enums\Interest;
use App\Enums\PurchaseStatus;
use App\Enums\RoleEnum;
use Database\Factories\UserFactory;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Spatie\Permission\Traits\HasRoles;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

#[Fillable([
    'name', 'username', 'email', 'phone', 'password', 'avatar', 'location', 'date_of_birth',
    'dreams', 'fun', 'treats', 'boost', 'interests', 'about', 'open_to_romance',
])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable, TwoFactorAuthenticatable;

    /**
     * The four profile sections every member can fill in (all optional).
     *
     * @var list<string>
     */
    public const PROFILE_CATEGORIES = ['dreams', 'fun', 'treats', 'boost'];

    /**
     * Minimum age for Romantic Connections.
     */
    public const ROMANCE_MINIMUM_AGE = 18;

    /**
     * Whether the member's stated date of birth makes them an adult.
     */
    public function isAdult(): bool
    {
        return $this->date_of_birth !== null
            && $this->date_of_birth->age >= self::ROMANCE_MINIMUM_AGE;
    }

    /**
     * Romantic Connections only counts when an adult has opted in.
     */
    public function isOpenToRomance(): bool
    {
        return $this->open_to_romance && $this->isAdult();
    }

    /**
     * The member's chosen interests as display labels, in the order they were picked.
     *
     * @return list<array{value: string, label: string}>
     */
    public function interestLabels(): array
    {
        return collect($this->interests ?? [])
            ->map(fn (string $value): ?Interest => Interest::tryFrom($value))
            ->filter()
            ->map(fn (Interest $interest): array => ['value' => $interest->value, 'label' => $interest->label()])
            ->values()
            ->all();
    }

    /**
     * Public URL of the profile picture, if one has been uploaded.
     */
    public function avatarUrl(): ?string
    {
        if (! $this->avatar) {
            return null;
        }

        return str_starts_with($this->avatar, 'http')
            ? $this->avatar
            : Storage::disk('public')->url($this->avatar);
    }

    /**
     * The fields shown on a member's public profile. Email, date of birth and
     * other account details are deliberately left out.
     *
     * @return array{id: int, name: string, username: string|null, location: string|null, avatar_url: string|null, dreams: string|null, fun: string|null, treats: string|null, boost: string|null, open_to_romance: bool, member_since: string}
     */
    public function toPublicProfile(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'username' => $this->username,
            'location' => $this->location,
            'avatar_url' => $this->avatarUrl(),
            'dreams' => $this->dreams,
            'fun' => $this->fun,
            'treats' => $this->treats,
            'boost' => $this->boost,
            'about' => $this->about,
            'interests' => $this->interestLabels(),
            'interest_values' => $this->interests ?? [],
            'open_to_romance' => $this->isOpenToRomance(),
            'member_since' => $this->created_at?->format('F Y') ?? '',
        ];
    }

    /**
     * Members who have chosen a username can be found and visited.
     *
     * @param  Builder<User>  $query
     */
    #[Scope]
    protected function discoverable(Builder $query): void
    {
        $query->whereNotNull('username');
    }

    public function guardName(): string
    {
        return GuardEnum::WEB->value;
    }

    /**
     * Whether this account holds the admin role.
     */
    public function isAdmin(): bool
    {
        return $this->hasRole(RoleEnum::ADMIN->value);
    }

    /**
     * Every attempt this member has made to buy a pond, with its payment.
     *
     * @return HasMany<PondPurchase, $this>
     */
    public function pondPurchases(): HasMany
    {
        return $this->hasMany(PondPurchase::class);
    }

    /**
     * Whether this member has a paid toss of this ball.
     */
    public function hasTossed(Pond $pond): bool
    {
        return $this->pondPurchases()
            ->where('pond_id', $pond->id)
            ->where('status', PurchaseStatus::PAID)
            ->exists();
    }

    /**
     * What a giver sees about this member while tossing them a ball.
     *
     * @return array{id: int, name: string, username: string|null, avatar_url: string|null, ask: string|null, can_receive: bool}
     */
    public function toRecipient(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'username' => $this->username,
            'avatar_url' => $this->avatarUrl(),
            'ask' => $this->mainAsk(),
            'can_receive' => $this->canBeTossedABall(),
        ];
    }

    /**
     * Balls other members have tossed to this member.
     *
     * @return HasMany<PondPurchase, $this>
     */
    public function receivedPurchases(): HasMany
    {
        return $this->hasMany(PondPurchase::class, 'recipient_id');
    }

    /**
     * The lines of this member's wallet ledger.
     *
     * @return HasMany<WalletEntry, $this>
     */
    public function walletEntries(): HasMany
    {
        return $this->hasMany(WalletEntry::class);
    }

    /**
     * Every time this member has asked for money in their wallet to be paid out.
     *
     * @return HasMany<WithdrawalRequest, $this>
     */
    public function withdrawalRequests(): HasMany
    {
        return $this->hasMany(WithdrawalRequest::class);
    }

    /**
     * Email the member their password reset link. If the mail server is down they are told so and can
     * try again straight away, instead of landing on an error page.
     *
     * @param  string  $token
     *
     * @throws ValidationException
     */
    public function sendPasswordResetNotification(#[\SensitiveParameter] $token): void
    {
        try {
            $this->notify(new ResetPassword($token));
        } catch (TransportExceptionInterface $exception) {
            report($exception);
            Password::broker(config('fortify.passwords'))->deleteToken($this);

            throw ValidationException::withMessages(['email' => 'We could not send the email just now. Please try again in a few minutes.']);
        }
    }

    /**
     * Whether a ball can be tossed to this member. Never to a member known to be under 18.
     */
    public function canBeTossedABall(): bool
    {
        return $this->date_of_birth === null || $this->isAdult();
    }

    /**
     * Whether this member can ask for money in their wallet to be paid out. Only adults can.
     */
    public function canWithdraw(): bool
    {
        return $this->isAdult();
    }

    /**
     * What this member has shared with the community.
     *
     * @return HasMany<CommunityPost, $this>
     */
    public function communityPosts(): HasMany
    {
        return $this->hasMany(CommunityPost::class);
    }

    /**
     * Messages other members have sent to this member.
     *
     * @return HasMany<Message, $this>
     */
    public function receivedMessages(): HasMany
    {
        return $this->hasMany(Message::class, 'recipient_id');
    }

    /**
     * How many messages this member has not opened yet.
     */
    public function unreadMessageCount(): int
    {
        return $this->receivedMessages()->whereNull('read_at')->count();
    }

    /**
     * The small "who is this" card used beside posts, comments and conversations.
     *
     * @return array{id: int, name: string, username: string|null, avatar_url: string|null}
     */
    public function toMemberChip(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'username' => $this->username,
            'avatar_url' => $this->avatarUrl(),
        ];
    }

    /**
     * The one thing this member is asking for, shown on their card: their dream, otherwise something smaller.
     */
    public function mainAsk(): ?string
    {
        foreach (['dreams', 'treats', 'fun', 'boost'] as $field) {
            if (filled($this->{$field})) {
                return $this->{$field};
            }
        }

        return null;
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_confirmed_at' => 'datetime',
            'date_of_birth' => 'date',
            'interests' => 'array',
            'open_to_romance' => 'boolean',
        ];
    }
}
