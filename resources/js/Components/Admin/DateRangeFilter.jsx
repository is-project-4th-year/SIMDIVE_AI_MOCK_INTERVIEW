import React from 'react';

export default function DateRangeFilter({ dateFrom, dateTo, onChange }) {
    const handleFromChange = (e) => {
        onChange(e.target.value, dateTo);
    };

    const handleToChange = (e) => {
        onChange(dateFrom, e.target.value);
    };

    return (
        <div className="flex space-x-2">
            <input
                type="date"
                value={dateFrom}
                onChange={handleFromChange}
                className="block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm"
                placeholder="From"
            />
            <input
                type="date"
                value={dateTo}
                onChange={handleToChange}
                className="block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm"
                placeholder="To"
            />
        </div>
    );
}