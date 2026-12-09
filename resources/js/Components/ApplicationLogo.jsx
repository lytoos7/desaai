// Mark DesaAI: rumah desa sederhana dengan atap dan daun — bukan logo
// bawaan framework.
export default function ApplicationLogo(props) {
    return (
        <svg
            {...props}
            viewBox="0 0 64 64"
            xmlns="http://www.w3.org/2000/svg"
            fill="none"
        >
            {/* Atap rumah */}
            <path
                d="M6 30 L32 8 L58 30"
                stroke="currentColor"
                strokeWidth="5"
                strokeLinecap="round"
                strokeLinejoin="round"
                fill="none"
            />
            {/* Badan rumah */}
            <path
                d="M14 30 V54 H50 V30"
                stroke="currentColor"
                strokeWidth="5"
                strokeLinecap="round"
                strokeLinejoin="round"
                fill="none"
            />
            {/* Daun di tengah: layanan desa yang tumbuh */}
            <path
                d="M32 46 C32 38 36 33 44 32 C44 40 40 45 32 46 Z"
                fill="currentColor"
            />
            <path
                d="M32 46 C32 40 29 36 23 35 C23 41 26 45 32 46 Z"
                fill="currentColor"
                opacity="0.55"
            />
        </svg>
    );
}
