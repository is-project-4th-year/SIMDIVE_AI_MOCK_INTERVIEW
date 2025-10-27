import React from 'react';
import { UserPlusIcon, DocumentPlusIcon } from '@heroicons/react/24/outline';

export default function RealtimeActivityFeed({ activity }) {
    const getIcon = (type) => {
        switch (type) {
            case 'user_registered':
                return UserPlusIcon;
            case 'session_created':
                return DocumentPlusIcon;
            default:
                return DocumentPlusIcon;
        }
    };

    const getIconClass = (type) => {
        switch (type) {
            case 'user_registered':
                return 'activity-feed-icon user-registered';
            case 'session_created':
                return 'activity-feed-icon session-created';
            default:
                return 'activity-feed-icon session-created';
        }
    };

    const allActivity = [];

    if (activity?.recentUsers) {
        allActivity.push(...activity.recentUsers);
    }

    if (activity?.recentSessions) {
        allActivity.push(...activity.recentSessions);
    }

    // Sort by time (most recent first) - assuming time is a string like "2 hours ago"
    // For better sorting, we might need to convert to timestamps, but for now we'll sort by index
    // allActivity.sort((a, b) => new Date(b.time) - new Date(a.time));

    return (
        <div className="activity-feed-container">
            {allActivity.length > 0 ? (
                <div className="space-y-0">
                    {allActivity.slice(0, 10).map((item, index) => {
                        const Icon = getIcon(item.type);
                        const iconClass = getIconClass(item.type);

                        return (
                            <div key={index} className="activity-feed-item">
                                <div className={iconClass}>
                                    <Icon className="w-4 h-4" />
                                </div>
                                <div className="activity-feed-content">
                                    <p className="activity-feed-message">
                                        {item.message}
                                    </p>
                                    <time className="activity-feed-time">
                                        {item.time}
                                    </time>
                                </div>
                            </div>
                        );
                    })}
                </div>
            ) : (
                <div className="text-center py-12">
                    <div className="activity-feed-icon session-created mx-auto mb-4 opacity-50">
                        <DocumentPlusIcon className="w-6 h-6" />
                    </div>
                    <p className="text-gray-500 font-medium">No recent activity</p>
                    <p className="text-gray-400 text-sm mt-1">Activity will appear here as users interact with the system</p>
                </div>
            )}
        </div>
    );
}
