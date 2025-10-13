import React from 'react';
import {
    BarChart,
    Bar,
    XAxis,
    YAxis,
    CartesianGrid,
    Tooltip,
    ResponsiveContainer,
    PieChart,
    Pie,
    Cell,
    Legend
} from 'recharts';

export default function AnalyticsChart({ type, data, colors = ['#3B82F6'] }) {
    // Convert object data to array format
    const chartData = Object.entries(data || {}).map(([key, value], index) => ({
        name: key.charAt(0).toUpperCase() + key.slice(1),
        value: value,
        color: colors[index % colors.length]
    }));

    if (type === 'doughnut' || type === 'pie') {
        return (
            <div className="h-64">
                <ResponsiveContainer width="100%" height="100%">
                    <PieChart>
                        <Pie
                            data={chartData}
                            cx="50%"
                            cy="50%"
                            innerRadius={type === 'doughnut' ? 40 : 0}
                            outerRadius={80}
                            paddingAngle={2}
                            dataKey="value"
                        >
                            {chartData.map((entry, index) => (
                                <Cell key={`cell-${index}`} fill={entry.color} />
                            ))}
                        </Pie>
                        <Tooltip />
                        <Legend />
                    </PieChart>
                </ResponsiveContainer>
            </div>
        );
    }

    if (type === 'bar' || type === 'horizontalBar') {
        return (
            <div className="h-64">
                <ResponsiveContainer width="100%" height="100%">
                    <BarChart 
                        data={chartData}
                        layout={type === 'horizontalBar' ? 'horizontal' : 'vertical'}
                        margin={{ top: 20, right: 30, left: 20, bottom: 5 }}
                    >
                        <CartesianGrid strokeDasharray="3 3" />
                        <XAxis 
                            type={type === 'horizontalBar' ? 'number' : 'category'}
                            dataKey={type === 'horizontalBar' ? 'value' : 'name'}
                            tick={{ fontSize: 12 }}
                        />
                        <YAxis 
                            type={type === 'horizontalBar' ? 'category' : 'number'}
                            dataKey={type === 'horizontalBar' ? 'name' : 'value'}
                            tick={{ fontSize: 12 }}
                        />
                        <Tooltip />
                        <Bar 
                            dataKey="value" 
                            fill={colors[0]}
                            radius={[4, 4, 0, 0]}
                        />
                    </BarChart>
                </ResponsiveContainer>
            </div>
        );
    }

    return null;
}