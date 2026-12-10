import { ArcadePondScene } from '@/components/pond/pixel-art';
import { Brand, SectionEyebrow } from '@/components/pond/ui';
import type { AuthLayoutProps } from '@/types';

export default function AuthPondLayout({
    children,
    title,
    description,
    step,
    wide = false,
}: AuthLayoutProps) {
    return (
        <div className="pond-app pond-auth">
            <Brand dark />

            <div
                className={`pond-auth-card ${wide ? 'pond-auth-card-wide' : ''}`}
            >
                <div className="pond-auth-head">
                    {step ? (
                        <span className="pond-step-pill">{step}</span>
                    ) : (
                        <SectionEyebrow>Ask Upon A Pond</SectionEyebrow>
                    )}
                    <h1>{title}</h1>
                    {description && <p>{description}</p>}
                </div>
                {children}
            </div>

            <ArcadePondScene className="pond-auth-scene" />

            <p className="pond-auth-tagline">
                <strong>
                    Imagine your asks have <em>already been answered.</em>
                </strong>
                Sign up while feeling that feeling. Come on in!
            </p>
        </div>
    );
}
