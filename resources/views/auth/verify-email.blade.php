@extends('layouts.app')

@section('title', 'Verify Your Email - SimDive')

@section('content')
<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">
            <div class="card shadow">
                <div class="card-body p-5">
                    <div class="text-center mb-4">
                        <h2 class="fw-bold">Verify Your Email</h2>
                        <p class="text-muted">Please check your email and click the verification link to continue.</p>
                    </div>

                    @if (session('resent'))
                        <div class="alert alert-success">
                            A fresh verification link has been sent to your email address.
                        </div>
                    @endif

                    @if ($errors->any())
                        <div class="alert alert-danger">
                            <ul class="mb-0">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <div class="alert alert-info">
                        <strong>Before proceeding, please check your email for a verification link.</strong>
                        <br>
                        If you did not receive the email, we will gladly send you another.
                    </div>

                    <form method="POST" action="{{ route('verification.send') }}">
                        @csrf

                        <div class="d-grid">
                            <button type="submit" class="btn btn-primary btn-lg">
                                Resend Verification Email
                            </button>
                        </div>
                    </form>

                    <div class="text-center mt-4">
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="btn btn-link text-decoration-none">
                                Log Out
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
