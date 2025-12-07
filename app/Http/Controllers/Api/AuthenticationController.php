<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Tymon\JWTAuth\Facades\JWTAuth;
use Tymon\JWTAuth\Exceptions\JWTException;

class AuthenticationController extends Controller
{
    /**
     * @group Autenticación
     * 
     * Iniciar sesión de usuario
     * 
     * @bodyParam email string required Email del usuario. Example: usuario@ejemplo.com
     * @bodyParam password string required Contraseña del usuario (mínimo 6 caracteres). Example: password123
     * 
     * @response 200 {
     *   "success": true,
     *   "message": "Login exitoso",
     *   "data": {
     *     "user": {
     *       "id": 1,
     *       "name": "Usuario Ejemplo",
     *       "email": "usuario@ejemplo.com",
     *       "email_verified_at": null,
     *       "created_at": "2024-01-01T00:00:00.000000Z",
     *       "updated_at": "2024-01-01T00:00:00.000000Z"
     *     },
     *     "token": "eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9...",
     *     "token_type": "bearer",
     *     "expires_in": 3600
     *   }
     * }
     * 
     * @response 401 {
     *   "success": false,
     *   "message": "Credenciales inválidas",
     *   "data": null
     * }
     * 
     * @response 422 {
     *   "success": false,
     *   "message": "Error de validación",
     *   "data": {
     *     "email": ["El campo email es obligatorio."],
     *     "password": ["El campo password es obligatorio."]
     *   }
     * }
     */
    public function login(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
            'password' => 'required|string|min:6',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Error de validación',
                'data' => $validator->errors()
            ], 422);
        }

        $credentials = $request->only('email', 'password');

        try {
            if (!$token = JWTAuth::attempt($credentials)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Credenciales inválidas',
                    'data' => null
                ], 401);
            }
        } catch (JWTException $e) {
            return response()->json([
                'success' => false,
                'message' => 'No se pudo crear el token',
                'data' => null
            ], 500);
        }

        $user = Auth::user();

        return response()->json([
            'success' => true,
            'message' => 'Login exitoso',
            'data' => [
                'user' => $user,
                'token' => $token,
                'token_type' => 'bearer',
                'expires_in' => config('jwt.ttl') * 60
            ]
        ], 200);
    }

    /**
     * @group Autenticación
     * 
     * Validar token JWT
     * 
     * Este endpoint permite validar si un token JWT es válido y obtener información del usuario asociado.
     * 
     * @header Authorization Bearer {token} El token JWT a validar
     * 
     * @response 200 {
     *   "success": true,
     *   "message": "Token válido",
     *   "data": {
     *     "user": {
     *       "id": 1,
     *       "name": "Usuario Ejemplo",
     *       "email": "usuario@ejemplo.com",
     *       "email_verified_at": null,
     *       "created_at": "2024-01-01T00:00:00.000000Z",
     *       "updated_at": "2024-01-01T00:00:00.000000Z"
     *     },
     *     "expires_at": 1704067200,
     *     "expires_in": 3600
     *   }
     * }
     * 
     * @response 401 {
     *   "success": false,
     *   "message": "Token no válido",
     *   "data": null
     * }
     * 
     * @response 404 {
     *   "success": false,
     *   "message": "Usuario no encontrado",
     *   "data": null
     * }
     */
    public function validateToken(Request $request)
    {
        try {
            $user = JWTAuth::parseToken()->authenticate();
            
            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'Usuario no encontrado',
                    'data' => null
                ], 404);
            }

            $payload = JWTAuth::getPayload();
            $expiresAt = $payload->get('exp');
            $expiresIn = $expiresAt - time();

            return response()->json([
                'success' => true,
                'message' => 'Token válido',
                'data' => []
            ], 200);
        } catch (JWTException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Token no válido',
                'data' => null
            ], 401);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al validar el token',
                'data' => null
            ], 500);
        }
    }

    /**
     * @group Autenticación
     * 
     * Registrar nuevo usuario
     * 
     * @bodyParam name string required Nombre completo del usuario. Example: Juan Pérez
     * @bodyParam email string required Email del usuario (debe ser único). Example: juan@ejemplo.com
     * @bodyParam password string required Contraseña del usuario (mínimo 6 caracteres). Example: password123
     * @bodyParam password_confirmation string required Confirmación de la contraseña. Example: password123
     * 
     * @response 201 {
     *   "success": true,
     *   "message": "Usuario registrado exitosamente",
     *   "data": {
     *     "user": {
     *       "id": 2,
     *       "name": "Juan Pérez",
     *       "email": "juan@ejemplo.com",
     *       "email_verified_at": null,
     *       "created_at": "2025-01-18T12:00:00.000000Z",
     *       "updated_at": "2025-01-18T12:00:00.000000Z"
     *     },
     *     "token": "eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9...",
     *     "token_type": "bearer",
     *     "expires_in": 3600
     *   }
     * }
     * 
     * @response 422 {
     *   "success": false,
     *   "message": "Error de validación",
     *   "data": {
     *     "name": ["El campo name es obligatorio."],
     *     "email": ["El campo email es obligatorio.", "El email ya ha sido registrado."],
     *     "password": ["El campo password es obligatorio.", "La confirmación de password no coincide."]
     *   }
     * }
     * 
     * @response 500 {
     *   "success": false,
     *   "message": "Error interno del servidor",
     *   "data": null
     * }
     */
    public function register(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:6|confirmed',
        ], [
            'name.required' => 'El campo nombre es obligatorio.',
            'name.max' => 'El nombre no puede tener más de 255 caracteres.',
            'email.required' => 'El campo email es obligatorio.',
            'email.email' => 'El email debe tener un formato válido.',
            'email.unique' => 'El email ya ha sido registrado.',
            'password.required' => 'El campo contraseña es obligatorio.',
            'password.min' => 'La contraseña debe tener al menos 6 caracteres.',
            'password.confirmed' => 'La confirmación de contraseña no coincide.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Error de validación',
                'data' => $validator->errors()
            ], 422);
        }

        try {
            $user = User::create([
                'name' => $request->name,
                'email' => $request->email,
                'password' => Hash::make($request->password),
            ]);

            $token = JWTAuth::fromUser($user);

            return response()->json([
                'success' => true,
                'message' => 'Usuario registrado exitosamente',
                'data' => [
                    'user' => $user,
                    'token' => $token,
                    'token_type' => 'bearer',
                    'expires_in' => config('jwt.ttl') * 60
                ]
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error interno del servidor',
                'data' => null,
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * @group Autenticación
     * 
     * Cerrar sesión de usuario
     * 
     * @authenticated
     * 
     * @response 200 {
     *   "success": true,
     *   "message": "Logout exitoso",
     *   "data": null
     * }
     * 
     * @response 401 {
     *   "success": false,
     *   "message": "Token no válido",
     *   "data": null
     * }
     */
    public function logout()
    {
        try {
            JWTAuth::invalidate(JWTAuth::getToken());
            
            return response()->json([
                'success' => true,
                'message' => 'Logout exitoso',
                'data' => null
            ], 200);
        } catch (JWTException $e) {
            return response()->json([
                'success' => false,
                'message' => 'No se pudo cerrar la sesión',
                'data' => null
            ], 500);
        }
    }

    /**
     * @group Autenticación
     * 
     * Obtener información del usuario autenticado
     * 
     * @authenticated
     * 
     * @response 200 {
     *   "success": true,
     *   "message": "Usuario obtenido exitosamente",
     *   "data": {
     *     "user": {
     *       "id": 1,
     *       "name": "Usuario Ejemplo",
     *       "email": "usuario@ejemplo.com",
     *       "email_verified_at": null,
     *       "created_at": "2024-01-01T00:00:00.000000Z",
     *       "updated_at": "2024-01-01T00:00:00.000000Z"
     *     }
     *   }
     * }
     * 
     * @response 401 {
     *   "success": false,
     *   "message": "Token no válido",
     *   "data": null
     * }
     */
    public function me()
    {
        try {
            $user = JWTAuth::parseToken()->authenticate();
            
            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'Usuario no encontrado',
                    'data' => null
                ], 404);
            }

            return response()->json([
                'success' => true,
                'message' => 'Usuario obtenido exitosamente',
                'data' => [
                    'user' => $user
                ]
            ], 200);
        } catch (JWTException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Token no válido',
                'data' => null
            ], 401);
        }
    }

    /**
     * @group Autenticación
     * 
     * Renovar token JWT
     * 
     * @authenticated
     * 
     * @response 200 {
     *   "success": true,
     *   "message": "Token renovado exitosamente",
     *   "data": {
     *     "token": "eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9...",
     *     "token_type": "bearer",
     *     "expires_in": 3600
     *   }
     * }
     * 
     * @response 401 {
     *   "success": false,
     *   "message": "Token no válido",
     *   "data": null
     * }
     */
    public function refresh()
    {
        try {
            $token = JWTAuth::refresh(JWTAuth::getToken());
            
            return response()->json([
                'success' => true,
                'message' => 'Token renovado exitosamente',
                'data' => [
                    'token' => $token,
                    'token_type' => 'bearer',
                    'expires_in' => config('jwt.ttl') * 60
                ]
            ], 200);
        } catch (JWTException $e) {
            return response()->json([
                'success' => false,
                'message' => 'No se pudo renovar el token',
                'data' => null
            ], 401);
        }
    }
}
