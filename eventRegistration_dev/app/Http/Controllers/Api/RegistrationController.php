<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Registration;
use App\Models\Event;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Carbon\Carbon;

class RegistrationController extends Controller
{
    /**
     * Felhasználó regisztrálása eseményre
     */
    public function register(Request $request, $eventId)
    {
        $user = $request->user();
        $event = Event::find($eventId);

        // Esemény létezik-e
        if (!$event) {
            return response()->json([
                'message' => 'Event not found'
            ], 404);
        }

        // Múltbeli eseményre nem lehet regisztrálni
        if ($event->date < Carbon::now()) {
            return response()->json([
                'message' => 'Cannot register for past events'
            ], 422);
        }

        // Már regisztrált-e
        $existingRegistration = Registration::where('user_id', $user->id)
            ->where('event_id', $eventId)
            ->first();

        if ($existingRegistration) {
            return response()->json([
                'message' => 'You are already registered for this event',
                'registration' => [
                    'id' => $existingRegistration->id,
                    'status' => $existingRegistration->status,
                    'registered_at' => $existingRegistration->registered_at,
                ]
            ], 422);
        }

        // Van-e még hely
        $currentRegistrations = $event->registrations()->count();
        if ($currentRegistrations >= $event->max_attendees) {
            return response()->json([
                'message' => 'Event is full. No available spots.',
                'max_attendees' => $event->max_attendees,
                'current_registrations' => $currentRegistrations
            ], 422);
        }

        // Regisztráció létrehozása
        $registration = Registration::create([
            'user_id' => $user->id,
            'event_id' => $eventId,
            'status' => 'függőben',
            'registered_at' => Carbon::now(),
        ]);

        return response()->json([
            'message' => 'Successfully registered for event',
            'registration' => [
                'id' => $registration->id,
                'event_id' => $registration->event_id,
                'user_id' => $registration->user_id,
                'status' => $registration->status,
                'registered_at' => $registration->registered_at,
            ],
            'event' => [
                'id' => $event->id,
                'title' => $event->title,
                'date' => $event->date->format('Y-m-d H:i:s'),
                'location' => $event->location,
            ]
        ], 201);
    }

    /**
     * Felhasználó leiratkozása eseményről
     */
    public function unregister(Request $request, $eventId)
    {
        $user = $request->user();
        
        $registration = Registration::where('user_id', $user->id)
            ->where('event_id', $eventId)
            ->first();

        if (!$registration) {
            return response()->json([
                'message' => 'You are not registered for this event'
            ], 404);
        }

        $event = Event::find($eventId);

        // Esemény már megtörtént
        if ($event && $event->date < Carbon::now()) {
            return response()->json([
                'message' => 'Cannot unregister from past events'
            ], 422);
        }

        $registration->delete(); // Soft delete

        return response()->json([
            'message' => 'Successfully unregistered from event'
        ]);
    }

    /**
     * Admin által felhasználó eltávolítása eseményről
     */
    public function adminRemoveUser(Request $request, $eventId, $userId)
    {
        // Admin jogosultság ellenőrzés
        if (!$request->user()->is_admin) {
            return response()->json([
                'message' => 'Unauthorized. Admin access required.'
            ], 403);
        }

        $registration = Registration::where('user_id', $userId)
            ->where('event_id', $eventId)
            ->first();

        if (!$registration) {
            return response()->json([
                'message' => 'Registration not found'
            ], 404);
        }

        $user = User::find($userId);
        $event = Event::find($eventId);

        $registration->delete(); // Soft delete

        return response()->json([
            'message' => 'User removed from event successfully',
            'removed_user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
            ],
            'event' => [
                'id' => $event->id,
                'title' => $event->title,
            ]
        ]);
    }

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $registrations = Registration::with(['user', 'event'])
            ->orderBy('registered_at', 'desc')
            ->get();

        return response()->json([
            'message' => 'Registrations retrieved successfully',
            'registrations' => $registrations->map(function ($registration) {
                return [
                    'id' => $registration->id,
                    'user' => [
                        'id' => $registration->user->id,
                        'name' => $registration->user->name,
                        'email' => $registration->user->email,
                    ],
                    'event' => [
                        'id' => $registration->event->id,
                        'title' => $registration->event->title,
                        'date' => $registration->event->date->format('Y-m-d H:i:s'),
                    ],
                    'status' => $registration->status,
                    'registered_at' => $registration->registered_at,
                ];
            })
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
                'user_id' => 'required|exists:users,id',
                'event_id' => 'required|exists:events,id',
                'status' => 'sometimes|in:függőben,elfogadva,elutasítva',
            ]);
        } catch (ValidationException $e) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        }

        // Duplikáció ellenőrzés
        $existingRegistration = Registration::where('user_id', $validated['user_id'])
            ->where('event_id', $validated['event_id'])
            ->first();

        if ($existingRegistration) {
            return response()->json([
                'message' => 'User is already registered for this event'
            ], 422);
        }

        $registration = Registration::create([
            'user_id' => $validated['user_id'],
            'event_id' => $validated['event_id'],
            'status' => $validated['status'] ?? 'függőben',
            'registered_at' => Carbon::now(),
        ]);

        $registration->load(['user', 'event']);

        return response()->json([
            'message' => 'Registration created successfully',
            'registration' => [
                'id' => $registration->id,
                'user' => [
                    'id' => $registration->user->id,
                    'name' => $registration->user->name,
                ],
                'event' => [
                    'id' => $registration->event->id,
                    'title' => $registration->event->title,
                ],
                'status' => $registration->status,
                'registered_at' => $registration->registered_at,
            ]
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Registration $registration)
    {
        $registration->load(['user', 'event']);

        return response()->json([
            'message' => 'Registration retrieved successfully',
            'registration' => [
                'id' => $registration->id,
                'user' => [
                    'id' => $registration->user->id,
                    'name' => $registration->user->name,
                    'email' => $registration->user->email,
                ],
                'event' => [
                    'id' => $registration->event->id,
                    'title' => $registration->event->title,
                    'date' => $registration->event->date->format('Y-m-d H:i:s'),
                    'location' => $registration->event->location,
                ],
                'status' => $registration->status,
                'registered_at' => $registration->registered_at,
            ]
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Registration $registration)
    {
        // Admin jogosultság ellenőrzés
        if (!$request->user()->is_admin) {
            return response()->json([
                'message' => 'Unauthorized. Admin access required.'
            ], 403);
        }

        try {
            $validated = $request->validate([
                'status' => 'required|in:függőben,elfogadva,elutasítva',
            ]);
        } catch (ValidationException $e) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        }

        $registration->update($validated);
        $registration->load(['user', 'event']);

        return response()->json([
            'message' => 'Registration status updated successfully',
            'registration' => [
                'id' => $registration->id,
                'user' => [
                    'id' => $registration->user->id,
                    'name' => $registration->user->name,
                ],
                'event' => [
                    'id' => $registration->event->id,
                    'title' => $registration->event->title,
                ],
                'status' => $registration->status,
            ]
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Registration $registration)
    {
        $registration->delete(); // Soft delete

        return response()->json([
            'message' => 'Registration deleted successfully'
        ]);
    }
}
