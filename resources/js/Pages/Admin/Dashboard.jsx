import React from 'react';
import { Head } from '@inertiajs/react';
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
    return (
        <AdminLayout>
            <Head title="Admin Dashboard" />
            
            <div className="admin-dashboard-container py-6">
                <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                    {/* Stats Cards */}
                    <div className="dashboard-stats-grid">
                        <StatsCard
                            title="Total Users"
                            value={stats.totalUsers.toLocaleString()}
                            change={`+${stats.userGrowth}%`}
                            changeType="increase"
                            icon="users"
                        />

                        <StatsCard
                            title="Total Sessions"
                            value={stats.totalSessions.toLocaleString()}
                            change={`+${stats.sessionGrowth}%`}
                            changeType="increase"
                            icon="sessions"
                        />

                        <StatsCard
                            title="Active Sessions"
                            value={stats.activeSessions.toLocaleString()}
                            change="Currently Running"
                            changeType="neutral"
                            icon="active"
                        />

                        <StatsCard
                            title="Average Score"
                            value={`${Math.round(stats.averageScore)}%`}
                            change="Completion Rate"
                            changeType="neutral"
                            icon="score"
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
                        <RealtimeActivityFeed activities={recentActivity} />
                    </div>
                </div>
            </div>
        </AdminLayout>
    );
}
