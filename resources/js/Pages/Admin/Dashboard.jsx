import React, { useState, useEffect } from 'react';
import { Head, router } from '@inertiajs/react';
import AdminLayout from '@/Layouts/AdminLayout';
import StatsCard from '@/Components/Admin/StatsCard';
import UserGrowthChart from '@/Components/Admin/UserGrowthChart';
import SessionAnalyticsChart from '@/Components/Admin/SessionAnalyticsChart';
import RecentSessionsTable from '@/Components/Admin/RecentSessionsTable';
import TopPerformersTable from '@/Components/Admin/TopPerformersTable';
import RealtimeActivityFeed from '@/Components/Admin/RealtimeActivityFeed';

export default function AdminDashboard({
    stats,
    recentSessions,
    userGrowthData,
    sessionAnalytics,
    topPerformers,
    recentActivity
}) {
    // Provide default values for props that might be undefined
    stats = stats || {};
    recentSessions = recentSessions || [];
    userGrowthData = userGrowthData || [];
    sessionAnalytics = sessionAnalytics || {};
    topPerformers = topPerformers || [];
    recentActivity = recentActivity || [];
    const [liveStats, setLiveStats] = useState(stats);
    const [liveActivity, setLiveActivity] = useState(recentActivity);

    // Real-time data polling
    useEffect(() => {
        const fetchRealtimeData = async () => {
            try {
                const response = await fetch('/admin/api/realtime-data', {
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });

                if (response.ok) {
                    const data = await response.json();
                    setLiveStats(prevStats => ({
                        ...prevStats,
                        activeUsers: data.activeUsers,
                        activeSessions: data.activeSessions,
                        todayRegistrations: data.todayRegistrations,
                        todaySessions: data.todaySessions
                    }));
                }
            } catch (error) {
                console.error('Failed to fetch real-time data:', error);
            }
        };

        // Initial fetch
        fetchRealtimeData();

        // Set up polling every 30 seconds
        const interval = setInterval(fetchRealtimeData, 30000);

        return () => clearInterval(interval);
    }, []);

    return (
        <AdminLayout>
            <Head title="Admin Dashboard" />

            <div className="admin-dashboard-container py-6">
                <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                    {/* Stats Cards */}
                    <div className="dashboard-stats-grid">
                        <StatsCard
                            title="Total Users"
                            value={liveStats.totalUsers.toLocaleString()}
                            change={`+${liveStats.userGrowth}%`}
                            changeType="increase"
                            icon="users"
                        />

                        <StatsCard
                            title="Total Sessions"
                            value={liveStats.totalSessions.toLocaleString()}
                            change={`+${liveStats.sessionGrowth}%`}
                            changeType="increase"
                            icon="sessions"
                        />

                        <StatsCard
                            title="Active Users"
                            value={liveStats.activeUsers.toLocaleString()}
                            change="Last 30 minutes"
                            changeType="neutral"
                            icon="active"
                        />

                        <StatsCard
                            title="Today Registrations"
                            value={liveStats.todayRegistrations.toLocaleString()}
                            change="Today"
                            changeType="neutral"
                            icon="today"
                        />
                    </div>

                    {/* Charts Row */}
                    <div className="dashboard-charts-grid">
                        <div className="dashboard-chart-card">
                            <div className="dashboard-chart-card-header">
                                <div>
                                    <h3 className="dashboard-chart-card-title">User Growth</h3>
                                    <p className="dashboard-chart-card-subtitle">Last 30 Days</p>
                                </div>
                            </div>
                            <UserGrowthChart data={userGrowthData} />
                        </div>

                        <div className="dashboard-chart-card">
                            <div className="dashboard-chart-card-header">
                                <div>
                                    <h3 className="dashboard-chart-card-title">Session Analytics</h3>
                                    <p className="dashboard-chart-card-subtitle">By Status & Type</p>
                                </div>
                            </div>
                            <SessionAnalyticsChart data={sessionAnalytics} />
                        </div>
                    </div>

                    {/* Recent Sessions */}
                    <div className="dashboard-table-card">
                        <div className="dashboard-table-card-header">
                            <h3 className="dashboard-chart-card-title">Recent Sessions</h3>
                        </div>
                        <RecentSessionsTable sessions={recentSessions} />
                    </div>

                    {/* Top Performers */}
                    <div className="dashboard-table-card">
                        <div className="dashboard-table-card-header">
                            <h3 className="dashboard-chart-card-title">Top Performers</h3>
                            <p className="dashboard-chart-card-subtitle">Users with highest average scores</p>
                        </div>
                        <TopPerformersTable performers={topPerformers} />
                    </div>

                    {/* Real-Time Activity Feed */}
                    <div className="dashboard-activity-feed-card">
                        <div className="dashboard-table-card-header">
                            <h3 className="dashboard-chart-card-title">Recent Activity</h3>
                            <p className="dashboard-chart-card-subtitle">Live updates on user and session activity</p>
                        </div>
                        <RealtimeActivityFeed activities={liveActivity} />
                    </div>
                </div>
            </div>
        </AdminLayout>
    );
}
