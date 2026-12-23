import { useRef, useState } from 'react';
import { PixelArrow } from '@/components/pond/pixel-art';

/**
 * The "Once Upon a Pond" film. Nothing downloads or plays until the visitor presses play; after
 * that the browser's own controls take over, including full screen.
 */
export function StoryVideo() {
    const video = useRef<HTMLVideoElement>(null);
    const [hasStarted, setHasStarted] = useState(false);

    const play = () => {
        setHasStarted(true);
        void video.current?.play().catch(() => {
            // The browser's own controls are showing by now, so the visitor can press play there.
        });
        video.current?.focus();
    };

    return (
        <div className="rt-video">
            <video
                ref={video}
                src="/askupon/story/once-upon-a-pond.mp4"
                poster="/askupon/story/once-upon-a-pond-poster.webp"
                width={1280}
                height={720}
                preload="none"
                playsInline
                controls={hasStarted}
                aria-label="Once Upon a Pond, the story behind the Pond"
            />
            {!hasStarted && (
                <button
                    type="button"
                    className="rt-video-play"
                    onClick={play}
                    aria-label="Play the video: Once Upon a Pond"
                >
                    <span className="rt-video-icon">
                        <PixelArrow />
                    </span>
                </button>
            )}
        </div>
    );
}
