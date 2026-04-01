<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class AdminUserController extends Controller
{
    public function index(Request $request)
    {
        $query = User::query();
        
        // Try to eager load relationships if they exist
        try {
            $query->withCount('interviewSessions');
        } catch (\Exception $e) {
            // Relationship doesn't exist, continue without it
        }

        // Search functionality
        if ($request->has('search') && $request->search) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        // Filter by admin status
        if ($request->has('filter') && $request->filter !== 'all') {
            if ($request->filter === 'admin') {
                $query->where('is_admin', true);
            } elseif ($request->filter === 'user') {
                $query->where('is_admin', false);
            } elseif ($request->filter === 'verified') {
                $query->whereNotNull('email_verified_at');
            } elseif ($request->filter === 'unverified') {
                $query->whereNull('email_verified_at');
            }
        }

        // Sorting
        $sortField = $request->get('sort', 'created_at');
        $sortOrder = $request->get('order', 'desc');

        $allowedSortFields = ['name', 'email', 'created_at', 'last_login_at', 'role'];
        if (in_array($sortField, $allowedSortFields)) {
            $query->orderBy($sortField, $sortOrder);
        }

        $users = $query->paginate(15);

        return view('admin.users.index', [
            'users' => $users,
            'filters' => $request->only(['search', 'filter', 'sort', 'order'])
        ]);
    }

    public function show(User $user)
    {
        // Load relationships if they exist
        try {
            $user->loadCount('interviewSessions');
            $user->load('profile');
        } catch (\Exception $e) {
            // Relationships don't exist, continue without them
        }

        return view('admin.users.show', [
            'user' => $user
        ]);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8',
            'role' => ['required', Rule::in(['admin', 'user', 'instructor'])],
            'email_verified' => 'boolean'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'role' => $request->role,
            'is_admin' => $request->role === 'admin',
            'email_verified_at' => $request->email_verified ? now() : null,
        ]);

        return response()->json([
            'success' => true,
            'user' => $user,
            'message' => 'User created successfully'
        ]);
    }

    public function update(Request $request, User $user)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'role' => ['required', Rule::in(['admin', 'user', 'instructor'])],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $user->update([
            'name' => $request->name,
            'email' => $request->email,
            'role' => $request->role,
            'is_admin' => $request->role === 'admin',
        ]);

        return response()->json([
            'success' => true,
            'user' => $user,
            'message' => 'User updated successfully'
        ]);
    }

    public function destroy(User $user)
    {
        // Prevent deleting the current admin user
        if ($user->id === auth()->id()) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot delete your own account'
            ], 403);
        }

        $user->delete();

        return response()->json([
            'success' => true,
            'message' => 'User deleted successfully'
        ]);
    }

    public function updateRole(Request $request, User $user)
    {
        $validator = Validator::make($request->all(), [
            'role' => ['required', Rule::in(['admin', 'user', 'instructor'])],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $user->update([
            'role' => $request->role,
            'is_admin' => $request->role === 'admin',
        ]);

        return response()->json([
            'success' => true,
            'user' => $user,
            'message' => 'User role updated successfully'
        ]);
    }

    public function toggleVerification(User $user)
    {
        $user->update([
            'email_verified_at' => $user->email_verified_at ? null : now(),
        ]);

        return response()->json([
            'success' => true,
            'user' => $user,
            'message' => 'User verification status updated successfully'
        ]);
    }

    public function toggleStatus(User $user)
    {
        // Prevent suspending the current admin user
        if ($user->id === auth()->id()) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot suspend your own account'
            ], 403);
        }

        // Toggle is_active status
        $newStatus = !($user->is_active ?? true);
        $user->update([
            'is_active' => $newStatus,
        ]);

        return response()->json([
            'success' => true,
            'user' => $user,
            'is_active' => $newStatus,
            'message' => $newStatus ? 'User activated successfully' : 'User suspended successfully'
        ]);
    }
}
