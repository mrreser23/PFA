<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Laravel\Socialite\Facades\Socialite;

class AuthController extends Controller
{
    /**
     * Display the login page.
     */
    public function showLogin()
    {
        if (Auth::check()) {
            return $this->redirectBasedOnRole(Auth::user());
        }

        return view('login');
    }

    /**
     * Redirect the user to Keycloak for authentication.
     */
    public function redirectToKeycloak()
    {
        return Socialite::driver('keycloak')->redirect();
    }

    /**
     * Handle the callback from Keycloak after authentication.
     */
    public function handleKeycloakCallback(Request $request)
    {
        try {
            $keycloakUser = Socialite::driver('keycloak')->user();

            // Extract role from the JWT token (realm_access.roles)
            $role = $this->extractRoleFromToken($keycloakUser);

            // Find or create the user in the local database
            $user = User::updateOrCreate(
                ['keycloak_id' => $keycloakUser->getId()],
                [
                    'name' => $keycloakUser->getName() ?? $keycloakUser->getNickname() ?? 'Utilisateur',
                    'email' => $keycloakUser->getEmail(),
                    'role' => $role,
                ]
            );

            Log::info('User authenticated via Keycloak', [
                'user_id' => $user->id,
                'email' => $user->email,
                'role' => $user->role,
                'keycloak_id' => $user->keycloak_id,
            ]);

            // Log the user in
            Auth::login($user, true);

            // Redirect based on role
            return $this->redirectBasedOnRole($user);

        } catch (\Exception $e) {
            Log::error('Keycloak authentication failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return redirect()->route('login')
                ->with('error', 'Échec de l\'authentification. Veuillez réessayer.');
        }
    }

    /**
     * Extract the user's role from the Keycloak JWT token.
     * Looks for roles in realm_access.roles field.
     */
    private function extractRoleFromToken($keycloakUser): string
    {
        $token = $keycloakUser->accessTokenResponseBody;

        // Try to decode the access token to get realm_access.roles
        if (isset($token['access_token'])) {
            try {
                $tokenParts = explode('.', $token['access_token']);
                if (count($tokenParts) === 3) {
                    $payload = json_decode(base64_decode(strtr($tokenParts[1], '-_', '+/')), true);

                    if (isset($payload['realm_access']['roles'])) {
                        $roles = $payload['realm_access']['roles'];

                        // Check for admin role first
                        if (in_array('admin', $roles)) {
                            return 'admin';
                        }

                        // Check for user role
                        if (in_array('user', $roles)) {
                            return 'user';
                        }
                    }
                }
            } catch (\Exception $e) {
                Log::warning('Failed to decode JWT token for role extraction', [
                    'error' => $e->getMessage(),
                ]);
            }
        }

        // Default to 'user' role if no specific role is found
        return 'user';
    }

    /**
     * Redirect user to the appropriate dashboard based on their role.
     */
    private function redirectBasedOnRole(User $user)
    {
        return match ($user->role) {
            'admin' => redirect()->route('admin.dashboard'),
            default => redirect()->route('user.dashboard'),
        };
    }

    /**
     * Log the user out of the application and Keycloak.
     */
    public function logout(Request $request)
    {
        $user = Auth::user();

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        Log::info('User logged out', [
            'user_id' => $user?->id,
            'email' => $user?->email,
        ]);

        // Build Keycloak logout URL
        $baseUrl = config('services.keycloak.base_url');
        $realm = config('services.keycloak.realms');
        $redirectUri = urlencode(config('app.url'));

        $logoutUrl = "{$baseUrl}/realms/{$realm}/protocol/openid-connect/logout?client_id="
            . config('services.keycloak.client_id')
            . "&post_logout_redirect_uri={$redirectUri}";

        return redirect($logoutUrl);
    }
}
