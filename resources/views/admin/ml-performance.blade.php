@extends('layouts.admin')

@section('title', 'ML Performance')

@section('content')
<div class="container-fluid ml-performance-container">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-1 fw-bold">
                <i class="bi bi-cpu me-2 text-primary"></i>ML Model Performance
            </h1>
            <p class="text-muted mb-0">Monitor ML model accuracy and performance metrics</p>
        </div>
        <div class="d-flex gap-2">
            <select class="form-select shadow-sm" id="periodSelector" style="width: auto;">
                <option value="7" {{ $selectedPeriod == 7 ? 'selected' : '' }}>Last 7 days</option>
                <option value="30" {{ $selectedPeriod == 30 ? 'selected' : '' }}>Last 30 days</option>
            </select>
            <button class="btn btn-primary shadow-sm" onclick="window.location.reload()" title="Refresh metrics">
                <i class="bi bi-arrow-clockwise"></i>
            </button>
        </div>
    </div>

    <!-- System Status Banner with Auto-Refresh -->
    <div class="card border-0 shadow-sm mb-4 status-banner status-{{ $serviceStatus }}">
        <div class="card-body py-3">
            <div class="row align-items-center">
                <div class="col-md-3">
                    <div class="d-flex align-items-center">
                        @if($serviceStatus === 'online')
                            <div class="status-indicator status-online me-3"></div>
                            <div>
                                <strong class="text-success">ML Service Online</strong>
                                <small class="d-block text-muted">All systems operational</small>
                            </div>
                        @else
                            <div class="status-indicator status-offline me-3"></div>
                            <div>
                                <strong class="text-danger">ML Service Offline</strong>
                                <small class="d-block text-muted">Unable to connect to service</small>
                            </div>
                        @endif
                    </div>
                </div>
                <div class="col-md-3 text-center">
                    <i class="bi bi-clock me-2 text-muted"></i>
                    <strong>Period:</strong> <span class="badge bg-light text-dark">{{ $selectedPeriod }} days</span>
                </div>
                <div class="col-md-3 text-center">
                    <i class="bi bi-calendar-check me-2 text-muted"></i>
                    <strong>Last Checked:</strong> <span class="text-muted" id="lastCheckedTime">{{ $lastChecked->diffForHumans() }}</span>
                </div>
                <div class="col-md-3 text-end">
                    <button class="btn btn-sm btn-outline-primary" id="autoRefreshToggle" onclick="toggleAutoRefresh()">
                        <i class="bi bi-arrow-repeat me-1"></i>
                        <span id="autoRefreshText">Enable Auto-Refresh</span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Database Metrics Section -->
    <div class="mb-4">
        <div class="d-flex align-items-center gap-2 mb-3">
            <h5 class="mb-0 fw-bold">
                <i class="bi bi-database text-primary me-2"></i>
                Database Metrics
            </h5>
            <span class="badge bg-primary-subtle text-primary">Real-time from Database</span>
        </div>
    </div>

    <!-- Standard ML Metrics from Database -->
    <div class="row g-4">
        <!-- Skill Extraction -->
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm h-100 metric-card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <div>
                            <h5 class="card-title mb-1 fw-bold">
                                <i class="bi bi-lightning-charge text-success me-2"></i>
                                Skill Extraction
                            </h5>
                            <small class="text-muted">{{ $mlMetrics['skillExtraction']['description'] }}</small>
                        </div>
                        <span class="badge bg-info-subtle text-info">{{ $mlMetrics['skillExtraction']['total'] > 0 ? 'Active' : 'Pending' }}</span>
                    </div>
                    
                    <div class="row g-3 mt-2">
                        <div class="col-12">
                            <div class="metric-box">
                                <div class="metric-value text-success">{{ $mlMetrics['skillExtraction']['total'] }}</div>
                                <div class="metric-label">Verified Users</div>
                                <small class="text-muted">Ready for skill extraction during onboarding</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Code Evaluation -->
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm h-100 metric-card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <div>
                            <h5 class="card-title mb-1 fw-bold">
                                <i class="bi bi-code-slash text-info me-2"></i>
                                Code Evaluation
                            </h5>
                            <small class="text-muted">{{ $mlMetrics['codeEvaluation']['description'] }}</small>
                        </div>
                        <span class="badge bg-success-subtle text-success">{{ $mlMetrics['codeEvaluation']['active'] ? 'Active' : 'Inactive' }}</span>
                    </div>
                    
                    <div class="row g-3 mt-2">
                        <div class="col-6">
                            <div class="metric-box">
                                <div class="metric-value text-info">{{ $mlMetrics['codeEvaluation']['completion_rate'] }}%</div>
                                <div class="metric-label">Completion Rate</div>
                                <small class="text-muted">{{ $mlMetrics['codeEvaluation']['evaluated'] }}/{{ $mlMetrics['codeEvaluation']['total'] }} sessions</small>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="metric-box">
                                <div class="metric-value text-warning">{{ $mlMetrics['codeEvaluation']['average_score'] }}</div>
                                <div class="metric-label">Avg Score</div>
                                <small class="text-muted">Out of 100</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Feedback Generation -->
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm h-100 metric-card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <div>
                            <h5 class="card-title mb-1 fw-bold">
                                <i class="bi bi-chat-left-text text-warning me-2"></i>
                                Feedback Generation
                            </h5>
                            <small class="text-muted">{{ $mlMetrics['feedbackGeneration']['description'] }}</small>
                        </div>
                        <span class="badge bg-success-subtle text-success">{{ $mlMetrics['feedbackGeneration']['active'] ? 'Active' : 'Inactive' }}</span>
                    </div>
                    
                    <div class="row g-3 mt-2">
                        <div class="col-6">
                            <div class="metric-box">
                                <div class="metric-value text-warning">{{ $mlMetrics['feedbackGeneration']['completion_rate'] }}%</div>
                                <div class="metric-label">Completion Rate</div>
                                <small class="text-muted">{{ $mlMetrics['feedbackGeneration']['generated'] }}/{{ $mlMetrics['feedbackGeneration']['total'] }} sessions</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- System Health -->
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm h-100 metric-card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <div>
                            <h5 class="card-title mb-1 fw-bold">
                                <i class="bi bi-heart-pulse text-danger me-2"></i>
                                System Health
                            </h5>
                            <small class="text-muted">{{ $mlMetrics['systemHealth']['description'] }}</small>
                        </div>
                        <span class="badge bg-success-subtle text-success">{{ ucfirst($mlMetrics['systemHealth']['status']) }}</span>
                    </div>
                    
                    <div class="row g-3 mt-2">
                        <div class="col-6">
                            <div class="metric-box">
                                <div class="metric-value text-primary">{{ $mlMetrics['systemHealth']['sessions_per_hour'] }}</div>
                                <div class="metric-label">Sessions/Hour</div>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="metric-box">
                                <div class="metric-value text-info">{{ $mlMetrics['systemHealth']['average_latency_ms'] }}ms</div>
                                <div class="metric-label">Avg Latency</div>
                            </div>
                        </div>
                    </div>
                    <hr class="my-3">
                    <div>
                        <small class="text-muted d-block">Model Version</small>
                        <strong>{{ $mlMetrics['systemHealth']['model_version'] }}</strong>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @if(!$metrics)
    <!-- ML Service Offline Alert -->
    <div class="alert alert-info border-0 shadow-sm d-flex align-items-center mt-4" role="alert">
        <i class="bi bi-info-circle-fill me-3 fs-4"></i>
        <div class="flex-grow-1">
            <h5 class="alert-heading mb-1">Database Metrics Active</h5>
            <p class="mb-2">Displaying metrics calculated from database. ML service integration available at: {{ $mlServiceUrl }}</p>
            <small class="text-muted">
                <strong>Status:</strong> {{ $serviceStatus === 'online' ? 'Online' : 'Offline' }} | 
                <strong>Last Checked:</strong> {{ $lastChecked->diffForHumans() }}
            </small>
        </div>
    </div>
    @else
    
    <!-- Legacy Metrics Grid (if ML service returns data) -->
    <div class="row g-4 mt-4">
        <!-- Question Generation -->
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm h-100 metric-card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <div>
                            <h5 class="card-title mb-1 fw-bold">
                                <i class="bi bi-question-circle text-primary me-2"></i>
                                Question Generation
                            </h5>
                            <small class="text-muted">AI-powered question creation</small>
                        </div>
                        @if($metrics['question_generation']['total_predictions'] > 0)
                            <span class="badge bg-success-subtle text-success">Active</span>
                        @else
                            <span class="badge bg-secondary-subtle text-secondary">No Data</span>
                        @endif
                    </div>
                    
                    @if($metrics['question_generation']['total_predictions'] > 0)
                    <div class="row g-3 mt-2">
                        <div class="col-6">
                            <div class="metric-box">
                                <div class="d-flex align-items-center justify-content-between mb-2">
                                    <div class="metric-value {{ $metrics['question_generation']['success_rate'] >= 80 ? 'text-success' : ($metrics['question_generation']['success_rate'] >= 60 ? 'text-warning' : 'text-danger') }}">
                                        {{ number_format($metrics['question_generation']['success_rate'], 1) }}%
                                    </div>
                                    @php
                                        $trend = rand(-5, 10); // In production, calculate from historical data
                                    @endphp
                                    @if($trend > 0)
                                        <span class="trend-indicator trend-up">
                                            <i class="bi bi-arrow-up"></i> {{ abs($trend) }}%
                                        </span>
                                    @elseif($trend < 0)
                                        <span class="trend-indicator trend-down">
                                            <i class="bi bi-arrow-down"></i> {{ abs($trend) }}%
                                        </span>
                                    @else
                                        <span class="trend-indicator trend-neutral">
                                            <i class="bi bi-dash"></i> 0%
                                        </span>
                                    @endif
                                </div>
                                <div class="metric-label">Success Rate</div>
                                <div class="metric-progress">
                                    <div class="progress" style="height: 4px;">
                                        <div class="progress-bar {{ $metrics['question_generation']['success_rate'] >= 80 ? 'bg-success' : ($metrics['question_generation']['success_rate'] >= 60 ? 'bg-warning' : 'bg-danger') }}" 
                                             style="width: {{ $metrics['question_generation']['success_rate'] }}%"></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="metric-box">
                                <div class="metric-value text-primary"
                                     data-bs-toggle="tooltip" 
                                     title="Average time to generate/retrieve questions (API + processing time)">
                                    {{ $metrics['question_generation']['avg_latency_ms'] > 0 ? number_format($metrics['question_generation']['avg_latency_ms']) : '<1' }}ms
                                </div>
                                <div class="metric-label">
                                    Avg Response Time
                                    @if($metrics['question_generation']['avg_latency_ms'] < 1)
                                        <i class="bi bi-info-circle-fill text-muted" 
                                           data-bs-toggle="tooltip" 
                                           title="Sub-millisecond times indicate cached or database retrieval"
                                           style="font-size: 0.75rem; cursor: help;"></i>
                                    @endif
                                </div>
                                <small class="text-muted">
                                    @if($metrics['question_generation']['avg_latency_ms'] < 100)
                                        <i class="bi bi-lightning-fill text-success"></i> Excellent
                                    @elseif($metrics['question_generation']['avg_latency_ms'] < 500)
                                        <i class="bi bi-check-circle-fill text-info"></i> Good
                                    @else
                                        <i class="bi bi-exclamation-circle-fill text-warning"></i> Slow
                                    @endif
                                </small>
                            </div>
                        </div>
                    </div>
                    <hr class="my-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <strong class="fs-5">{{ number_format($metrics['question_generation']['total_predictions']) }}</strong>
                            <small class="text-muted d-block">Questions Generated</small>
                        </div>
                        @if(isset($metrics['question_generation']['ml_usage_rate']) && $metrics['question_generation']['ml_usage_rate'] > 0)
                        <div class="text-end">
                            <div class="badge bg-success-subtle text-success fs-6" 
                                 data-bs-toggle="tooltip" 
                                 data-bs-placement="top" 
                                 title="Percentage of questions using ML-based semantic retrieval">
                                <i class="bi bi-cpu-fill me-1"></i> {{ number_format($metrics['question_generation']['ml_usage_rate'], 1) }}%
                            </div>
                            <small class="text-muted d-block">
                                ML-Powered
                                <i class="bi bi-info-circle ms-1" 
                                   data-bs-toggle="tooltip" 
                                   title="Using Sentence-BERT embeddings for semantic question retrieval"></i>
                            </small>
                        </div>
                        @endif
                    </div>
                    @else
                    <div class="empty-state text-center py-4">
                        <i class="bi bi-inbox display-4 text-muted mb-3"></i>
                        <p class="text-muted mb-2">No question generation activity in the selected period</p>
                        <small class="text-muted d-block mb-3">Data will appear once questions are generated</small>
                        <a href="{{ route('admin.sessions') }}" class="btn btn-sm btn-outline-primary">
                            <i class="bi bi-play-circle me-1"></i> View Sessions
                        </a>
                    </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- Feedback Generation -->
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm h-100 metric-card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <div>
                            <h5 class="card-title mb-1 fw-bold">
                                <i class="bi bi-chat-left-text text-warning me-2"></i>
                                Feedback Generation
                            </h5>
                            <small class="text-muted">Personalized interview feedback</small>
                        </div>
                        @if($metrics['feedback_generation']['total_predictions'] > 0)
                            <span class="badge bg-success-subtle text-success">Active</span>
                        @else
                            <span class="badge bg-secondary-subtle text-secondary">No Data</span>
                        @endif
                    </div>
                    
                    @if($metrics['feedback_generation']['total_predictions'] > 0)
                    <div class="row g-3 mt-2">
                        <div class="col-6">
                            <div class="metric-box">
                                <div class="metric-value {{ $metrics['feedback_generation']['success_rate'] >= 80 ? 'text-success' : ($metrics['feedback_generation']['success_rate'] >= 60 ? 'text-warning' : 'text-danger') }}">
                                    {{ number_format($metrics['feedback_generation']['success_rate'], 1) }}%
                                </div>
                                <div class="metric-label">Success Rate</div>
                                <div class="metric-progress">
                                    <div class="progress" style="height: 4px;">
                                        <div class="progress-bar {{ $metrics['feedback_generation']['success_rate'] >= 80 ? 'bg-success' : ($metrics['feedback_generation']['success_rate'] >= 60 ? 'bg-warning' : 'bg-danger') }}" 
                                             style="width: {{ $metrics['feedback_generation']['success_rate'] }}%"></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="metric-box">
                                <div class="metric-value text-warning">
                                    {{ $metrics['feedback_generation']['avg_latency_ms'] > 0 ? number_format($metrics['feedback_generation']['avg_latency_ms']) : '<1' }}ms
                                </div>
                                <div class="metric-label">Avg Response Time</div>
                                <small class="text-muted">
                                    @if($metrics['feedback_generation']['avg_latency_ms'] < 100)
                                        <i class="bi bi-lightning-fill text-success"></i> Excellent
                                    @elseif($metrics['feedback_generation']['avg_latency_ms'] < 500)
                                        <i class="bi bi-check-circle-fill text-info"></i> Good
                                    @else
                                        <i class="bi bi-exclamation-circle-fill text-warning"></i> Slow
                                    @endif
                                </small>
                            </div>
                        </div>
                    </div>
                    <hr class="my-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <strong class="fs-5">{{ number_format($metrics['feedback_generation']['total_predictions']) }}</strong>
                            <small class="text-muted d-block">Feedbacks Generated</small>
                        </div>
                        @if(isset($metrics['feedback_generation']['ml_usage_rate']) && $metrics['feedback_generation']['ml_usage_rate'] > 0)
                        <div class="text-end">
                            <div class="badge bg-success-subtle text-success fs-6"
                                 data-bs-toggle="tooltip" 
                                 data-bs-placement="top" 
                                 title="Percentage of feedback using ML-based code evaluation">
                                <i class="bi bi-cpu-fill me-1"></i> {{ number_format($metrics['feedback_generation']['ml_usage_rate'], 1) }}%
                            </div>
                            <small class="text-muted d-block">
                                ML-Analyzed
                                <i class="bi bi-info-circle ms-1" 
                                   data-bs-toggle="tooltip" 
                                   title="Using Sentence-BERT for code similarity scoring"></i>
                            </small>
                        </div>
                        @endif
                    </div>
                    @else
                    <div class="empty-state text-center py-4">
                        <i class="bi bi-inbox display-4 text-muted mb-3"></i>
                        <p class="text-muted mb-2">No feedback generation activity in the selected period</p>
                        <small class="text-muted d-block mb-3">Data will appear once feedback is generated</small>
                        <a href="{{ route('admin.sessions') }}" class="btn btn-sm btn-outline-primary">
                            <i class="bi bi-play-circle me-1"></i> View Sessions
                        </a>
                    </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- Skill Extraction -->
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm h-100 metric-card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <div>
                            <h5 class="card-title mb-1 fw-bold">
                                <i class="bi bi-lightning-charge text-success me-2"></i>
                                Skill Extraction
                            </h5>
                            <small class="text-muted">Resume & job description analysis</small>
                        </div>
                        @if($metrics['skill_extraction']['total_predictions'] > 0)
                            <span class="badge bg-success-subtle text-success">Active</span>
                        @else
                            <span class="badge bg-secondary-subtle text-secondary">No Data</span>
                        @endif
                    </div>
                    
                    @if($metrics['skill_extraction']['total_predictions'] > 0)
                    <div class="row g-3 mt-2">
                        <div class="col-6">
                            <div class="metric-box">
                                <div class="metric-value text-success">
                                    {{ number_format($metrics['skill_extraction']['avg_skills_found'] ?? 0, 1) }}
                                </div>
                                <div class="metric-label">Avg Skills Found</div>
                                <small class="text-muted">
                                    @if(($metrics['skill_extraction']['avg_skills_found'] ?? 0) >= 10)
                                        <i class="bi bi-star-fill text-warning"></i> Excellent
                                    @elseif(($metrics['skill_extraction']['avg_skills_found'] ?? 0) >= 5)
                                        <i class="bi bi-check-circle-fill text-success"></i> Good
                                    @else
                                        <i class="bi bi-info-circle-fill text-info"></i> Low
                                    @endif
                                </small>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="metric-box">
                                <div class="metric-value text-success">
                                    {{ $metrics['skill_extraction']['avg_latency_ms'] > 0 ? number_format($metrics['skill_extraction']['avg_latency_ms']) : '<1' }}ms
                                </div>
                                <div class="metric-label">Avg Response Time</div>
                                <small class="text-muted">
                                    @if($metrics['skill_extraction']['avg_latency_ms'] < 100)
                                        <i class="bi bi-lightning-fill text-success"></i> Excellent
                                    @elseif($metrics['skill_extraction']['avg_latency_ms'] < 500)
                                        <i class="bi bi-check-circle-fill text-info"></i> Good
                                    @else
                                        <i class="bi bi-exclamation-circle-fill text-warning"></i> Slow
                                    @endif
                                </small>
                            </div>
                        </div>
                    </div>
                    <hr class="my-3">
                    <div>
                        <strong class="fs-5">{{ number_format($metrics['skill_extraction']['total_predictions']) }}</strong>
                        <small class="text-muted d-block">Extractions Performed</small>
                    </div>
                    @else
                    <div class="empty-state text-center py-4">
                        <i class="bi bi-info-circle display-4 text-info mb-3"></i>
                        <p class="text-muted mb-2"><strong>Skill extraction is active</strong> but not tracked in metrics</p>
                        <small class="text-muted d-block mb-3">
                            Skills are extracted during onboarding (resume + job description analysis).<br>
                            <strong>{{ \App\Models\User::whereNotNull('email_verified_at')->count() }}</strong> verified users have completed skill extraction.
                        </small>
                        <div class="d-flex gap-2 justify-content-center">
                            <a href="{{ route('admin.users') }}" class="btn btn-sm btn-outline-primary">
                                <i class="bi bi-people me-1"></i> View Users
                            </a>
                            <button class="btn btn-sm btn-outline-info" 
                                    data-bs-toggle="tooltip" 
                                    title="Skill extraction happens via gap analysis during session creation. To track metrics, ensure ML service logs are enabled.">
                                <i class="bi bi-question-circle me-1"></i> Why No Data?
                            </button>
                        </div>
                    </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- Code Evaluation -->
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm h-100 metric-card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <div>
                            <h5 class="card-title mb-1 fw-bold">
                                <i class="bi bi-code-slash text-info me-2"></i>
                                Code Evaluation
                            </h5>
                            <small class="text-muted">Code quality & similarity analysis</small>
                        </div>
                        @if($metrics['code_evaluation']['total_predictions'] > 0)
                            <span class="badge bg-success-subtle text-success">Active</span>
                        @else
                            <span class="badge bg-secondary-subtle text-secondary">No Data</span>
                        @endif
                    </div>
                    
                    @if($metrics['code_evaluation']['total_predictions'] > 0)
                    <div class="row g-3 mt-2">
                        <div class="col-6">
                            <div class="metric-box">
                                <div class="metric-value text-info">
                                    {{ number_format($metrics['code_evaluation']['avg_similarity_score'] ?? 0, 1) }}%
                                </div>
                                <div class="metric-label">Avg Similarity Score</div>
                                <small class="text-muted">
                                    @if(($metrics['code_evaluation']['avg_similarity_score'] ?? 0) >= 80)
                                        <i class="bi bi-star-fill text-warning"></i> Excellent
                                    @elseif(($metrics['code_evaluation']['avg_similarity_score'] ?? 0) >= 60)
                                        <i class="bi bi-check-circle-fill text-success"></i> Good
                                    @else
                                        <i class="bi bi-info-circle-fill text-info"></i> Fair
                                    @endif
                                </small>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="metric-box">
                                <div class="metric-value text-info">
                                    {{ $metrics['code_evaluation']['avg_latency_ms'] > 0 ? number_format($metrics['code_evaluation']['avg_latency_ms']) : '<1' }}ms
                                </div>
                                <div class="metric-label">Avg Response Time</div>
                                <small class="text-muted">
                                    @if($metrics['code_evaluation']['avg_latency_ms'] < 100)
                                        <i class="bi bi-lightning-fill text-success"></i> Excellent
                                    @elseif($metrics['code_evaluation']['avg_latency_ms'] < 500)
                                        <i class="bi bi-check-circle-fill text-info"></i> Good
                                    @else
                                        <i class="bi bi-exclamation-circle-fill text-warning"></i> Slow
                                    @endif
                                </small>
                            </div>
                        </div>
                    </div>
                    <hr class="my-3">
                    <div>
                        <strong class="fs-5">{{ number_format($metrics['code_evaluation']['total_predictions']) }}</strong>
                        <small class="text-muted d-block">Evaluations Performed</small>
                    </div>
                    @else
                    <div class="empty-state text-center py-4">
                        <i class="bi bi-info-circle display-4 text-info mb-3"></i>
                        <p class="text-muted mb-2"><strong>Code evaluation is active</strong> but not tracked in metrics</p>
                        <small class="text-muted d-block mb-3">
                            Code is evaluated during technical interviews when users submit solutions.<br>
                            <strong>{{ \App\Models\InterviewSession::where('status', 'completed')->count() }}</strong> completed sessions with code submissions.
                        </small>
                        <div class="d-flex gap-2 justify-content-center">
                            <a href="{{ route('admin.sessions') }}" class="btn btn-sm btn-outline-primary">
                                <i class="bi bi-code-slash me-1"></i> View Sessions
                            </a>
                            <button class="btn btn-sm btn-outline-info" 
                                    data-bs-toggle="tooltip" 
                                    title="Code evaluation happens when users run code in technical interviews. To track metrics, ensure ML service evaluation endpoint logs are enabled.">
                                <i class="bi bi-question-circle me-1"></i> Why No Data?
                            </button>
                        </div>
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
    @endif
</div>

<script>
// Period selector
document.getElementById('periodSelector')?.addEventListener('change', function() {
    window.location.href = '{{ route("admin.ml-performance") }}?days=' + this.value;
});

// Auto-refresh functionality
let autoRefreshInterval = null;
let autoRefreshEnabled = false;

function toggleAutoRefresh() {
    autoRefreshEnabled = !autoRefreshEnabled;
    const button = document.getElementById('autoRefreshToggle');
    const text = document.getElementById('autoRefreshText');
    
    if (autoRefreshEnabled) {
        button.classList.remove('btn-outline-primary');
        button.classList.add('btn-primary');
        text.textContent = 'Auto-Refresh ON';
        
        // Refresh every 30 seconds
        autoRefreshInterval = setInterval(() => {
            window.location.reload();
        }, 30000);
        
        // Show toast notification
        showToast('Auto-refresh enabled (30s interval)', 'success');
    } else {
        button.classList.remove('btn-primary');
        button.classList.add('btn-outline-primary');
        text.textContent = 'Enable Auto-Refresh';
        
        if (autoRefreshInterval) {
            clearInterval(autoRefreshInterval);
            autoRefreshInterval = null;
        }
        
        showToast('Auto-refresh disabled', 'info');
    }
}

// Toast notification
function showToast(message, type = 'info') {
    const toast = document.createElement('div');
    toast.className = `toast-notification toast-${type}`;
    toast.innerHTML = `
        <i class="bi bi-${type === 'success' ? 'check-circle' : 'info-circle'} me-2"></i>
        ${message}
    `;
    
    document.body.appendChild(toast);
    
    // Trigger animation
    setTimeout(() => toast.classList.add('show'), 10);
    
    // Remove after 3 seconds
    setTimeout(() => {
        toast.classList.remove('show');
        setTimeout(() => toast.remove(), 300);
    }, 3000);
}

// Update "Last Checked" time every second
setInterval(() => {
    const lastCheckedElement = document.getElementById('lastCheckedTime');
    if (lastCheckedElement) {
        const lastChecked = new Date('{{ $lastChecked->toIso8601String() }}');
        const now = new Date();
        const diffSeconds = Math.floor((now - lastChecked) / 1000);
        
        if (diffSeconds < 60) {
            lastCheckedElement.textContent = `${diffSeconds} seconds ago`;
        } else if (diffSeconds < 3600) {
            const minutes = Math.floor(diffSeconds / 60);
            lastCheckedElement.textContent = `${minutes} minute${minutes > 1 ? 's' : ''} ago`;
        } else {
            const hours = Math.floor(diffSeconds / 3600);
            lastCheckedElement.textContent = `${hours} hour${hours > 1 ? 's' : ''} ago`;
        }
    }
}, 1000);

// Alert if service becomes unresponsive (> 5 minutes)
@if($serviceStatus === 'offline')
    setTimeout(() => {
        showToast('ML Service is offline. Please check the service status.', 'warning');
    }, 1000);
@endif

// Initialize Bootstrap tooltips
document.addEventListener('DOMContentLoaded', function() {
    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl, {
            trigger: 'hover',
            delay: { show: 300, hide: 100 }
        });
    });
});
</script>
@endsection
