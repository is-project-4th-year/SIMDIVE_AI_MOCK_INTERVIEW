import React from 'react';
import { UserAddIcon, DocumentAddIcon } from '@heroicons/react/outline';

export default function RealtimeActivityFeed({ activity }) {
    const getIcon = (type) => {
        switch (type) {
            case 'user_registered':
                return UserAddIcon;
            case 'session_created':
                return DocumentAddIcon;
            default:
                return DocumentAddIcon;
        }
    };

    const getIconColor = (type) => {
        switch (type) {
            case 'user_registered':
                return 'text-green-600 bg-green-100';
            case 'session_created':
                return 'text-blue-600 bg-blue-100';
            default:
                return 'text-gray-600 bg-gray-100';
        }
    };

    const allActivity = [];
    
    if (activity?.recentUsers) {
        allActivity.push(...activity.recentUsers);
    }
    
    if (activity?.recentSessions) {
        allActivity.push(...activity.recentSessions);
    }

    // Sort by time (most recent first)
    allActivity.sort((a, b) => new Date(b.time) - new Date(a.time));

    return (
        <div className="overflow-hidden">
            <div className="px-6 py-4">
                {allActivity.length > 0 ? (
                    <div className="flow-root">
                        <ul className="-mb-8">
                            {allActivity.slice(0, 10).map((item, index) => {
                                const Icon = getIcon(item.type);
                                const iconColor = getIconColor(item.type);
                                
                                return (
                                    <li key={index}>
                                        <div className="relative pb-8">
                                            {index !== allActivity.slice(0, 10).length - 1 && (
                                                <span
                                                    className="absolute top-4 left-4 -ml-px h-full w-0.5 bg-gray-200"
                                                    aria-hidden="true"
                                                />
                                            )}
                                            <div className="relative flex space-x-3">
                                                <div>
                                                    <span className={`h-8 w-8 rounded-full flex items-center justify-center ring-8 ring-white ${iconColor}`}>
                                                        <Icon className="h-4 w-4" />
                                                    </span>
                                                </div>
                                                <div className="min-w-0 flex-1 pt-1.5 flex justify-between space-x-4">
                                                    <div>
                                                        <p className="text-sm text-gray-900">
                                                            {item.message}
                                                        </p>
                                                    </div>
                                                    <div className="text-right text-sm whitespace-nowrap text-gray-500">
                                                        {item.time}
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </li>
                                );
                            })}
                        </ul>
                    </div>
                ) : (
                    <div className="text-center py-8">
                        <p className="text-gray-500">No recent activity</p>
                    </div>
                )}
            </div>
        </div>
    );
}