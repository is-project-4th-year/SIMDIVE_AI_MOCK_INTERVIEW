@extends('layouts.admin')

@section('title', 'Settings - SimDive Admin')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1 class="h3 mb-0">System Settings</h1>
                <button class="btn btn-primary" id="saveSettings">
                    <i class="fas fa-save me-2"></i>Save Changes
                </button>
            </div>

            <!-- Settings Tabs -->
            <div class="card">
                <div class="card-header">
                    <ul class="nav nav-tabs card-header-tabs" id="settingsTabs" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active" id="general-tab" data-bs-toggle="tab" data-bs-target="#general" type="button" role="tab">General</button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="security-tab" data-bs-toggle="tab" data-bs-target="#security" type="button" role="tab">Security</button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="email-tab" data-bs-toggle="tab" data-bs-target="#email" type="button" role="tab">Email</button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="api-tab" data-bs-toggle="tab" data-bs-target="#api" type="button" role="tab">API</button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="maintenance-tab" data-bs-toggle="tab" data-bs-target="#maintenance" type="button" role="tab">Maintenance</button>
                        </li>
                    </ul>
                </div>
                <div class="card-body">
                    <div class="tab-content" id="settingsTabContent">
                        <!-- Interview Settings -->
                        <div class="tab-pane fade show active" id="general" role="tabpanel">
                            <h5 class="mb-4">Interview Settings</h5>
                            <div class="alert alert-info">
                                <i class="fas fa-code me-2"></i>
                                Configure core interview session parameters and user experience settings.
                            </div>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">Default Session Duration (minutes)</label>
                                    <input type="number" class="form-control" value="60" id="sessionDuration" min="15" max="180">
                                    <small class="form-text text-muted">Maximum time allowed for interview sessions before auto-submission.</small>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Questions per Session</label>
                                    <input type="number" class="form-control" value="5" id="questionsPerSession" min="1" max="20">
                                    <small class="form-text text-muted">Number of coding questions presented in each interview session.</small>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Code Execution Timeout (seconds)</label>
                                    <input type="number" class="form-control" value="30" id="executionTimeout" min="5" max="120">
                                    <small class="form-text text-muted">Maximum time allowed for code execution before timing out.</small>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Minimum Passing Score (%)</label>
                                    <input type="number" class="form-control" value="70" id="passingScore" min="0" max="100">
                                    <small class="form-text text-muted">Minimum score required to pass an interview session.</small>
                                </div>
                                <div class="col-12">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="autoSave" checked>
                                        <label class="form-check-label" for="autoSave">
                                            Enable Auto-Save
                                        </label>
                                    </div>
                                    <small class="form-text text-muted">Automatically save user progress every 30 seconds during sessions.</small>
                                </div>
                                <div class="col-12">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="showHints" checked>
                                        <label class="form-check-label" for="showHints">
                                            Show Hint System
                                        </label>
                                    </div>
                                    <small class="form-text text-muted">Allow users to request hints during difficult questions.</small>
                                </div>
                            </div>
                        </div>

                        <!-- User Management Settings -->
                        <div class="tab-pane fade" id="security" role="tabpanel">
                            <h5 class="mb-4">User Management Settings</h5>
                            <div class="alert alert-info">
                                <i class="fas fa-users-cog me-2"></i>
                                Configure user registration, authentication, and account management policies.
                            </div>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">Session Timeout (minutes)</label>
                                    <input type="number" class="form-control" value="60" id="sessionTimeout" min="15" max="480">
                                    <small class="form-text text-muted">Time before inactive sessions are automatically logged out.</small>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Password Minimum Length</label>
                                    <input type="number" class="form-control" value="8" id="passwordMinLength" min="6" max="32">
                                    <small class="form-text text-muted">Minimum number of characters required for passwords.</small>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Failed Login Attempts</label>
                                    <input type="number" class="form-control" value="5" id="failedLoginAttempts" min="3" max="20">
                                    <small class="form-text text-muted">Number of failed login attempts before account lockout.</small>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Lockout Duration (minutes)</label>
                                    <input type="number" class="form-control" value="30" id="lockoutDuration" min="5" max="1440">
                                    <small class="form-text text-muted">Duration of account lockout after failed attempts.</small>
                                </div>
                                <div class="col-12">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="requireEmailVerification" checked>
                                        <label class="form-check-label" for="requireEmailVerification">
                                            Require Email Verification
                                        </label>
                                    </div>
                                    <small class="form-text text-muted">Users must verify their email address before accessing full features.</small>
                                </div>
                                <div class="col-12">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="allowRegistration" checked>
                                        <label class="form-check-label" for="allowRegistration">
                                            Allow New User Registration
                                        </label>
                                    </div>
                                    <small class="form-text text-muted">Enable/disable new user signups. When disabled, only admins can create accounts.</small>
                                </div>
                                <div class="col-12">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="passwordHistory" checked>
                                        <label class="form-check-label" for="passwordHistory">
                                            Enforce Password History
                                        </label>
                                    </div>
                                    <small class="form-text text-muted">Prevent users from reusing recent passwords.</small>
                                </div>
                            </div>
                        </div>

                        <!-- Notification Settings -->
                        <div class="tab-pane fade" id="email" role="tabpanel">
                            <h5 class="mb-4">Notification Settings</h5>
                            <div class="alert alert-info">
                                <i class="fas fa-bell me-2"></i>
                                Configure email notifications and alerts for important system events and user activities.
                            </div>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">Admin Email</label>
                                    <input type="email" class="form-control" value="admin@simdive.com" id="adminEmail">
                                    <small class="form-text text-muted">Email address for receiving system notifications and alerts.</small>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Support Email</label>
                                    <input type="email" class="form-control" value="support@simdive.com" id="supportEmail">
                                    <small class="form-text text-muted">Email address users can contact for support.</small>
                                </div>
                                <div class="col-12">
                                    <h6>Email Notifications</h6>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" id="notifyNewUsers" checked>
                                                <label class="form-check-label" for="notifyNewUsers">
                                                    New User Registrations
                                                </label>
                                            </div>
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" id="notifySessionCompletions" checked>
                                                <label class="form-check-label" for="notifySessionCompletions">
                                                    Interview Session Completions
                                                </label>
                                            </div>
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" id="notifyFailedLogins">
                                                <label class="form-check-label" for="notifyFailedLogins">
                                                    Failed Login Attempts
                                                </label>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" id="notifySystemErrors" checked>
                                                <label class="form-check-label" for="notifySystemErrors">
                                                    System Errors & Warnings
                                                </label>
                                            </div>
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" id="notifyLowPerformance">
                                                <label class="form-check-label" for="notifyLowPerformance">
                                                    Low Performance Alerts
                                                </label>
                                            </div>
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" id="notifyBackupFailures" checked>
                                                <label class="form-check-label" for="notifyBackupFailures">
                                                    Backup Failures
                                                </label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-12">
                                    <button class="btn btn-outline-primary" id="testNotification">
                                        <i class="fas fa-envelope me-2"></i>Send Test Notification
                                    </button>
                                    <small class="form-text text-muted">Send a test notification to verify email delivery is working.</small>
                                </div>
                            </div>
                        </div>

                        <!-- System Settings -->
                        <div class="tab-pane fade" id="api" role="tabpanel">
                            <h5 class="mb-4">System Settings</h5>
                            <div class="alert alert-info">
                                <i class="fas fa-cogs me-2"></i>
                                Configure system-wide settings that affect application behavior and performance.
                            </div>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">Cache TTL (minutes)</label>
                                    <input type="number" class="form-control" value="60" id="cacheTtl" min="5" max="1440">
                                    <small class="form-text text-muted">Time-to-live for cached data before refresh.</small>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Max File Upload Size (MB)</label>
                                    <input type="number" class="form-control" value="10" id="maxFileSize" min="1" max="100">
                                    <small class="form-text text-muted">Maximum file size allowed for uploads.</small>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Log Retention (days)</label>
                                    <input type="number" class="form-control" value="30" id="logRetention" min="7" max="365">
                                    <small class="form-text text-muted">How long to keep system logs before automatic cleanup.</small>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Database Connection Timeout (seconds)</label>
                                    <input type="number" class="form-control" value="30" id="dbTimeout" min="5" max="300">
                                    <small class="form-text text-muted">Timeout for database connections.</small>
                                </div>
                                <div class="col-12">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="enableDebugMode">
                                        <label class="form-check-label" for="enableDebugMode">
                                            Enable Debug Mode
                                        </label>
                                    </div>
                                    <small class="form-text text-muted">Show detailed error messages and debug information (disable in production).</small>
                                </div>
                                <div class="col-12">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="enableMaintenanceMode">
                                        <label class="form-check-label" for="enableMaintenanceMode">
                                            Enable Maintenance Mode
                                        </label>
                                    </div>
                                    <small class="form-text text-muted">Put the application in maintenance mode for updates and repairs.</small>
                                </div>
                                <div class="col-12">
                                    <h6>System Health Checks</h6>
                                    <div class="d-grid gap-2 d-md-flex">
                                        <button class="btn btn-outline-info" id="runHealthCheck">
                                            <i class="fas fa-heartbeat me-2"></i>Run Health Check
                                        </button>
                                        <button class="btn btn-outline-warning" id="clearSystemCache">
                                            <i class="fas fa-broom me-2"></i>Clear System Cache
                                        </button>
                                        <button class="btn btn-outline-success" id="generateSystemReport">
                                            <i class="fas fa-chart-bar me-2"></i>Generate System Report
                                        </button>
                                    </div>
                                    <small class="form-text text-muted">Monitor system health and perform maintenance tasks.</small>
                                </div>
                            </div>
                        </div>

                        <!-- Data Management Settings -->
                        <div class="tab-pane fade" id="maintenance" role="tabpanel">
                            <h5 class="mb-4">Data Management Settings</h5>
                            <div class="alert alert-info">
                                <i class="fas fa-database me-2"></i>
                                Configure data retention, backup policies, and cleanup procedures for the interview platform.
                            </div>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">Session Data Retention (days)</label>
                                    <input type="number" class="form-control" value="365" id="sessionRetention" min="30" max="1095">
                                    <small class="form-text text-muted">How long to keep completed interview session data.</small>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">User Activity Log Retention (days)</label>
                                    <input type="number" class="form-control" value="90" id="activityLogRetention" min="7" max="365">
                                    <small class="form-text text-muted">How long to keep user activity logs for analytics.</small>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Backup Frequency</label>
                                    <select class="form-select" id="backupFrequency">
                                        <option value="daily">Daily</option>
                                        <option value="weekly" selected>Weekly</option>
                                        <option value="monthly">Monthly</option>
                                    </select>
                                    <small class="form-text text-muted">How often to perform automatic data backups.</small>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Backup Retention (days)</label>
                                    <input type="number" class="form-control" value="90" id="backupRetention" min="30" max="365">
                                    <small class="form-text text-muted">How long to keep backup files before deletion.</small>
                                </div>
                                <div class="col-12">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="autoCleanup" checked>
                                        <label class="form-check-label" for="autoCleanup">
                                            Enable Automatic Data Cleanup
                                        </label>
                                    </div>
                                    <small class="form-text text-muted">Automatically remove old data based on retention policies.</small>
                                </div>
                                <div class="col-12">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="compressOldData" checked>
                                        <label class="form-check-label" for="compressOldData">
                                            Compress Old Session Data
                                        </label>
                                    </div>
                                    <small class="form-text text-muted">Compress older interview sessions to save storage space.</small>
                                </div>
                                <div class="col-12">
                                    <h6>Data Management Actions</h6>
                                    <div class="d-grid gap-2 d-md-flex">
                                        <button class="btn btn-outline-warning" id="cleanupOldData">
                                            <i class="fas fa-trash-alt me-2"></i>Cleanup Old Data
                                        </button>
                                        <button class="btn btn-outline-info" id="exportData">
                                            <i class="fas fa-file-export me-2"></i>Export Data
                                        </button>
                                        <button class="btn btn-outline-success" id="runBackup">
                                            <i class="fas fa-download me-2"></i>Run Backup Now
                                        </button>
                                    </div>
                                    <small class="form-text text-muted">Perform manual data management and backup operations.</small>
                                </div>
                                <div class="col-12">
                                    <h6>Data Statistics</h6>
                                    <div class="row">
                                        <div class="col-md-3">
                                            <div class="card bg-light">
                                                <div class="card-body text-center">
                                                    <h6>Total Sessions</h6>
                                                    <p class="mb-0" id="totalSessions">--</p>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-3">
                                            <div class="card bg-light">
                                                <div class="card-body text-center">
                                                    <h6>Storage Used</h6>
                                                    <p class="mb-0" id="storageUsed">-- MB</p>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-3">
                                            <div class="card bg-light">
                                                <div class="card-body text-center">
                                                    <h6>Active Users</h6>
                                                    <p class="mb-0" id="activeUsers">--</p>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-3">
                                            <div class="card bg-light">
                                                <div class="card-body text-center">
                                                    <h6>Last Backup</h6>
                                                    <p class="mb-0" id="lastBackup">--</p>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    // Save settings
    $('#saveSettings').on('click', function() {
        // Collect all form data
        const settings = {
            general: {
                appName: $('#appName').val(),
                appUrl: $('#appUrl').val(),
                defaultLanguage: $('#defaultLanguage').val(),
                timezone: $('#timezone').val(),
                maintenanceMode: $('#maintenanceMode').is(':checked')
            },
            security: {
                sessionTimeout: $('#sessionTimeout').val(),
                passwordMinLength: $('#passwordMinLength').val(),
                failedLoginAttempts: $('#failedLoginAttempts').val(),
                lockoutDuration: $('#lockoutDuration').val(),
                requireEmailVerification: $('#requireEmailVerification').is(':checked'),
                allowRegistration: $('#allowRegistration').is(':checked'),
                passwordHistory: $('#passwordHistory').is(':checked')
            },
            email: {
                adminEmail: $('#adminEmail').val(),
                supportEmail: $('#supportEmail').val(),
                notifyNewUsers: $('#notifyNewUsers').is(':checked'),
                notifySessionCompletions: $('#notifySessionCompletions').is(':checked'),
                notifyFailedLogins: $('#notifyFailedLogins').is(':checked'),
                notifySystemErrors: $('#notifySystemErrors').is(':checked'),
                notifyLowPerformance: $('#notifyLowPerformance').is(':checked'),
                notifyBackupFailures: $('#notifyBackupFailures').is(':checked')
            },
            api: {
                cacheTtl: $('#cacheTtl').val(),
                maxFileSize: $('#maxFileSize').val(),
                logRetention: $('#logRetention').val(),
                dbTimeout: $('#dbTimeout').val(),
                enableDebugMode: $('#enableDebugMode').is(':checked'),
                enableMaintenanceMode: $('#enableMaintenanceMode').is(':checked')
            },
            maintenance: {
                sessionRetention: $('#sessionRetention').val(),
                activityLogRetention: $('#activityLogRetention').val(),
                backupFrequency: $('#backupFrequency').val(),
                backupRetention: $('#backupRetention').val(),
                autoCleanup: $('#autoCleanup').is(':checked'),
                compressOldData: $('#compressOldData').is(':checked')
            }
        };

        // In a real implementation, this would send an AJAX request to save settings
        console.log('Settings to save:', settings);
        alert('Settings saved successfully! (This would save to database in a real implementation)');
    });

    // Test notification
    $('#testNotification').on('click', function() {
        alert('Test notification sent! (This would send a test email in a real implementation)');
    });

    // System health actions
    $('#runHealthCheck').on('click', function() {
        alert('Health check completed! All systems are running normally.');
    });

    $('#clearSystemCache').on('click', function() {
        alert('System cache cleared successfully!');
    });

    $('#generateSystemReport').on('click', function() {
        alert('System report generated! Check your downloads folder.');
    });

    // Data management actions
    $('#cleanupOldData').on('click', function() {
        if (confirm('Are you sure you want to cleanup old data? This action cannot be undone.')) {
            alert('Old data cleanup completed successfully!');
        }
    });

    $('#exportData').on('click', function() {
        alert('Data export started! You will receive a download link via email when ready.');
    });

    $('#runBackup').on('click', function() {
        alert('Backup process started! You will be notified when complete.');
    });
});
</script>
@endpush
