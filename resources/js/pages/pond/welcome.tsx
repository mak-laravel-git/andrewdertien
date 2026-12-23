import { Head, Link, usePage } from '@inertiajs/react';
import {
    AdvertiseCallout,
    AdvertiseLink,
} from '@/components/pond/advertise-callout';
import {
    ArcadeHud,
    ArcadePondScene,
    PixelArrow,
    PixelSprite,
} from '@/components/pond/pixel-art';
import type { PixelSpriteName } from '@/components/pond/pixel-art';
import { useScrollReveal } from '@/components/pond/pond-motion';
import { PublicNavActions } from '@/components/pond/public-shell';
import { StoryVideo } from '@/components/pond/story-video';
import { Brand } from '@/components/pond/ui';
import { dashboard, farmBall, register } from '@/routes';
import { edit as editProfile } from '@/routes/member-profile';
import { index as exploreMembers } from '@/routes/members';
import { index as pondsIndex } from '@/routes/ponds';

/** The balls on offer, in the same colours as on The Balls page. */
const ballTiles = [
    {
        title: 'Dream',
        tone: 'dreams',
        image: '/askupon/balls/golf-violet.svg',
    },
    { title: 'Fun', tone: 'fun', image: '/askupon/balls/golf-sky.svg' },
    {
        title: 'Treat',
        tone: 'treats',
        image: '/askupon/balls/golf-orange.svg',
    },
    { title: 'Boost', tone: 'boost', image: '/askupon/balls/golf-lime.svg' },
    {
        title: 'The Farm Ball',
        tone: 'farm',
        image: '/askupon/balls/golf-farm.webp',
    },
];

const actions: { title: string; sprite: PixelSpriteName; body: string }[] = [
    {
        title: 'Collect',
        sprite: 'coin',
        body: 'Find your favorites. Build your collection.',
    },
    {
        title: 'Give',
        sprite: 'gift',
        body: 'Make someone’s day. Send a ball their way.',
    },
    {
        title: 'Receive',
        sprite: 'heart',
        body: 'Share your world. See what comes your way.',
    },
    {
        title: 'Play',
        sprite: 'invader',
        body: 'A little adventure. See where your balls go.',
    },
];

const howItWorks = [
    {
        title: 'Choose a Ball',
        ball: 'violet',
        body: 'Dream, Fun, Treat, Boost or the Farm Ball. Pick the one that feels right.',
    },
    {
        title: 'Choose an Amount',
        ball: 'sky',
        body: 'Any ball can be any amount, starting at a dollar.',
    },
    {
        title: 'Toss It',
        ball: 'orange',
        body: 'Send it their way and watch the ripples spread.',
    },
];

/** 11:11 SOUL, Volume I: Just Texas. */
const justTexasUrl = 'https://a.co/d/0bqz2TXG';

function golfBall(color: string): string {
    return `/askupon/balls/golf-${color}.svg`;
}

export default function Welcome() {
    const { auth } = usePage().props;
    const joinHref = auth?.user ? dashboard() : register();
    const profileHref = auth?.user ? editProfile() : register();

    useScrollReveal(
        '.rt-tile, .rt-dream, .rt-book, .rt-pondman-copy, .rt-action, .rt-imagine h2, .rt-final h2, .rt-step',
    );

    return (
        <div className="pond-home askupon-home rt-page">
            <Head title="Connect. Share your world. Give and receive." />

            <section className="rt-hero">
                <header className="rt-nav">
                    <nav className="askupon-nav">
                        <Brand dark />
                        <div className="hm-nav-links">
                            <Link href={exploreMembers()}>
                                Explore the Pond
                            </Link>
                            <a href="#how-it-works">How It Works</a>
                            <a href="#once-upon-a-pond">Our Story</a>
                            <Link href={pondsIndex()}>The Balls</Link>
                            <AdvertiseLink />
                        </div>
                        <div className="askupon-nav-actions">
                            <PublicNavActions />
                        </div>
                    </nav>
                </header>

                <ArcadeHud />

                <div className="rt-hero-grid">
                    <div className="rt-hero-copy">
                        <p className="rt-title" aria-hidden="true">
                            <span>Ask Upon A Pond</span>
                            <sup>™</sup>
                        </p>
                        <p className="rt-subtitle">A Generosity Game</p>

                        <h1>
                            Connect. Share your world.{' '}
                            <span>Give and receive.</span>
                        </h1>

                        <div className="rt-boost">
                            <p className="rt-boost-lead">
                                Big dreams. Small gifts. Endless ripples.
                            </p>
                            <p className="rt-boost-line">
                                Give someone a little boost starting at just{' '}
                                <strong>$1</strong>
                            </p>
                        </div>

                        <div className="rt-hero-buttons">
                            <Link
                                href={exploreMembers()}
                                className="rt-btn rt-btn-red"
                            >
                                Explore the Pond <PixelArrow />
                            </Link>
                            <Link
                                href={joinHref}
                                className="rt-btn rt-btn-night"
                            >
                                Join the Pond <PixelArrow />
                            </Link>
                        </div>

                        <p className="rt-hero-line">
                            Share something you&rsquo;re dreaming about, or toss
                            someone a ball to help make their day.
                        </p>
                        <p className="rt-hero-small">
                            A little Insta. A little Cash App. A little
                            GoFundMe. Even a little Tinder (if you check that
                            box). A whole lot of experimentation.{' '}
                            <em>All in one Pond.</em>
                        </p>
                    </div>

                    <div className="rt-hero-art">
                        <ArcadePondScene />
                        <nav className="rt-menu" aria-label="Pond menu">
                            <Link href={exploreMembers()} className="is-first">
                                Enter the Pond
                            </Link>
                            <a href="#how-it-works">How to Play</a>
                            <Link href={pondsIndex()}>The Balls</Link>
                            <a href="#once-upon-a-pond">Our Story</a>
                        </nav>
                    </div>
                </div>
            </section>

            <section
                className="rt-tiles-wrap"
                id="explore"
                aria-labelledby="rt-tiles-title"
            >
                <h2 id="rt-tiles-title" className="rt-heading">
                    <span>Choose a Ball</span>
                </h2>
                <p className="rt-subheading">Pick the one that feels right.</p>
                <div className="rt-tiles">
                    {ballTiles.map((tile) => (
                        <div
                            key={tile.title}
                            className={`rt-tile rt-tile-${tile.tone}`}
                        >
                            <img src={tile.image} alt="" />
                            <strong>{tile.title}</strong>
                        </div>
                    ))}
                </div>
            </section>

            <section
                className="rt-how"
                id="how-it-works"
                aria-labelledby="rt-how-title"
            >
                <h2 id="rt-how-title" className="rt-heading">
                    <span>How It Works</span>
                </h2>
                <p className="rt-subheading">
                    Choose a Ball. Choose an Amount. Toss It.
                </p>
                <div className="rt-steps">
                    {howItWorks.map((step, index) => (
                        <article key={step.title} className="rt-step">
                            <span className="rt-step-number">
                                Level {index + 1}
                            </span>
                            <img src={golfBall(step.ball)} alt="" />
                            <h3>{step.title}</h3>
                            <p>{step.body}</p>
                        </article>
                    ))}
                </div>
            </section>

            <section className="hm-advertise rt-advertise" id="advertise">
                <AdvertiseCallout />
            </section>

            <section
                className="rt-profiles"
                id="dream-life"
                aria-labelledby="rt-dream-title"
            >
                <h2 id="rt-dream-title" className="rt-heading">
                    <span>Our Dream Life</span>
                </h2>
                <article className="rt-dream">
                    <img
                        className="rt-dream-art"
                        src="/askupon/story/dream-life.webp"
                        alt="Andrew and James with their dog Peter, beside the pond at sunset"
                        width={1536}
                        height={1024}
                        loading="lazy"
                    />
                    <div className="rt-dream-body">
                        <h3>Father. Son. Peter.</h3>
                        <p className="rt-players">
                            Three players. One dream.{' '}
                            <PixelSprite name="gamepad" size={3} />
                        </p>
                        <p>
                            Born and raised in San Francisco, James wants to
                            spend his senior year of high school outside the
                            city, on a piece of land where raising dogs, growing
                            food, and learning to live off the land become part
                            of his curriculum.
                        </p>
                        <p>
                            <em>
                                Maybe even have a rooster for an alarm clock.
                            </em>
                        </p>
                        <p>
                            As it turns out, his dad, Andrew, has been wanting
                            to leave the city for years.
                        </p>
                        <p>
                            So how does a father-and-son team make a dream like
                            that happen?
                        </p>
                        <p>
                            <strong>They build a Pond.</strong>
                            <br />
                            For themselves. And for you.
                        </p>
                        <p>Help us get out of San Francisco!</p>
                        <div className="rt-farm">
                            <img
                                src="/askupon/balls/golf-farm.webp"
                                alt=""
                                width={384}
                                height={384}
                                loading="lazy"
                            />
                            <div>
                                <h4>The Farm Ball</h4>
                                <p>
                                    Help a father and son trade the city for the
                                    country.
                                </p>
                            </div>
                        </div>
                        <Link
                            href={farmBall()}
                            className="rt-btn rt-btn-gold rt-btn-big"
                        >
                            <span className="rt-btn-ball" aria-hidden="true" />
                            Toss Us a Farm Ball <PixelArrow />
                        </Link>
                    </div>
                </article>
            </section>

            <section
                className="rt-once"
                id="once-upon-a-pond"
                aria-labelledby="rt-once-title"
            >
                <h2 id="rt-once-title" className="rt-heading">
                    <span>Once Upon a Pond</span>
                </h2>
                <p className="rt-subheading">The story behind the Pond.</p>
                <StoryVideo />
            </section>

            <section
                className="rt-pondman"
                id="the-pond-man-cometh"
                aria-labelledby="rt-pondman-title"
            >
                <h2 id="rt-pondman-title" className="rt-heading">
                    <span>The Pond Man Cometh</span>
                </h2>
                <div className="rt-pondman-grid">
                    <div className="rt-books">
                        <figure className="rt-book">
                            <img
                                src="/askupon/story/pond-man.webp"
                                alt="Cover of 11:11 SOUL, Volume II: The Pond Man Cometh"
                                width={800}
                                height={1200}
                                loading="lazy"
                            />
                            <figcaption>
                                Volume II <span>Coming soon</span>
                            </figcaption>
                        </figure>
                        <figure className="rt-book rt-book-small">
                            <a
                                href={justTexasUrl}
                                target="_blank"
                                rel="noopener noreferrer"
                            >
                                <img
                                    src="/askupon/story/just-texas.webp"
                                    alt="Cover of 11:11 SOUL, Volume I: Just Texas"
                                    width={800}
                                    height={1200}
                                    loading="lazy"
                                />
                            </a>
                            <figcaption>
                                Volume I{' '}
                                <a
                                    href={justTexasUrl}
                                    target="_blank"
                                    rel="noopener noreferrer"
                                >
                                    Get it on Amazon
                                </a>
                            </figcaption>
                        </figure>
                    </div>
                    <div className="rt-pondman-copy">
                        <p>
                            After 25 years in San Francisco, I&rsquo;m throwing
                            my hat into the startup ring. If you can&rsquo;t
                            beat &rsquo;em, join &rsquo;em!
                        </p>
                        <p>
                            I&rsquo;m the CEO of Ask Upon a Pond. My son is my
                            co-founder. And I&rsquo;ll be documenting our
                            adventures as we build it together.
                        </p>
                        <p>
                            Volume One, 11:11 SOUL — Just Texas, tells the story
                            of my first startup at ten years old. Sneaking out
                            of the house with my friends, retrieving golf balls
                            from a pond, and selling them back to golfers. The
                            adventures, the obstacles, and those glorious
                            moments spent counting our cash.
                        </p>
                        <p>
                            Forty-something years later, I&rsquo;m back at the
                            Pond.
                        </p>
                        <p>
                            <strong>
                                Read how it all began.
                                <br />
                                Help write what happens next.
                            </strong>
                        </p>
                        <Link
                            href={profileHref}
                            className="rt-btn rt-btn-gold rt-btn-big"
                        >
                            Create a Profile <PixelArrow />
                        </Link>
                        <p className="rt-pondman-end">
                            Share your dreams here on the Pond.
                        </p>
                        <p className="rt-pondman-end">
                            <em>Who knows? You might wind up</em>
                            <br />
                            in the next volume.
                        </p>
                    </div>
                </div>
            </section>

            <section
                className="rt-ways"
                aria-label="Collect, give, receive and play"
            >
                <div className="rt-actions">
                    {actions.map((action) => (
                        <article key={action.title} className="rt-action">
                            <span className="rt-action-icon">
                                <PixelSprite name={action.sprite} size={5} />
                            </span>
                            <h3>{action.title}</h3>
                            <p>{action.body}</p>
                        </article>
                    ))}
                </div>
            </section>

            <section className="rt-imagine" id="come-on-in">
                <p className="rt-insert" aria-hidden="true">
                    Insert coin
                </p>
                <h2>Imagine your asks have already been answered.</h2>
                <Link href={joinHref} className="rt-btn rt-btn-gold">
                    Come on in! <PixelArrow />
                </Link>
            </section>

            <section className="rt-final">
                <h2>Your Pond. Your People. Your Adventure.</h2>
                <p>
                    Start collecting. Start connecting. Give. Receive. See where
                    it goes.
                </p>
                <Link href={joinHref} className="rt-btn rt-btn-red rt-btn-big">
                    Join the Pond <PixelArrow />
                </Link>
            </section>

            <footer className="rt-footer">
                <Brand dark />
                <span>© 2026 Ask Upon A Pond · askuponapond.com</span>
            </footer>
        </div>
    );
}
