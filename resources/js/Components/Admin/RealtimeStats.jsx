import React from 'react';
import {
    UsersIcon,
    PlayIcon,
    UserPlusIcon,
    DocumentPlusIcon
} from '@heroicons/react/24/outline';

export default function RealtimeStats({ data }) {
    const stats = [
        {
            name: 'Active Users',
            value: data.activeUsers,
            icon: UsersIcon,
            color: 'text-green-600',
            bgColor: 'bg-green-100',
        },
        {
            name: 'Active Sessions',
            value: data.activeSessions,
            icon: PlayIcon,
            color: 'text-blue-600',
            bgColor: 'bg-blue-100',
        },
        {
            name: 'Today\'s Users',
            value: data.todayStats.newUsers,
            icon: UserPlusIcon,
            color: 'text-purple-600',
            bgColor: 'bg-purple-100',
        },
        {
            name: 'Today\'s Sessions',
            value: data.todayStats.newSessions,
            icon: DocumentPlusIcon,
            color: 'text-orange-600',
            bgColor: 'bg-orange-100',
        },
    ];

    return (
        <div className="bg-white rounded-lg shadow p-6">
            <div className="flex items-center justify-between mb-4">
                <h3 className="text-lg font-semibold text-gray-900">Real-time Activity</h3>
                <div className="flex items-center">
                    <div className="w-2 h-2 bg-green-400 rounded-full animate-pulse mr-2"></div>
                    <span className="text-sm text-gray-500">Live</span>
                </div>
            </div>
            
            <div className="grid grid-cols-2 lg:grid-cols-4 gap-4">
                {stats.map((stat) => {
                    const Icon = stat.icon;
                    return (
                        <div key={stat.name} className="flex items-center p-3 rounded-lg border border-gray-200">
                            <div className={`flex-shrink-0 p-2 rounded-md ${stat.bgColor}`}>
                                <Icon className={`h-5 w-5 ${stat.color}`} />
                            </div>
                            <div className="ml-3">
                                <p className="text-sm font-medium text-gray-500">{stat.name}</p>
                                <p className="text-lg font-semibold text-gray-900">{stat.value}</p>
                            </div>
                        </div>
                    );
                })}
            </div>
        </div>
    );
}