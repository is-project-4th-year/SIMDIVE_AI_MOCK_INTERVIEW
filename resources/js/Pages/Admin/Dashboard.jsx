import React, { useState, useEffect } from 'react';
import { Head } from '@inertiajs/react';
import AdminLayout from '@/Layouts/AdminLayout';
import StatsCard from '@/Components/Admin/StatsCard';
import UserGrowthChart from '@/Components/Admin/UserGrowthChart';
import SessionAnalyticsChart from '@/Components/Admin/SessionAnalyticsChart';
import RecentSessionsTable from '@/Components/Admin/RecentSessionsTable';
import RealtimeStats from '@/Components/Admin/RealtimeStats';

export default function AdminDashboard({ 
    stats, 
    recentSessions, 
    userGrowthData, 
    sessionAnalytics 
}) {
    const [realtimeData, setRealtimeData] = useState(null);

    useEffect(() => {
        // Fetch real-time data every 30 seconds
        const fetchRealtimeData = async () => {
            try {
                const response = await fetch('/admin/api/realtime-data');
                const data = await response.json();
                setRealtimeData(data);
            } catch (error) {
                console.error('Error fetching realtime data:', error);
            }
        };

        fetchRealtimeData();
        const interval = setInterval(fetchRealtimeData, 30000);

        return () => clearInterval(interval);
    }, []);

    return (
        <AdminLayout>
            <Head title="Admin Dashboard" />
            
            <div className="py-6">
                <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                    {/* Header */}
                    <div className="mb-8">
                        <h1 className="text-3xl font-bold text-gray-900">Admin Dashboard</h1>
                        <p className="mt-2 text-gray-600">
                            Monitor your platform's performance and user activity
                        </p>
                    </div>

                    {/* Real-time Stats */}
                    {realtimeData && (
                        <div className="mb-8">
                            <RealtimeStats data={realtimeData} />
                        </div>
                    )}

                    {/* Stats Cards */}
                    <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
                        <StatsCard
                            title="Total Users"
                            value={stats.totalUsers}
                            change={`+${stats.userGrowth}%`}
                            changeType="increase"
                            icon="users"
                        />
                        <StatsCard
                            title="Total Sessions"
                            value={stats.totalSessions}
                            change={`+${stats.sessionGrowth}%`}
                            changeType="increase"
                            icon="sessions"
                        />
                        <StatsCard
                            title="Active Sessions"
                            value={stats.activeSessions}
                            icon="active"
                        />
                        <StatsCard
                            title="Average Score"
                            value={`${Math.round(stats.averageScore)}%`}
                            icon="score"
                        />
                    </div>

                    {/* Charts Row */}
                    <div className="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
                        <div className="bg-white rounded-lg shadow p-6">
                            <h3 className="text-lg font-semibold text-gray-900 mb-4">
                                User Growth (Last 30 Days)
                            </h3>
                            <UserGrowthChart data={userGrowthData} />
                        </div>
                        
                        <div className="bg-white rounded-lg shadow p-6">
                            <h3 className="text-lg font-semibold text-gray-900 mb-4">
                                Session Analytics
                            </h3>
                            <SessionAnalyticsChart data={sessionAnalytics} />
                        </div>
                    </div>

                    {/* Recent Sessions */}
                    <div className="bg-white rounded-lg shadow">
                        <div className="px-6 py-4 border-b border-gray-200">
                            <h3 className="text-lg font-semibold text-gray-900">
                                Recent Sessions
                            </h3>
                        </div>
                        <RecentSessionsTable sessions={recentSessions} />
                    </div>
                </div>
            </div>
        </AdminLayout>
    );
}