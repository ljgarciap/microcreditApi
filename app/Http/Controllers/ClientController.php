<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Client;
use Illuminate\Validation\Rule;

class ClientController extends Controller
{
    public function index()
    {
        return Client::all();
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'address' => 'required|string|max:255',
            'phone' => 'required|string|max:20',
            'dni' => 'required|string|unique:clients',
            'assigned_user_id' => 'nullable|exists:users,id', // Optional for admin, auto-set for collector
        ]);

        $user = $request->user();

        // Logic for assignment
        if ($user->role === 'collector') {
            // Collector automatically assigned
            $validated['assigned_user_id'] = $user->id;
        } elseif ($user->role === 'admin') {
            // Admin can assign, or defaults to null (or self?)
            // If provided, use it. If not, maybe null?
            // "el cliente lo puede crear un cobrador... en cuyo caso queda asociado a este"
            // "puede crearlo un administrador en cuyo caso debepoder asignar un cobrador"
            // Let's enforce that if admin, they CAN provide it.
            if (!isset($validated['assigned_user_id'])) {
                // Should we require it? Or maybe assign to null/admin?
                // For now, let's leave it nullable if admin doesn't specify.
            }
        }

        $client = Client::create($validated);

        return response()->json($client, 201);
    }

    public function show(Client $client)
    {
        return $client;
    }

    public function update(Request $request, Client $client)
    {
        $validated = $request->validate([
            'name' => 'string|max:255',
            'address' => 'string|max:255',
            'phone' => 'string|max:20',
            'dni' => ['string', Rule::unique('clients')->ignore($client->id)],
        ]);

        $client->update($validated);

        return $client;
    }

    public function destroy(Client $client)
    {
        $client->delete();
        return response()->noContent();
    }
}
