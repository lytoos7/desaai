import { Link } from '@inertiajs/react';

// Komponen paginasi bersama mengikuti pola halaman Data Warga: menerima
// objek paginator Laravel (data, links, ...) dan merender tautan halamannya.
export default function Pagination({ paginator, className = '' }) {
    if (!paginator || !paginator.links || paginator.links.length <= 3) {
        return null;
    }

    return (
        <div className={`mt-4 flex flex-wrap gap-2 ${className}`}>
            {paginator.links.map((link, i) => (
                <Link
                    key={i}
                    href={link.url || '#'}
                    className={`rounded px-3 py-1 text-sm ${link.active ? 'bg-emerald-600 text-white' : 'bg-white text-gray-700'} ${!link.url ? 'pointer-events-none opacity-40' : ''}`}
                    dangerouslySetInnerHTML={{ __html: link.label }}
                />
            ))}
        </div>
    );
}
