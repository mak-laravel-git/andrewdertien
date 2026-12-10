import { Head, Link, usePage } from '@inertiajs/react';
import {
    AdvertiseCallout,
    AdvertiseLink,
} from '@/components/pond/advertise-callout';
import { FriendswoodSign } from '@/components/pond/dusk-scene';
import {
    ArcadeHud,
    ArcadePondScene,
    PixelArrow,
    PixelLotus,
    PixelSprite,
} from '@/components/pond/pixel-art';
import type { PixelSpriteName } from '@/components/pond/pixel-art';
import { useScrollReveal } from '@/components/pond/pond-motion';
import { PublicNavActions } from '@/components/pond/public-shell';
import { Brand } from '@/components/pond/ui';
import { dashboard, register, toss } from '@/routes';
import { index as exploreMembers } from '@/routes/members';
import { index as pondsIndex } from '@/routes/ponds';

const ballTiles = [
    { title: 'Dreams', tone: 'dreams', image: '/askupon/balls/golf-blue.svg' },
    { title: 'Fun', tone: 'fun', image: '/askupon/balls/golf-purple.svg' },
    { title: 'Treats', tone: 'treats', image: '/askupon/balls/golf-gold.svg' },
    { title: 'Boost', tone: 'boost', image: '/askupon/balls/golf-white.svg' },
    { title: 'Flirt', tone: 'flirt', image: '/askupon/balls/golf-flirt.svg' },
    {
        title: 'Support a Creator',
        tone: 'creator',
        image: '/askupon/balls/golf-aqua.svg',
    },
];

const stories = [
    {
        title: 'The Boy and the Pond',
        image: '/askupon/story/boy.jpg',
        alt: 'Andrew as a small boy in a striped shirt',
        position: '50% 32%',
        fit: 'cover' as const,
        paragraphs: [
            'At 10, I snuck out at night, met my friends, collected golf balls from a pond, and sold them back to golfers.',
            'Making money was fun. It was an adventure!',
            'Then came adulthood. And getting a real job.',
        ],
    },
    {
        title: 'The Hard Road',
        image: '/askupon/story/book-cover.jpg',
        alt: 'Cover of Andrew Dertien’s book Uber Dick: Down and Out in San Francisco',
        position: '50% 50%',
        fit: 'contain' as const,
        paragraphs: [
            'Years later came loss, struggle, and rebuilding while supporting my kids.',
        ],
    },
    {
        title: 'My Son’s Vision',
        image: '/askupon/story/james.jpg',
        alt: 'James, Andrew’s son',
        position: '50% 30%',
        fit: 'cover' as const,
        paragraphs: [
            'My son James has a dream. He wants to spend his last year of high school outside the city, on a piece of land where he can raise dogs, grow food, and learn to live off the land.',
            'That curriculum sure does beat SF public schools.',
            'And that’s my dream too! I’ve wanted to leave San Francisco for years.',
        ],
    },
    {
        title: 'Ask Upon a Pond',
        image: null,
        alt: '',
        position: '',
        fit: 'cover' as const,
        paragraphs: [
            'So how are we going to make it happen?',
            'Start a GoFundMe? Eh. Why not create our own thing?',
            'A place where people can connect, share their worlds, give, receive, and help each other make things happen.',
        ],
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

/** Placeholder profiles until James and Andrew send the real ones. */
const sampleProfiles = [
    {
        name: 'James',
        username: 'james',
        image: '/askupon/story/james.jpg',
        position: '45% 30%',
        dream: 'Spend my last year of high school outside the city, on a piece of land where I can raise dogs, grow food, and learn to live off the land.',
    },
    {
        name: 'Andrew',
        username: 'andrew',
        image: null,
        position: '',
        dream: 'Leave San Francisco, build a life on a little land of our own, and help others make things happen along the way.',
    },
];

const howItWorks = [
    {
        title: 'Choose a Ball',
        ball: 'blue',
        body: 'Dream, Fun, Treat or Boost. Pick the one that feels right.',
    },
    {
        title: 'Choose an Amount',
        ball: 'purple',
        body: 'Any ball can be any amount, starting at a dollar.',
    },
    {
        title: 'Toss It',
        ball: 'aqua',
        body: 'Send it their way and watch the ripples spread.',
    },
];

function golfBall(color: string): string {
    return `/askupon/balls/golf-${color}.svg`;
}

export default function Welcome() {
    const { auth } = usePage().props;
    const joinHref = auth?.user ? dashboard() : register();

    useScrollReveal(
        '.rt-tile, .rt-story-card, .rt-muddy-copy, .rt-action, .rt-imagine h2, .rt-profile, .rt-final h2, .rt-step',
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
                aria-labelledby="rt-profiles-title"
            >
                <h2 id="rt-profiles-title" className="rt-heading">
                    <span>Dream Life Profiles</span>
                </h2>
                <p className="rt-subheading">
                    See how it works with two real profiles.
                </p>
                <div className="rt-profile-grid">
                    {sampleProfiles.map((profile) => (
                        <article
                            key={profile.name}
                            className="rt-profile"
                            aria-label={`${profile.name}’s Dream Life profile`}
                        >
                            <div className="rt-profile-media">
                                {profile.image ? (
                                    <img
                                        src={profile.image}
                                        alt={`${profile.name}`}
                                        style={{
                                            objectPosition: profile.position,
                                        }}
                                        loading="lazy"
                                    />
                                ) : (
                                    <span aria-hidden="true">
                                        {profile.name.charAt(0)}
                                    </span>
                                )}
                            </div>
                            <div className="rt-profile-body">
                                <span className="rt-tag">Dream Life</span>
                                <h3>{profile.name}&rsquo;s Dream Life</h3>
                                <p>&ldquo;{profile.dream}&rdquo;</p>
                                <Link
                                    href={toss(profile.username)}
                                    className="rt-btn rt-btn-gold"
                                >
                                    Toss {profile.name} a Ball <PixelArrow />
                                </Link>
                            </div>
                        </article>
                    ))}
                </div>
            </section>

            <section className="rt-once" id="once-upon-a-pond">
                <h2 className="rt-heading">
                    <span>Once Upon a Pond</span>
                </h2>
                <p className="rt-subheading">The story behind the Pond.</p>
                <div className="rt-stories">
                    {stories.map((story, index) => (
                        <article key={story.title} className="rt-story-card">
                            <div
                                className={`rt-story-media ${story.image ? '' : 'rt-story-media-pond'} ${story.fit === 'contain' ? 'rt-story-media-contain' : ''}`}
                            >
                                {story.image ? (
                                    <img
                                        src={story.image}
                                        alt={story.alt}
                                        style={{
                                            objectPosition: story.position,
                                            objectFit: story.fit,
                                        }}
                                        loading="lazy"
                                    />
                                ) : (
                                    <PixelLotus />
                                )}
                            </div>
                            <div className="rt-story-body">
                                <span className="rt-tag">
                                    Chapter {index + 1}
                                </span>
                                <h3>{story.title}</h3>
                                {story.paragraphs.map((paragraph) => (
                                    <p key={paragraph}>{paragraph}</p>
                                ))}
                            </div>
                        </article>
                    ))}
                </div>
            </section>

            <section className="rt-muddy" id="muddy-bottoms">
                <div className="rt-muddy-card">
                    <FriendswoodSign />
                    <div className="rt-muddy-copy">
                        <h2 className="rt-heading rt-heading-left">
                            <span>Let&rsquo;s Talk Muddy Bottoms</span>
                        </h2>
                        <p>
                            Back in Friendswood, Texas, we&rsquo;d wade barefoot
                            into muddy ponds in the humid summer heat, feeling
                            around with our feet.
                        </p>
                        <p>
                            And then we&rsquo;d feel it. Something round.
                            Something solid.
                        </p>
                        <p>A golf ball!</p>
                        <p className="rt-chaching">
                            <PixelSprite name="coin" size={4} /> Cha-ching!
                        </p>
                        <p>
                            Finding those golf balls felt like discovering
                            treasure. A little money. A little adventure. A
                            whole lot of possibility.
                        </p>
                        <p>
                            That&rsquo;s the feeling we want to bring to the
                            Pond.
                        </p>
                        <p>
                            Every time you collect a ball. Give a ball. Receive
                            a ball.
                        </p>
                        <p className="rt-quantum">
                            Maybe they&rsquo;re quantum balls. Part money. Part
                            hope. Who knows how far one might go?
                        </p>
                    </div>
                </div>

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
