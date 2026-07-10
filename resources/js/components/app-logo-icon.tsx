import type { SVGAttributes } from 'react';

export default function AppLogoIcon(props: SVGAttributes<SVGElement>) {
    return (
        <svg {...props} viewBox="0 0 48 48" xmlns="http://www.w3.org/2000/svg">
            <path
                fillRule="evenodd"
                clipRule="evenodd"
                d="M9 7H17V33H29V41H9V7ZM21 7H28.5L33 27.25L37.5 7H45L38.1 41H29.4L24.75 21.6L20.95 37.75L17.2 33.55L21 7Z"
            />
        </svg>
    );
}
