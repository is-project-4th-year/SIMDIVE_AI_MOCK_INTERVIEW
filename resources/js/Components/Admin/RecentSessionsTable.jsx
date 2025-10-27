import React from 'react';

export default function RecentSessionsTable({ sessions }) {
    return (
        <div className="table-responsive">
            <table className="modern-table">
                <thead>
                    <tr>
                        <th>Session</th>
                        <th>User</th>
                        <th>Status</th>
                        <th>Duration</th>
                        <th>Score</th>
                        <th>Created</th>
                    </tr>
                </thead>
                <tbody>
                    {sessions.map((session) => (
                        <tr key={session.id}>
                            <td>
                                <div style={{ fontWeight: 600 }}>
                                    {session.title || 'Untitled Session'}
                                </div>
                                <div style={{ fontSize: '0.875rem', color: '#718096' }}>
                                    ID: {session.id}
                                </div>
                            </td>
                            <td>{session.user}</td>
                            <td>
                                <span className={`status-badge ${session.status}`}>
                                    {session.status.charAt(0).toUpperCase() + session.status.slice(1)}
                                </span>
                            </td>
                            <td>{session.duration || '-'}</td>
                            <td>{session.score ? `${session.score}%` : '-'}</td>
                            <td>{session.created_at}</td>
                        </tr>
                    ))}
                </tbody>
            </table>
        </div>
    );
}