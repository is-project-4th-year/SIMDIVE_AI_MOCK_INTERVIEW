import React, { useState, useEffect } from 'react';
import { Head } from '@inertiajs/react';
import AdminLayout from '@/Layouts/AdminLayout';
import AnalyticsChart from '@/Components/Admin/AnalyticsChart';
import MetricsCard from '@/Components/Admin/MetricsCard';
import TopPerformersTable from '@/Components/Admin/TopPerformersTable';
import RealtimeActivityFeed from '@/Components/Admin/RealtimeActivityFeed';

export default function AdminAnalytics({ 
    userStats, 
    sessionStats, 
    performanceMetrics, 
    realtimeData 
}) {
    const [liveData, setLiveData] = useState(realtimeData);

    useEffect(() => {
        // Update real-time data every 30 seconds
        const fetchLiveData = async () => {
            try {
                const response = await fetch('/admin/api/realtime-data');
                const data = await response.json();
                setLiveData(data);
            } catch (error) {
                console.error('Error fetching live data:', error);
            }
        };

        const interval = setInterval(fetchLiveData, 30000);
        return () => clearInterval(interval);
    }, []);

    return (
        <AdminLayout>
            <Head title="Analytics Dashboard" />
            
            <div className="py-6">
                <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                    {/* Header */}
                    <div className="mb-8">
                        <h1 className="text-3xl font-bold text-gray-900">Analytics Dashboard</h1>
                        <p className="mt-2 text-gray-600">
                            Deep insights into user behavior and platform performance
                        </p>
                    </div>

                    {/* Real-time Metrics */}
                    <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
                        <MetricsCard
                            title="Active Users"
                            value={liveData?.activeUsers || 0}
                            subtitle="Currently online"
                            color="green"
                            realtime={true}
                        />
                        <MetricsCard
                            title="Active Sessions"
                            value={liveData?.activeSessions || 0}
                            subtitle="In progress"
                            color="blue"
                            realtime={true}
                        />
                        <MetricsCard
                            title="Today's Registrations"
                            value={liveData?.todayStats?.newUsers || 0}
                            subtitle="New users today"
                            color="purple"
                        />
                        <MetricsCard
                            title="Today's Sessions"
                            value={liveData?.todayStats?.newSessions || 0}
                            subtitle="Sessions started today"
                            color="orange"
                        />
                    </div>

                    {/* User Analytics */}
                    <div className="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
                        <div className="bg-white rounded-lg shadow p-6">
                            <h3 className="text-lg font-semibold text-gray-900 mb-4">
                                User Statistics
                            </h3>
                            <div className="space-y-4">
                                <div className="flex justify-between items-center">
                                    <span className="text-gray-600">Total Users</span>
                                    <span className="font-semibold">{userStats.totalUsers}</span>
                                </div>
                                <div className="flex justify-between items-center">
                                    <span className="text-gray-600">Active Users (30 days)</span>
                                    <span className="font-semibold">{userStats.activeUsers}</span>
                                </div>
                                <div className="flex justify-between items-center">
                                    <span className="text-gray-600">New This Month</span>
                                    <span className="font-semibold">{userStats.newUsersThisMonth}</span>
                                </div>
                                <div className="flex justify-between items-center">
                                    <span className="text-gray-600">Completed Onboarding</span>
                                    <span className="font-semibold">{userStats.completedOnboarding}</span>
                                </div>
                            </div>
                        </div>

                        <div className="bg-white rounded-lg shadow p-6">
                            <h3 className="text-lg font-semibold text-gray-900 mb-4">
                                Performance Metrics
                            </h3>
                            <div className="space-y-4">
                                <div className="flex justify-between items-center">
                                    <span className="text-gray-600">Average Score</span>
                                    <span className="font-semibold">{Math.round(performanceMetrics.averageScore)}%</span>
                                </div>
                                <div className="flex justify-between items-center">
                                    <span className="text-gray-600">Average Duration</span>
                                    <span className="font-semibold">{Math.round(performanceMetrics.averageDuration)} min</span>
                                </div>
                                <div className="flex justify-between items-center">
                                    <span className="text-gray-600">Completion Rate</span>
                                    <span className="font-semibold">{Math.round(performanceMetrics.completionRate)}%</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    {/* Charts */}
                    <div className="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
                        <div className="bg-white rounded-lg shadow p-6">
                            <h3 className="text-lg font-semibold text-gray-900 mb-4">
                                Sessions by Status
                            </h3>
                            <AnalyticsChart
                                type="doughnut"
                                data={sessionStats.byStatus}
                                colors={['#10B981', '#3B82F6', '#F59E0B', '#EF4444', '#6B7280']}
                            />
                        </div>

                        <div className="bg-white rounded-lg shadow p-6">
                            <h3 className="text-lg font-semibold text-gray-900 mb-4">
                                Sessions by Difficulty
                            </h3>
                            <AnalyticsChart
                                type="bar"
                                data={sessionStats.byDifficulty}
                                colors={['#10B981', '#F59E0B', '#EF4444']}
                            />
                        </div>
                    </div>

                    {/* Programming Languages */}
                    <div className="bg-white rounded-lg shadow p-6 mb-8">
                        <h3 className="text-lg font-semibold text-gray-900 mb-4">
                            Popular Programming Languages
                        </h3>
                        <AnalyticsChart
                            type="horizontalBar"
                            data={sessionStats.byLanguage}
                            colors={['#8B5CF6', '#06B6D4', '#84CC16', '#F97316', '#EC4899']}
                        />
                    </div>

                    {/* Top Performers and Activity Feed */}
                    <div className="grid grid-cols-1 lg:grid-cols-2 gap-6">
                        <div className="bg-white rounded-lg shadow">
                            <div className="px-6 py-4 border-b border-gray-200">
                                <h3 className="text-lg font-semibold text-gray-900">
                                    Top Performers
                                </h3>
                            </div>
                            <TopPerformersTable performers={performanceMetrics.topPerformers} />
                        </div>

                        <div className="bg-white rounded-lg shadow">
                            <div className="px-6 py-4 border-b border-gray-200">
                                <h3 className="text-lg font-semibold text-gray-900">
                                    Recent Activity
                                </h3>
                            </div>
                            <RealtimeActivityFeed activity={liveData?.recentActivity} />
                        </div>
                    </div>
                </div>
            </div>
        </AdminLayout>
    );
}