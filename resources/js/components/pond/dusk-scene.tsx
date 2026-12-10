/** The Friendswood, Texas road sign from the client's mockup, drawn so it stays crisp at any size. */
export function FriendswoodSign() {
    return (
        <svg className="hm-sign" viewBox="0 0 360 200" shapeRendering="crispEdges" role="img" aria-label="Friendswood, Texas road sign">
            <defs>
                <linearGradient id="sign-sky" x1="0" y1="0" x2="0" y2="1">
                    <stop offset="0" stopColor="#ffd9b0" />
                    <stop offset=".6" stopColor="#f5b0c6" />
                    <stop offset="1" stopColor="#b9a4e6" />
                </linearGradient>
            </defs>
            <rect width="360" height="200" fill="url(#sign-sky)" />
            <ellipse cx="300" cy="130" rx="120" ry="60" fill="#ffe7b8" opacity=".55" />
            <rect x="70" y="120" width="8" height="70" fill="#3b4a44" />
            <rect x="196" y="120" width="8" height="70" fill="#3b4a44" />
            <g transform="rotate(-4 140 85)">
                <rect x="20" y="40" width="230" height="86" fill="#0f5a46" stroke="#fff" strokeWidth="5" />
                <text x="135" y="72" textAnchor="middle" fill="#fff" fontFamily="Georgia, serif" fontSize="21" fontWeight="700" letterSpacing="1">
                    FRIENDSWOOD
                </text>
                <line x1="46" y1="92" x2="88" y2="92" stroke="#fff" strokeWidth="2" />
                <text x="135" y="106" textAnchor="middle" fill="#fff" fontFamily="Georgia, serif" fontSize="18" letterSpacing="3">
                    ★ TEXAS ★
                </text>
                <line x1="182" y1="92" x2="224" y2="92" stroke="#fff" strokeWidth="2" />
            </g>
            <path d="M0 200V176c20-18 30-26 44-30 4 18 8 34 14 54zM250 200c4-26 10-44 20-56 6 20 8 38 20 56zM330 200c-2-24 2-40 8-56 10 18 14 36 22 56z" fill="#3a5c2c" />
        </svg>
    );
}
