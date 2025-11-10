import React from 'react';
import { Link } from '@inertiajs/react';
import { ChevronLeftIcon, ChevronRightIcon } from '@heroicons/react/24/outline';

export default function Pagination({ links }) {
    if (!links) {
        return null;
    }

    return (
        <nav className="admin-pagination">
            <div className="admin-pagination-info">
                Showing <span className="font-medium">{links.from}</span> to{' '}
                <span className="font-medium">{links.to}</span> of{' '}
                <span className="font-medium">{links.total}</span> results
            </div>
            <div className="admin-pagination-links">
                {links.prev && (
                    <Link
                        href={links.prev}
                        className="admin-pagination-link"
                    >
                        <ChevronLeftIcon className="admin-pagination-arrow" />
                    </Link>
                )}

                {links.links && links.links.map((link, index) => (
                    <Link
                        key={index}
                        href={link.url}
                        className={`admin-pagination-link ${link.active ? 'active' : ''}`}
                        dangerouslySetInnerHTML={{ __html: link.label }}
                    />
                ))}

                {links.next && (
                    <Link
                        href={links.next}
                        className="admin-pagination-link"
                    >
                        <ChevronRightIcon className="admin-pagination-arrow" />
                    </Link>
                )}
            </div>
        </nav>
    );
}
