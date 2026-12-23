<?php

namespace App\Enums;

enum PondCategory: string
{
    case DREAMS = 'dreams';
    case FUN = 'fun';
    case TREATS = 'treats';
    case BOOST = 'boost';
    case FARM = 'farm';
    case CREATOR = 'creator';
    case FLIRT = 'flirt';

    /**
     * The categories on offer today. The others (Support a Creator and Flirt) are kept for later:
     * their balls stay in the database but cannot be seen or tossed. Add one here to bring it back.
     *
     * @return list<self>
     */
    public static function offered(): array
    {
        return [self::DREAMS, self::FUN, self::TREATS, self::BOOST, self::FARM];
    }

    public function isOffered(): bool
    {
        return in_array($this, self::offered(), true);
    }

    public function label(): string
    {
        return match ($this) {
            self::DREAMS => 'Dream',
            self::FUN => 'Fun',
            self::TREATS => 'Treat',
            self::BOOST => 'Boost',
            self::FARM => 'The Farm Ball',
            self::CREATOR => 'Support a Creator',
            self::FLIRT => 'Flirt',
        };
    }

    /**
     * The golf ball this category wears in the client's artwork.
     */
    public function golfBall(): string
    {
        return match ($this) {
            self::DREAMS => 'golf-violet',
            self::FUN => 'golf-sky',
            self::TREATS => 'golf-orange',
            self::BOOST => 'golf-lime',
            self::FARM => 'golf-farm',
            self::CREATOR => 'golf-pink',
            self::FLIRT => 'golf-rainbow',
        };
    }
}
