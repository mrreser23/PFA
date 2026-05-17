<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class AdminController extends Controller
{
    /**
     * Display the admin dashboard with all users.
     */
    public function dashboard()
    {
        $users = User::orderBy('created_at', 'desc')->paginate(15);
        $totalUsers = User::count();
        $totalAdmins = User::where('role', 'admin')->count();
        $totalRegularUsers = User::where('role', 'user')->count();

        return view('admin.dashboard', compact('users', 'totalUsers', 'totalAdmins', 'totalRegularUsers'));
    }

    /**
     * Show form to create a new user (manual creation).
     */
    public function createUser()
    {
        return view('admin.create-user');
    }

    /**
     * Store a new user.
     */
    public function storeUser(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'role' => 'required|in:admin,user',
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => $validated['role'],
            'keycloak_id' => 'manual_' . uniqid(),
        ]);

        Log::info('Admin created a new user', [
            'admin_id' => auth()->id(),
            'created_user_id' => $user->id,
            'email' => $user->email,
            'role' => $user->role,
        ]);

        return redirect()->route('admin.dashboard')
            ->with('success', "Utilisateur {$user->name} créé avec succès.");
    }

    /**
     * Show form to edit a user.
     */
    public function editUser(User $user)
    {
        return view('admin.edit-user', compact('user'));
    }

    /**
     * Update a user.
     */
    public function updateUser(Request $request, User $user)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email,' . $user->id,
            'role' => 'required|in:admin,user',
        ]);

        $user->update($validated);

        Log::info('Admin updated a user', [
            'admin_id' => auth()->id(),
            'updated_user_id' => $user->id,
            'changes' => $validated,
        ]);

        return redirect()->route('admin.dashboard')
            ->with('success', "Utilisateur {$user->name} mis à jour.");
    }

    /**
     * Delete a user.
     */
    public function deleteUser(User $user)
    {
        // Prevent self-deletion
        if ($user->id === auth()->id()) {
            return redirect()->route('admin.dashboard')
                ->with('error', 'Vous ne pouvez pas supprimer votre propre compte.');
        }

        $name = $user->name;
        $user->delete();

        Log::info('Admin deleted a user', [
            'admin_id' => auth()->id(),
            'deleted_user_name' => $name,
        ]);

        return redirect()->route('admin.dashboard')
            ->with('success', "Utilisateur {$name} supprimé.");
    }
}
