@extends('layouts.app')

@section('content')
<!-- Hero Section -->
<section class="hero-section bg-primary text-white py-5">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-6">
                <h1 class="display-4 fw-bold mb-4">
                    Master Your Technical Interviews with AI-Powered Practice
                </h1>
                <p class="lead mb-4">
                    Experience realistic interview simulations with our advanced platform. Practice coding challenges,
                    receive instant feedback, and boost your confidence for real technical interviews.
                </p>
                <div class="button-group">
                    <a href="{{ route('register') }}" class="btn btn-light btn-lg px-4">
                        <i class="bi bi-rocket-takeoff me-2"></i>Start Practicing Free
                    </a>
                    <a href="#features" class="btn btn-outline-light btn-lg px-4">
                        Learn More
                    </a>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="text-center">
                    <img src="https://via.placeholder.com/500x400/ffffff/007bff?text=Interview+Simulation"
                         alt="Interview Simulation" class="img-fluid rounded shadow">
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Features Section -->
<section id="features" class="py-5">
    <div class="container">
        <div class="row text-center mb-5">
            <div class="col-lg-8 mx-auto">
                <h2 class="display-5 fw-bold mb-3">Why Choose SimDive?</h2>
                <p class="lead text-muted">
                    Our platform combines cutting-edge AI technology with proven interview preparation methods
                    to give you the competitive edge.
                </p>
            </div>
        </div>

        <div class="row g-4">
            <div class="col-lg-4">
                <div class="card h-100 border-0 shadow-sm">
                    <div class="card-body text-center p-4">
                        <div class="feature-icon bg-primary text-white rounded-circle mx-auto mb-3 icon-container" style="width: 80px; height: 80px;">
                            <i class="bi bi-robot display-6"></i>
                        </div>
                        <h5 class="card-title fw-bold">AI-Powered Questions</h5>
                        <p class="card-text text-muted">
                            Dynamic question generation based on your skill level and target role.
                            Get questions that match real interview scenarios.
                        </p>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card h-100 border-0 shadow-sm">
                    <div class="card-body text-center p-4">
                        <div class="feature-icon bg-success text-white rounded-circle mx-auto mb-3 icon-container" style="width: 80px; height: 80px;">
                            <i class="bi bi-lightning-charge display-6"></i>
                        </div>
                        <h5 class="card-title fw-bold">Instant Feedback</h5>
                        <p class="card-text text-muted">
                            Receive immediate analysis of your solutions with detailed explanations,
                            time complexity analysis, and improvement suggestions.
                        </p>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card h-100 border-0 shadow-sm">
                    <div class="card-body text-center p-4">
                        <div class="feature-icon bg-info text-white rounded-circle mx-auto mb-3 icon-container" style="width: 80px; height: 80px;">
                            <i class="bi bi-graph-up display-6"></i>
                        </div>
                        <h5 class="card-title fw-bold">Progress Tracking</h5>
                        <p class="card-text text-muted">
                            Monitor your improvement over time with detailed analytics,
                            performance metrics, and personalized learning paths.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Stats Section -->
<section class="bg-light py-5">
    <div class="container">
        <div class="row text-center">
            <div class="col-lg-3 col-md-6 mb-4">
                <div class="stat-item">
                    <h3 class="display-4 fw-bold text-primary mb-2">10K+</h3>
                    <p class="text-muted mb-0">Active Users</p>
                </div>
            </div>
            <div class="col-lg-3 col-md-6 mb-4">
                <div class="stat-item">
                    <h3 class="display-4 fw-bold text-primary mb-2">50K+</h3>
                    <p class="text-muted mb-0">Interviews Completed</p>
                </div>
            </div>
            <div class="col-lg-3 col-md-6 mb-4">
                <div class="stat-item">
                    <h3 class="display-4 fw-bold text-primary mb-2">95%</h3>
                    <p class="text-muted mb-0">Success Rate</p>
                </div>
            </div>
            <div class="col-lg-3 col-md-6 mb-4">
                <div class="stat-item">
                    <h3 class="display-4 fw-bold text-primary mb-2">24/7</h3>
                    <p class="text-muted mb-0">AI Support</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- CTA Section -->
<section class="py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-8 text-center">
                <h2 class="display-5 fw-bold mb-4">Ready to Ace Your Next Interview?</h2>
                <p class="lead text-muted mb-4">
                    Join thousands of developers who have transformed their interview performance with SimDive.
                </p>
                <a href="{{ route('register') }}" class="btn btn-primary btn-lg px-5 py-3">
                    <i class="bi bi-person-plus me-2"></i>Create Free Account
                </a>
            </div>
        </div>
    </div>
</section>

<!-- Contact Section -->
<section id="contact" class="bg-dark text-white py-5">
    <div class="container">
        <div class="row">
            <div class="col-lg-6">
                <h3 class="fw-bold mb-4">Get in Touch</h3>
                <p class="mb-4">
                    Have questions about our platform? Want to suggest new features?
                    We'd love to hear from you.
                </p>
                <div class="contact-item">
                    <i class="bi bi-envelope me-3 text-primary"></i>
                    <span>simdive@gmail.com</span>
                </div>
                <div class="contact-item">
                    <i class="bi bi-twitter me-3 text-primary"></i>
                    <span>@simdive</span>
                </div>
                <div class="contact-item-last">
                    <i class="bi bi-discord me-3 text-primary"></i>
                    <span>Join our Discord</span>
                </div>
            </div>

            <div class="col-lg-6 mt-4 mt-lg-0">
                <form>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <input type="text" class="form-control" placeholder="Your Name" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <input type="email" class="form-control" placeholder="Your Email" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <input type="text" class="form-control" placeholder="Subject" required>
                    </div>
                    <div class="mb-3">
                        <textarea class="form-control" rows="4" placeholder="Your Message" required></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-send me-2"></i>Send Message
                    </button>
                </form>
            </div>
        </div>
    </div>
</section>
@endsection
