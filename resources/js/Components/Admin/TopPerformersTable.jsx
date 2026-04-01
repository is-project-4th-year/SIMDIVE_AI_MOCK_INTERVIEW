import React from 'react';

export default function TopPerformersTable({ performers }) {
    return (
        <div className="overflow-hidden">
            <div className="px-6 py-4">
                {performers && performers.length > 0 ? (
                    <div className="space-y-4">
                        {performers.map((performer, index) => (
                            <div key={index} className="flex items-center justify-between">
                                <div className="flex items-center">
                                    <div className="flex-shrink-0 h-8 w-8">
                                        <div className="h-8 w-8 rounded-full bg-indigo-500 flex items-center justify-center">
                                            <span className="text-white text-xs font-medium">
                                                {performer.name.charAt(0).toUpperCase()}
                                            </span>
                                        </div>
                                    </div>
                                    <div className="ml-3">
                                        <p className="text-sm font-medium text-gray-900">
                                            {performer.name}
                                        </p>
                                        <p className="text-sm text-gray-500">
                                            {performer.email}
                                        </p>
                                    </div>
                                </div>
                                <div className="flex items-center">
                                    <span className="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                                        {performer.avgScore}% avg
                                    </span>
                                </div>
                            </div>
                        ))}
                    </div>
                ) : (
                    <div className="text-center py-8">
                        <p className="text-gray-500">No performance data available</p>
                    </div>
                )}
            </div>
        </div>
    );
}