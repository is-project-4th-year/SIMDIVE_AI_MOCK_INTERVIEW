import React from 'react';

export default function MetricsCard({ title, value, subtitle, color = 'blue', realtime = false }) {
    const colorClasses = {
        green: 'bg-green-100 text-green-800 border-green-200',
        blue: 'bg-blue-100 text-blue-800 border-blue-200',
        purple: 'bg-purple-100 text-purple-800 border-purple-200',
        orange: 'bg-orange-100 text-orange-800 border-orange-200',
        red: 'bg-red-100 text-red-800 border-red-200',
    };

    return (
        <div className={`relative overflow-hidden rounded-lg border-2 p-6 ${colorClasses[color]}`}>
            {realtime && (
                <div className="absolute top-2 right-2">
                    <div className="flex items-center">
                        <div className="w-2 h-2 bg-green-400 rounded-full animate-pulse mr-1"></div>
                        <span className="text-xs font-medium">LIVE</span>
                    </div>
                </div>
            )}
            
            <div className="flex items-center">
                <div className="flex-1">
                    <h3 className="text-sm font-medium opacity-75">{title}</h3>
                    <div className="mt-2 flex items-baseline">
                        <p className="text-2xl font-semibold">{value}</p>
                    </div>
                    {subtitle && (
                        <p className="mt-1 text-sm opacity-75">{subtitle}</p>
                    )}
                </div>
            </div>
        </div>
    );
}