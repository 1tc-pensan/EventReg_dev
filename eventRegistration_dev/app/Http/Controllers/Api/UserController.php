<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    /**
     * Felhasználó formázása response-hoz
     */
    private function formatUser($user, $includeRegistrations = false)
    {
        $data = [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'is_admin' => $user->is_admin,
        ];

        if (isset($user->registrations_count)) {
            $data['registrations_count'] = $user->registrations_count;
        }

        if (isset($user->created_at)) {
            $data['created_at'] = $user->created_at->format('Y-m-d H:i:s');
        }

        if ($includeRegistrations && $user->relationLoaded('registrations')) {
            $data['registrations'] = $user->registrations->map(fn($r) => [
                'id' => $r->id,
                'event' => [
                    'id' => $r->event->id,
                    'title' => $r->event->title,
                    'date' => $r->event->date->format('Y-m-d H:i:s'),
                    'location' => $r->event->location ?? '',
                ],
                'status' => $r->status,
                'registered_at' => $r->registered_at,
            ]);
        }

        return $data;
    }

    /**
     * Bejelentkezett felhasználó adatainak lekérése
     */
    public function me(Request $request)
    {
        $user = $request->user();
        $user->load(['registrations.event']);

        return response()->json([
            'message' => 'User profile retrieved successfully',
            'user' => $this->formatUser($user, true)
        ]);
    }

    /**
     * Saját profil módosítása
     */
    public function updateMe(Request $request)
    {
        $user = $request->user();

        try {
            $validated = $request->validate([
                'name' => 'sometimes|required|string|max:255',
                'phone' => 'nullable|string|max:20',
                'password' => 'nullable|string|min:6|confirmed',
            ]);
        } catch (ValidationException $e) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        }

        if (isset($validated['password'])) {
            $validated['password'] = Hash::make($validated['password']);
        }

        $user->update($validated);

        return response()->json([
            'message' => 'Profile updated successfully',
            'user' => $this->formatUser($user)
        ]);
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        // Admin jogosultság ellenőrzés
        if (!$request->user()->is_admin) {
            return response()->json([
                'message' => 'Unauthorized. Admin access required.'
            ], 403);
        }

        $users = User::with(['registrations.event'])
            ->withCount('registrations')
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json([
            'message' => 'Users retrieved successfully',
            'users' => $users->map(fn($user) => $this->formatUser($user))
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        // Admin jogosultság ellenőrzés
        if (!$request->user()->is_admin) {
            return response()->json([
                'message' => 'Unauthorized. Admin access required.'
            ], 403);
        }

        try {
            $validated = $request->validate([
                'name' => 'required|string|max:255',
                'email' => 'required|email|unique:users,email',
                'password' => 'required|string|min:6|confirmed',
                'phone' => 'nullable|string|max:20',
                'is_admin' => 'sometimes|boolean',
            ]);
        } catch (ValidationException $e) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        }

        $validated['password'] = Hash::make($validated['password']);

        $user = User::create($validated);

        return response()->json([
            'message' => 'User created successfully',
            'user' => $this->formatUser($user)
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Request $request, $id)
    {
        // Admin jogosultság ellenőrzés vagy saját profil
        if (!$request->user()->is_admin && $request->user()->id != $id) {
            return response()->json([
                'message' => 'Unauthorized. You can only view your own profile.'
            ], 403);
        }

        $user = User::with(['registrations.event'])->withCount('registrations')->find($id);

        if (!$user) {
            return response()->json([
                'message' => 'User not found'
            ], 404);
        }

        return response()->json([
            'message' => 'User retrieved successfully',
            'user' => $this->formatUser($user, true)
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        // Admin jogosultság ellenőrzés
        if (!$request->user()->is_admin) {
            return response()->json([
                'message' => 'Unauthorized. Admin access required.'
            ], 403);
        }

        $user = User::find($id);

        if (!$user) {
            return response()->json([
                'message' => 'User not found'
            ], 404);
        }

        try {
            $validated = $request->validate([
                'name' => 'sometimes|required|string|max:255',
                'email' => 'sometimes|required|email|unique:users,email,' . $id,
                'password' => 'nullable|string|min:6|confirmed',
                'phone' => 'nullable|string|max:20',
                'is_admin' => 'sometimes|boolean',
            ]);
        } catch (ValidationException $e) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        }

        if (isset($validated['password'])) {
            $validated['password'] = Hash::make($validated['password']);
        }

        $user->update($validated);

        return response()->json([
            'message' => 'User updated successfully',
            'user' => $this->formatUser($user)
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, $id)
    {
        // Admin jogosultság ellenőrzés
        if (!$request->user()->is_admin) {
            return response()->json([
                'message' => 'Unauthorized. Admin access required.'
            ], 403);
        }

        $user = User::find($id);

        if (!$user) {
            return response()->json([
                'message' => 'User not found'
            ], 404);
        }

        // Ne törölje saját magát az admin
        if ($user->id === $request->user()->id) {
            return response()->json([
                'message' => 'You cannot delete your own account'
            ], 422);
        }

        $user->delete(); // Soft delete

        return response()->json([
            'message' => 'User deleted successfully'
        ]);
    }
}
