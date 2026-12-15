<?php
/**
 * AuthController
 * Thin HTTP orchestrator for authentication: registration, login, logout, and session verification.
 * Delegates persistence to UserRepositoryInterface and validation to Validator middleware.
 */

require_once __DIR__ . '/../repositories/UserRepository.php';
require_once __DIR__ . '/../middlewares/AuthMiddleware.php';
require_once __DIR__ . '/../middlewares/Validator.php';
require_once __DIR__ . '/../config/Response.php';

class AuthController
{
    private UserRepositoryInterface $userRepository;

    public function __construct(?UserRepositoryInterface $userRepository = null)
    {
        $this->userRepository = $userRepository ?? new UserRepository();
    }

    /**
     * User Registration
     * POST /api/auth/register.php
     */
    public function register(): void
    {
        $input = $this->getJsonInput();

        $validator = Validator::make($input, [
            'full_name' => 'required|min:3',
            'email'     => 'required|email',
            'password'  => 'required|min:8'
        ]);

        if ($validator->fails()) {
            Response::error('Validation failed. Please correct the specified fields.', 422, $validator->errors());
        }

        $validated = $validator->validated();
        $fullName = (string) $validated['full_name'];
        $email = (string) $validated['email'];
        $password = (string) $input['password'];

        if ($this->userRepository->emailExists($email)) {
            Response::error('The provided email is already registered.', 409);
        }

        $passwordHash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);

        try {
            $userId = $this->userRepository->create($fullName, $email, $passwordHash, 2);

            AuthMiddleware::initSession();
            if (session_status() === PHP_SESSION_ACTIVE) {
                session_regenerate_id(true);
            }

            $_SESSION['user_id'] = $userId;
            $_SESSION['role_id'] = 2;
            $_SESSION['role_name'] = 'user';
            $_SESSION['full_name'] = $fullName;
            $_SESSION['email'] = $email;

            $userDto = new User(
                userId: $userId,
                roleId: 2,
                fullName: $fullName,
                email: $email,
                roleName: 'user'
            );

            Response::success('User registered and authenticated successfully.', [
                'user' => $userDto->toArray(),
            ], 201);
        } catch (ResponseSentException $e) {
            throw $e;
        } catch (Throwable $e) {
            error_log('Registration Error: ' . $e->getMessage());
            Response::error('An unexpected server error occurred during registration.', 500);
        }
    }

    /**
     * User Login
     * POST /api/auth/login.php
     */
    public function login(): void
    {
        $input = $this->getJsonInput();

        $validator = Validator::make($input, [
            'email'    => 'required|email',
            'password' => 'required'
        ]);

        if ($validator->fails()) {
            Response::error('Email and password are required.', 400, $validator->errors());
        }

        $validated = $validator->validated();
        $email = (string) $validated['email'];
        $password = (string) $input['password'];

        $user = $this->userRepository->findByEmail($email);

        if (!$user || $user->passwordHash === null || !password_verify($password, $user->passwordHash)) {
            Response::error('Invalid email or password.', 401);
        }

        AuthMiddleware::initSession();
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }

        $_SESSION['user_id'] = $user->userId;
        $_SESSION['role_id'] = $user->roleId;
        $_SESSION['role_name'] = $user->roleName;
        $_SESSION['full_name'] = $user->fullName;
        $_SESSION['email'] = $user->email;

        Response::success('Login successful.', [
            'user' => $user->toArray(),
        ], 200);
    }

    /**
     * User Logout
     * POST /api/auth/logout.php
     */
    public function logout(): void
    {
        $this->clearSession();

        Response::success('Logout successful.', null, 200);
    }

    /**
     * Current Authenticated User Info
     * GET /api/auth/me.php
     */
    public function me(): void
    {
        $sessionUser = AuthMiddleware::getCurrentUser();

        if (!$sessionUser) {
            Response::error('Unauthorized. No active session found.', 401);
        }

        $freshUser = $this->userRepository->findById($sessionUser['user_id']);

        if (!$freshUser) {
            $this->clearSession();
            Response::error('User account no longer exists.', 401);
        }

        Response::success('Active session retrieved.', [
            'user' => $freshUser->toArray(),
        ], 200);
    }

    /**
     * Clears PHP session state and expires the session cookie with matching attributes.
     */
    private function clearSession(): void
    {
        AuthMiddleware::initSession();

        $_SESSION = [];

        if (ini_get('session.use_cookies') && !headers_sent()) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires'  => time() - 42000,
                'path'     => $params['path'] ?? '/',
                'domain'   => $params['domain'] ?? '',
                'secure'   => (bool) ($params['secure'] ?? false),
                'httponly' => (bool) ($params['httponly'] ?? true),
                'samesite' => $params['samesite'] ?? 'Lax',
            ]);
        }

        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
    }

    /**
     * Helper to retrieve and parse JSON request payload.
     */
    private function getJsonInput(): array
    {
        $raw = Response::readRawInput();
        if (empty($raw)) {
            return [];
        }

        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : [];
    }
}
