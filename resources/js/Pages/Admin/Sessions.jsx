import React, { useState } from 'react';
import { Head, router } from '@inertiajs/react';
import AdminLayout from '@/Layouts/AdminLayout';
import SearchInput from '@/Components/Admin/SearchInput';
import FilterDropdown from '@/Components/Admin/FilterDropdown';
import DateRangeFilter from '@/Components/Admin/DateRangeFilter';
import Pagination from '@/Components/Admin/Pagination';

export default function AdminSessions({ sessions, filters, statusOptions }) {
    const [search, setSearch] = useState(filters.search || '');
    const [status, setStatus] = useState(filters.status || 'all');
    const [dateFrom, setDateFrom] = useState(filters.date_from || '');
    const [dateTo, setDateTo] = useState(filters.date_to || '');

    const handleSearch = (value) => {
        setSearch(value);
        applyFilters({ search: value });
    };

    const handleStatusFilter = (value) => {
        setStatus(value);
        applyFilters({ status: value });
    };

    const handleDateFilter = (from, to) => {
        setDateFrom(from);
        setDateTo(to);
        applyFilters({ date_from: from, date_to: to });
    };

    const applyFilters = (newFilters) => {
        router.get('/admin/sessions', {
            search,
            status,
            date_from: dateFrom,
            date_to: dateTo,
            ...newFilters,
            preserveState: true,
            preserveScroll: true
        });
    };

    const getStatusColor = (sessionStatus) => {
        const colors = {
            draft: 'bg-gray-100 text-gray-800',
            active: 'bg-blue-100 text-blue-800',
            paused: 'bg-yellow-100 text-yellow-800',
            completed: 'bg-green-100 text-green-800',
            abandoned: 'bg-red-100 text-red-800'
        };
        return colors[sessionStatus] || 'bg-gray-100 text-gray-800';
    };

    const getDifficultyColor = (difficulty) => {
        const colors = {
            easy: 'bg-green-100 text-green-800',
            medium: 'bg-yellow-100 text-yellow-800',
            hard: 'bg-red-100 text-red-800'
        };
        return colors[difficulty] || 'bg-gray-100 text-gray-800';
    };

    const formatDate = (dateString) => {
        return new Date(dateString).toLocaleDateString('en-US', {
            year: 'numeric',
            month: 'short',
            day: 'numeric',
            hour: '2-digit',
            minute: '2-digit'
        });
    };

    return (
        <AdminLayout>
            <Head title="Session Management" />
            
            <div className="py-6">
                <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                    {/* Header */}
                    <div className="mb-8">
                        <h1 className="text-3xl font-bold text-gray-900">Session Management</h1>
                        <p className="mt-2 text-gray-600">
                            Monitor and analyze interview sessions
                        </p>
                    </div>

                    {/* Filters */}
                    <div className="bg-white rounded-lg shadow mb-6">
                        <div className="p-6">
                            <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                                <div className="lg:col-span-2">
                                    <SearchInput
                                        value={search}
                                        onChange={handleSearch}
                                        placeholder="Search by session title or user..."
                                    />
                                </div>
                                <div>
                                    <FilterDropdown
                                        value={status}
                                        onChange={handleStatusFilter}
                                        options={statusOptions.map(option => ({
                                            value: option,
                                            label: option.charAt(0).toUpperCase() + option.slice(1)
                                        }))}
                                    />
                                </div>
                                <div>
                                    <DateRangeFilter
                                        dateFrom={dateFrom}
                                        dateTo={dateTo}
                                        onChange={handleDateFilter}
                                    />
                                </div>
                            </div>
                        </div>
                    </div>

                    {/* Sessions Table */}
                    <div className="bg-white rounded-lg shadow overflow-hidden">
                        <div className="overflow-x-auto">
                            <table className="min-w-full divide-y divide-gray-200">
                                <thead className="bg-gray-50">
                                    <tr>
                                        <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                            Session
                                        </th>
                                        <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                            User
                                        </th>
                                        <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                            Status
                                        </th>
                                        <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                            Difficulty
                                        </th>
                                        <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                            Language
                                        </th>
                                        <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                            Duration
                                        </th>
                                        <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                            Score
                                        </th>
                                        <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                            Created
                                        </th>
                                    </tr>
                                </thead>
                                <tbody className="bg-white divide-y divide-gray-200">
                                    {sessions.data.map((session) => (
                                        <tr key={session.id} className="hover:bg-gray-50">
                                            <td className="px-6 py-4 whitespace-nowrap">
                                                <div>
                                                    <div className="text-sm font-medium text-gray-900">
                                                        {session.title || 'Untitled Session'}
                                                    </div>
                                                    <div className="text-sm text-gray-500">
                                                        ID: {session.id}
                                                    </div>
                                                </div>
                                            </td>
                                            <td className="px-6 py-4 whitespace-nowrap">
                                                <div className="flex items-center">
                                                    <div className="flex-shrink-0 h-8 w-8">
                                                        <div className="h-8 w-8 rounded-full bg-indigo-500 flex items-center justify-center">
                                                            <span className="text-white text-xs font-medium">
                                                                {session.user.name.charAt(0).toUpperCase()}
                                                            </span>
                                                        </div>
                                                    </div>
                                                    <div className="ml-3">
                                                        <div className="text-sm font-medium text-gray-900">
                                                            {session.user.name}
                                                        </div>
                                                        <div className="text-sm text-gray-500">
                                                            {session.user.email}
                                                        </div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td className="px-6 py-4 whitespace-nowrap">
                                                <span className={`inline-flex px-2 py-1 text-xs font-semibold rounded-full ${getStatusColor(session.status)}`}>
                                                    {session.status.charAt(0).toUpperCase() + session.status.slice(1)}
                                                </span>
                                            </td>
                                            <td className="px-6 py-4 whitespace-nowrap">
                                                {session.difficulty && (
                                                    <span className={`inline-flex px-2 py-1 text-xs font-semibold rounded-full ${getDifficultyColor(session.difficulty)}`}>
                                                        {session.difficulty.charAt(0).toUpperCase() + session.difficulty.slice(1)}
                                                    </span>
                                                )}
                                            </td>
                                            <td className="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                                {session.programming_language || '-'}
                                            </td>
                                            <td className="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                                {session.duration_minutes ? `${session.duration_minutes}m` : '-'}
                                            </td>
                                            <td className="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                                {session.score ? `${session.score}%` : '-'}
                                            </td>
                                            <td className="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                                {formatDate(session.created_at)}
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                        
                        {/* Pagination */}
                        <div className="px-6 py-4 border-t border-gray-200">
                            <Pagination links={sessions.links} />
                        </div>
                    </div>
                </div>
            </div>
        </AdminLayout>
    );
}