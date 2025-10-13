import Checkbox from '@/Components/Checkbox';
import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import PrimaryButton from '@/Components/PrimaryButton';
import TextInput from '@/Components/TextInput';
import GuestLayout from '@/Layouts/GuestLayout';
import { Head, Link } from '@inertiajs/react';
import { useState, useEffect } from 'react';

export default function Login({ status, canResetPassword }) {
    const [data, setData] = useState({
        email: '',
        password: '',
        remember: false,
    });

    const [errors, setErrors] = useState({});
    const [processing, setProcessing] = useState(false);
    const [message, setMessage] = useState('');
    const [showVerification, setShowVerification] = useState(false);
    const [verificationCode, setVerificationCode] = useState('');
    const [verificationProcessing, setVerificationProcessing] = useState(false);

    useEffect(() => {
        // Check for verification success message
        const urlParams = new URLSearchParams(window.location.search);
        if (urlParams.get('verified') === '1') {
            setMessage('Email verified successfully! You can now log in.');
        }
        
        // Display any Laravel status messages
        if (status) {
            setMessage(status);
        }
    }, [status]);

    const handleChange = (field, value) => {
        setData(prev => ({
            ...prev,
            [field]: value
        }));
        // Clear specific field error when user starts typing
        if (errors[field]) {
            setErrors(prev => ({
                ...prev,
                [field]: undefined
            }));
        }
    };

    const submit = async (e) => {
        e.preventDefault();
        setProcessing(true);
        setErrors({});
        setMessage('');

        try {
            const response = await fetch('/api/login', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify({
                    email: data.email,
                    password: data.password,
                }),
            });

            const result = await response.json();

            if (response.ok) {
                            // Store the token for API calls (optional)
                            if (result.token) {
                                localStorage.setItem('auth_token', result.token);
                            }
                            
                            setMessage('Login successful! Redirecting...');
                            
                            // Redirect to dashboard or intended page
                            setTimeout(() => {
                                window.location.href = '/dashboard';
                            }, 1000);
                        }
            else if (result.requires_verification) {
                                setMessage('Your email needs to be verified. We\'ll send you a verification code.');
                                setShowVerification(true);
                                // Automatically send verification code
                                await resendVerification();
                            }
            else {
                                setMessage(result.message || 'Login failed. Please check your credentials.');
                                if (result.errors) {
                                    setErrors(result.errors);
                                }
                            }
        } catch (error) {
            setMessage('Network error. Please try again.');
            console.error('Login error:', error);
        } finally {
            setProcessing(false);
        }
    };

    const submitVerification = async (e) => {
        e.preventDefault();
        setVerificationProcessing(true);
        setMessage('');

        try {
            const response = await fetch('/api/verify-email', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify({
                    email: data.email,
                    code: verificationCode,
                }),
            });

            const result = await response.json();

            if (response.ok) {
                setMessage('Email verified successfully! Logging you in...');
                // Store the token
                if (result.token) {
                    localStorage.setItem('auth_token', result.token);
                }
                // Redirect to dashboard after 1 second
                setTimeout(() => {
                    window.location.href = '/dashboard';
                }, 1000);
            } else {
                setMessage(result.message || 'Verification failed. Please try again.');
            }
        } catch (error) {
            setMessage('Network error. Please try again.');
            console.error('Verification error:', error);
        } finally {
            setVerificationProcessing(false);
        }
    };

    const resendVerification = async () => {
        try {
            const response = await fetch('/api/resend-verification', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify({
                    email: data.email,
                }),
            });

            const result = await response.json();
            if (response.ok) {
                setMessage('Verification code sent to your email!');
            } else {
                setMessage(result.message || 'Failed to send verification code.');
            }
        } catch (error) {
            setMessage('Failed to send verification code.');
            console.error('Resend verification error:', error);
        }
    };

    const goBackToLogin = () => {
        setShowVerification(false);
        setVerificationCode('');
        setMessage('');
    };

    if (showVerification) {
        return (
            <GuestLayout>
                <Head title="Verify Email" />

                <div className="mb-4 text-sm text-gray-600">
                    Please enter the 6-digit verification code sent to <strong>{data.email}</strong>.
                </div>

                {message && (
                    <div className={`mb-4 p-4 rounded-md ${
                        message.includes('successfully') || message.includes('sent')
                            ? 'bg-green-50 border border-green-200 text-green-700' 
                            : 'bg-red-50 border border-red-200 text-red-700'
                    }`}>
                        {message}
                    </div>
                )}

                <form onSubmit={submitVerification}>
                    <div>
                        <InputLabel htmlFor="verification_code" value="Verification Code" />

                        <TextInput
                            id="verification_code"
                            name="verification_code"
                            value={verificationCode}
                            className="mt-1 block w-full text-center text-2xl tracking-widest font-mono"
                            autoFocus
                            maxLength="6"
                            placeholder="000000"
                            onChange={(e) => setVerificationCode(e.target.value.replace(/\D/g, ''))}
                            required
                        />
                    </div>

                    <div className="flex items-center justify-between mt-6">
                        <div className="flex space-x-4">
                            <button
                                type="button"
                                onClick={resendVerification}
                                disabled={verificationProcessing}
                                className="text-sm text-gray-600 hover:text-gray-900 underline disabled:opacity-50"
                            >
                                Resend Code
                            </button>
                            <button
                                type="button"
                                onClick={goBackToLogin}
                                className="text-sm text-gray-600 hover:text-gray-900 underline"
                            >
                                Back to Login
                            </button>
                        </div>

                        <PrimaryButton disabled={verificationProcessing || verificationCode.length !== 6}>
                            {verificationProcessing ? 'Verifying...' : 'Verify & Login'}
                        </PrimaryButton>
                    </div>
                </form>
            </GuestLayout>
        );
    }

    return (
        <GuestLayout>
            <Head title="Log in" />

            {message && (
                <div className={`mb-4 p-4 rounded-md ${
                    message.includes('successfully') || message.includes('verified')
                        ? 'bg-green-50 border border-green-200 text-green-700'
                        : 'bg-red-50 border border-red-200 text-red-700'
                }`}>
                    {message}
                </div>
            )}

            <form onSubmit={submit}>
                <div>
                    <InputLabel htmlFor="email" value="Email" />

                    <TextInput
                        id="email"
                        type="email"
                        name="email"
                        value={data.email}
                        className="mt-1 block w-full"
                        autoComplete="username"
                        isFocused={true}
                        onChange={(e) => handleChange('email', e.target.value)}
                        required
                    />

                    <InputError message={errors.email?.[0]} className="mt-2" />
                </div>

                <div className="mt-4">
                    <InputLabel htmlFor="password" value="Password" />

                    <TextInput
                        id="password"
                        type="password"
                        name="password"
                        value={data.password}
                        className="mt-1 block w-full"
                        autoComplete="current-password"
                        onChange={(e) => handleChange('password', e.target.value)}
                        required
                    />

                    <InputError message={errors.password?.[0]} className="mt-2" />
                </div>

                <div className="mt-4 block">
                    <label className="flex items-center">
                        <Checkbox
                            name="remember"
                            checked={data.remember}
                            onChange={(e) => handleChange('remember', e.target.checked)}
                        />
                        <span className="ms-2 text-sm text-gray-600">
                            Remember me
                        </span>
                    </label>
                </div>

                <div className="mt-4 flex items-center justify-end">
                    {canResetPassword && (
                        <Link
                            href={route('password.request')}
                            className="rounded-md text-sm text-gray-600 underline hover:text-gray-900 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2"
                        >
                            Forgot your password?
                        </Link>
                    )}

                    <PrimaryButton className="ms-4" disabled={processing}>
                        {processing ? 'Logging in...' : 'Log in'}
                    </PrimaryButton>
                </div>
            </form>
        </GuestLayout>
    );
}