<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    /**
     * Display a listing of users
     */
    public function index(Request $request): JsonResponse
    {
        $query = User::query();

        // Apply filters
        if ($request->has('search')) {
            $search = $request->get('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'LIKE', "%{$search}%")
                  ->orWhere('email', 'LIKE', "%{$search}%")
                  ->orWhere('member_id', 'LIKE', "%{$search}%");
            });
        }

        if ($request->has('status')) {
            $query->where('is_active', $request->get('status') === 'active');
        }

        if ($request->has('membership_type')) {
            $query->where('membership_type', $request->get('membership_type'));
        }

        $users = $query->with(['subscriptions', 'accessLogs'])
                      ->paginate($request->get('per_page', 15));

        return response()->json([
            'success' => true,
            'data' => $users
        ]);
    }

    /**
     * Store a newly created user
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8',
            'member_id' => 'nullable|string|unique:users',
            'phone' => 'nullable|string',
            'membership_type' => 'required|in:basic,premium,vip',
            'emergency_contact' => 'nullable|string',
            'medical_conditions' => 'nullable|string',
            'photo_path' => 'nullable|string',
            'access_card_id' => 'nullable|string|unique:users',
            'face_template' => 'nullable|string',
            'is_active' => 'boolean'
        ]);

        $validated['password'] = bcrypt($validated['password']);
        
        // Generate member ID if not provided
        if (empty($validated['member_id'])) {
            $validated['member_id'] = 'GYM' . str_pad(User::count() + 1, 6, '0', STR_PAD_LEFT);
        }

        $user = User::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'User created successfully',
            'data' => $user->load(['subscriptions', 'accessLogs'])
        ], 201);
    }

    /**
     * Display the specified user
     */
    public function show(User $user): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $user->load(['subscriptions', 'accessLogs', 'payments'])
        ]);
    }

    /**
     * Update the specified user
     */
    public function update(Request $request, User $user): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'email' => ['sometimes', 'required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'password' => 'sometimes|required|string|min:8',
            'member_id' => ['sometimes', 'nullable', 'string', Rule::unique('users')->ignore($user->id)],
            'phone' => 'sometimes|nullable|string',
            'membership_type' => 'sometimes|required|in:basic,premium,vip',
            'emergency_contact' => 'sometimes|nullable|string',
            'medical_conditions' => 'sometimes|nullable|string',
            'photo_path' => 'sometimes|nullable|string',
            'access_card_id' => ['sometimes', 'nullable', 'string', Rule::unique('users')->ignore($user->id)],
            'face_template' => 'sometimes|nullable|string',
            'is_active' => 'sometimes|boolean'
        ]);

        if (isset($validated['password'])) {
            $validated['password'] = bcrypt($validated['password']);
        }

        $user->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'User updated successfully',
            'data' => $user->load(['subscriptions', 'accessLogs'])
        ]);
    }

    /**
     * Remove the specified user
     */
    public function destroy(User $user): JsonResponse
    {
        // Soft delete to preserve access logs
        $user->update(['is_active' => false]);

        return response()->json([
            'success' => true,
            'message' => 'User deactivated successfully'
        ]);
    }
}