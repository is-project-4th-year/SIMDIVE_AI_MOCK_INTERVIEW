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
                        <!-- General Settings -->
                        <div class="tab-pane fade show active" id="general" role="tabpanel">
                            <h5 class="mb-4">General Settings</h5>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">Application Name</label>
                                    <input type="text" class="form-control" value="SimDive" id="appName">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Application URL</label>
                                    <input type="url" class="form-control" value="https://simdive.com" id="appUrl">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Default Language</label>
                                    <select class="form-select" id="defaultLanguage">
                                        <option value="en" selected>English</option>
                                        <option value="es">Spanish</option>
                                        <option value="fr">French</option>
                                        <option value="de">German</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Timezone</label>
                                    <select class="form-select" id="timezone">
                                        <option value="UTC" selected>UTC</option>
                                        <option value="America/New_York">Eastern Time</option>
                                        <option value="America/Chicago">Central Time</option>
                                        <option value="America/Denver">Mountain Time</option>
                                        <option value="America/Los_Angeles">Pacific Time</option>
                                    </select>
                                </div>
                                <div class="col-12">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="maintenanceMode" checked>
                                        <label class="form-check-label" for="maintenanceMode">
                                            Enable Maintenance Mode
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Security Settings -->
                        <div class="tab-pane fade" id="security" role="tabpanel">
                            <h5 class="mb-4">Security Settings</h5>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">Session Timeout (minutes)</label>
                                    <input type="number" class="form-control" value="60" id="sessionTimeout">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Password Minimum Length</label>
                                    <input type="number" class="form-control" value="8" id="passwordMinLength">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Login Attempts Limit</label>
                                    <input type="number" class="form-control" value="5" id="loginAttempts">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Lockout Duration (minutes)</label>
                                    <input type="number" class="form-control" value="15" id="lockoutDuration">
                                </div>
                                <div class="col-12">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="twoFactorAuth" checked>
                                        <label class="form-check-label" for="twoFactorAuth">
                                            Enable Two-Factor Authentication
                                        </label>
                                    </div>
                                </div>
                                <div class="col-12">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="forceHttps">
                                        <label class="form-check-label" for="forceHttps">
                                            Force HTTPS connections
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Email Settings -->
                        <div class="tab-pane fade" id="email" role="tabpanel">
                            <h5 class="mb-4">Email Configuration</h5>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">SMTP Host</label>
                                    <input type="text" class="form-control" value="smtp.gmail.com" id="smtpHost">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">SMTP Port</label>
                                    <input type="number" class="form-control" value="587" id="smtpPort">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">SMTP Username</label>
                                    <input type="email" class="form-control" value="noreply@simdive.com" id="smtpUsername">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">From Email</label>
                                    <input type="email" class="form-control" value="noreply@simdive.com" id="fromEmail">
                                </div>
                                <div class="col-12">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="smtpAuth" checked>
                                        <label class="form-check-label" for="smtpAuth">
                                            Enable SMTP Authentication
                                        </label>
                                    </div>
                                </div>
                                <div class="col-12">
                                    <button class="btn btn-outline-primary" id="testEmail">
                                        <i class="fas fa-envelope me-2"></i>Test Email Configuration
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- API Settings -->
                        <div class="tab-pane fade" id="api" role="tabpanel">
                            <h5 class="mb-4">API Configuration</h5>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">API Rate Limit (requests/minute)</label>
                                    <input type="number" class="form-control" value="100" id="apiRateLimit">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">API Key Expiration (days)</label>
                                    <input type="number" class="form-control" value="365" id="apiKeyExpiration">
                                </div>
                                <div class="col-12">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="apiLogging" checked>
                                        <label class="form-check-label" for="apiLogging">
                                            Enable API Request Logging
                                        </label>
                                    </div>
                                </div>
                                <div class="col-12">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="apiCors" checked>
                                        <label class="form-check-label" for="apiCors">
                                            Enable CORS for API endpoints
                                        </label>
                                    </div>
                                </div>
                                <div class="col-12">
                                    <h6>API Keys</h6>
                                    <div class="table-responsive">
                                        <table class="table table-sm">
                                            <thead>
                                                <tr>
                                                    <th>Name</th>
                                                    <th>Key</th>
                                                    <th>Created</th>
                                                    <th>Expires</th>
                                                    <th>Actions</th>
                                                </tr>
                                            </thead>
                                            <tbody id="apiKeysTable">
                                                <tr>
                                                    <td>Default API Key</td>
                                                    <td><code>sk-1234567890abcdef</code></td>
                                                    <td>2024-01-01</td>
                                                    <td>2025-01-01</td>
                                                    <td>
                                                        <button class="btn btn-sm btn-outline-danger">Revoke</button>
                                                    </td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>
                                    <button class="btn btn-outline-primary btn-sm" id="generateApiKey">
                                        <i class="fas fa-plus me-2"></i>Generate New API Key
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- Maintenance Settings -->
                        <div class="tab-pane fade" id="maintenance" role="tabpanel">
                            <h5 class="mb-4">Maintenance & Backup</h5>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">Backup Frequency</label>
                                    <select class="form-select" id="backupFrequency">
                                        <option value="daily" selected>Daily</option>
                                        <option value="weekly">Weekly</option>
                                        <option value="monthly">Monthly</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Backup Retention (days)</label>
                                    <input type="number" class="form-control" value="30" id="backupRetention">
                                </div>
                                <div class="col-12">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="autoBackup" checked>
                                        <label class="form-check-label" for="autoBackup">
                                            Enable Automatic Backups
                                        </label>
                                    </div>
                                </div>
                                <div class="col-12">
                                    <h6>System Maintenance</h6>
                                    <div class="d-grid gap-2 d-md-flex">
                                        <button class="btn btn-outline-warning" id="clearCache">
                                            <i class="fas fa-broom me-2"></i>Clear Cache
                                        </button>
                                        <button class="btn btn-outline-info" id="optimizeDatabase">
                                            <i class="fas fa-database me-2"></i>Optimize Database
                                        </button>
                                        <button class="btn btn-outline-success" id="runBackup">
                                            <i class="fas fa-download me-2"></i>Run Backup Now
                                        </button>
                                    </div>
                                </div>
                                <div class="col-12">
                                    <h6>System Information</h6>
                                    <div class="row">
                                        <div class="col-md-4">
                                            <div class="card bg-light">
                                                <div class="card-body text-center">
                                                    <h6>PHP Version</h6>
                                                    <p class="mb-0">{{ PHP_VERSION }}</p>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="card bg-light">
                                                <div class="card-body text-center">
                                                    <h6>Laravel Version</h6>
                                                    <p class="mb-0">{{ app()->version() }}</p>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="card bg-light">
                                                <div class="card-body text-center">
                                                    <h6>Database</h6>
                                                    <p class="mb-0">PostgreSQL</p>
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
                loginAttempts: $('#loginAttempts').val(),
                lockoutDuration: $('#lockoutDuration').val(),
                twoFactorAuth: $('#twoFactorAuth').is(':checked'),
                forceHttps: $('#forceHttps').is(':checked')
            },
            email: {
                smtpHost: $('#smtpHost').val(),
                smtpPort: $('#smtpPort').val(),
                smtpUsername: $('#smtpUsername').val(),
                fromEmail: $('#fromEmail').val(),
                smtpAuth: $('#smtpAuth').is(':checked')
            },
            api: {
                apiRateLimit: $('#apiRateLimit').val(),
                apiKeyExpiration: $('#apiKeyExpiration').val(),
                apiLogging: $('#apiLogging').is(':checked'),
                apiCors: $('#apiCors').is(':checked')
            },
            maintenance: {
                backupFrequency: $('#backupFrequency').val(),
                backupRetention: $('#backupRetention').val(),
                autoBackup: $('#autoBackup').is(':checked')
            }
        };

        // In a real implementation, this would send an AJAX request to save settings
        console.log('Settings to save:', settings);
        alert('Settings saved successfully! (This would save to database in a real implementation)');
    });

    // Test email configuration
    $('#testEmail').on('click', function() {
        alert('Test email sent! (This would send a test email in a real implementation)');
    });

    // Generate API key
    $('#generateApiKey').on('click', function() {
        const newKey = 'sk-' + Math.random().toString(36).substring(2, 15) + Math.random().toString(36).substring(2, 15);
        const newRow = `
            <tr>
                <td>New API Key</td>
                <td><code>${newKey}</code></td>
                <td>${new Date().toISOString().split('T')[0]}</td>
                <td>2025-01-01</td>
                <td><button class="btn btn-sm btn-outline-danger">Revoke</button></td>
            </tr>
        `;
        $('#apiKeysTable').append(newRow);
        alert('New API key generated: ' + newKey);
    });

    // Maintenance actions
    $('#clearCache').on('click', function() {
        alert('Cache cleared successfully!');
    });

    $('#optimizeDatabase').on('click', function() {
        alert('Database optimized successfully!');
    });

    $('#runBackup').on('click', function() {
        alert('Backup completed successfully!');
    });
});
</script>
@endpush
@endsection
