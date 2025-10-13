import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import PrimaryButton from '@/Components/PrimaryButton';
import TextInput from '@/Components/TextInput';
import GuestLayout from '@/Layouts/GuestLayout';
import { Head, Link } from '@inertiajs/react';
import { useState } from 'react';

export default function Register() {
    const [data, setData] = useState({
        name: '',
        email: '',
        password: '',
        password_confirmation: '',
    });

    const [errors, setErrors] = useState({});
    const [processing, setProcessing] = useState(false);
    const [showVerification, setShowVerification] = useState(false);
    const [verificationCode, setVerificationCode] = useState('');
    const [message, setMessage] = useState('');
    const [verificationProcessing, setVerificationProcessing] = useState(false);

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
            const response = await fetch('/api/register', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify(data),
            });

            const result = await response.json();

            if (response.ok) {
                            setMessage(result.message);
                            setShowVerification(true);
                        }
            else if (result.errors) {
                                setErrors(result.errors);
                            }
            else {
                                setMessage(result.message || 'Registration failed. Please try again.');
                            }
        } catch (error) {
            setMessage('Network error. Please try again.');
            console.error('Registration error:', error);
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
                setMessage('Email verified successfully! Redirecting to login...');
                // Redirect to login after 2 seconds
                setTimeout(() => {
                    window.location.href = '/login?verified=1';
                }, 2000);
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
        setVerificationProcessing(true);
        setMessage('');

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
            setMessage(result.message);
        } catch (error) {
            setMessage('Network error. Please try again.');
            console.error('Resend verification error:', error);
        } finally {
            setVerificationProcessing(false);
        }
    };

    const goBackToRegistration = () => {
        setShowVerification(false);
        setVerificationCode('');
        setMessage('');
    };

    if (showVerification) {
        return (
            <GuestLayout>
                <Head title="Verify Email" />

                <div className="mb-4 text-sm text-gray-600">
                    We've sent a 6-digit verification code to <strong>{data.email}</strong>. 
                    Please enter the code below to verify your email address.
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
                                onClick={goBackToRegistration}
                                className="text-sm text-gray-600 hover:text-gray-900 underline"
                            >
                                Back to Registration
                            </button>
                        </div>

                        <PrimaryButton disabled={verificationProcessing || verificationCode.length !== 6}>
                            {verificationProcessing ? 'Verifying...' : 'Verify Email'}
                        </PrimaryButton>
                    </div>
                </form>
            </GuestLayout>
        );
    }

    return (
        <GuestLayout>
            <Head title="Register" />

            {message && (
                <div className={`mb-4 p-4 rounded-md ${
                    message.includes('successful') 
                        ? 'bg-green-50 border border-green-200 text-green-700' 
                        : 'bg-red-50 border border-red-200 text-red-700'
                }`}>
                    {message}
                </div>
            )}

            <form onSubmit={submit}>
                <div>
                    <InputLabel htmlFor="name" value="Name" />

                    <TextInput
                        id="name"
                        name="name"
                        value={data.name}
                        className="mt-1 block w-full"
                        autoComplete="name"
                        isFocused={true}
                        onChange={(e) => handleChange('name', e.target.value)}
                        required
                    />

                    <InputError message={errors.name?.[0]} className="mt-2" />
                </div>

                <div className="mt-4">
                    <InputLabel htmlFor="email" value="Email" />

                    <TextInput
                        id="email"
                        type="email"
                        name="email"
                        value={data.email}
                        className="mt-1 block w-full"
                        autoComplete="username"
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
                        autoComplete="new-password"
                        onChange={(e) => handleChange('password', e.target.value)}
                        required
                    />

                    <InputError message={errors.password?.[0]} className="mt-2" />
                </div>

                <div className="mt-4">
                    <InputLabel htmlFor="password_confirmation" value="Confirm Password" />

                    <TextInput
                        id="password_confirmation"
                        type="password"
                        name="password_confirmation"
                        value={data.password_confirmation}
                        className="mt-1 block w-full"
                        autoComplete="new-password"
                        onChange={(e) => handleChange('password_confirmation', e.target.value)}
                        required
                    />

                    <InputError message={errors.password_confirmation?.[0]} className="mt-2" />
                </div>

                <div className="flex items-center justify-end mt-4">
                    <Link
                        href={route('login')}
                        className="underline text-sm text-gray-600 hover:text-gray-900 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500"
                    >
                        Already registered?
                    </Link>

                    <PrimaryButton className="ms-4" disabled={processing}>
                        {processing ? 'Registering...' : 'Register'}
                    </PrimaryButton>
                </div>
            </form>
        </GuestLayout>
    );
}