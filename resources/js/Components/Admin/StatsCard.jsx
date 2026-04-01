import React from 'react';
import {
    UsersIcon,
    DocumentTextIcon,
    PlayIcon,
    ChartBarIcon,
    ArrowUpIcon,
    ArrowDownIcon,
    MinusIcon
} from '@heroicons/react/24/outline';

const iconMap = {
    users: UsersIcon,
    sessions: DocumentTextIcon,
    active: PlayIcon,
    score: ChartBarIcon,
};

const changeIconMap = {
    increase: ArrowUpIcon,
    decrease: ArrowDownIcon,
    neutral: MinusIcon,
};

export default function StatsCard({ title, value, change, changeType = 'neutral', icon }) {
    const Icon = iconMap[icon] || ChartBarIcon;
    const ChangeIcon = changeIconMap[changeType] || MinusIcon;

    return (
        <div className="dashboard-stats-card">
            <div className="dashboard-stats-card-content">
                <div className={`dashboard-stats-card-icon ${icon}`}>
                    <Icon className="w-6 h-6" />
                </div>
                <div className="dashboard-stats-card-details">
                    <h3 className="dashboard-stats-card-title">
                        {title}
                    </h3>
                    <div className="dashboard-stats-card-value">
                        {value}
                    </div>
                    {change && (
                        <div className={`dashboard-stats-card-change ${changeType}`}>
                            <ChangeIcon className="w-3 h-3" />
                            <span>{change}</span>
                        </div>
                    )}
                </div>
            </div>
        </div>
    );
}
