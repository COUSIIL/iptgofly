# Security & Compliance Configuration

## 1. CORS & Rate Limiting (Backend)

In `backend/app/Http/Kernel.php`, ensure the `ThrottleRequests` middleware is applied to API routes.

```php
// backend/app/Http/Kernel.php
protected $middlewareGroups = [
    'api' => [
        \Laravel\Sanctum\Http\Middleware\EnsureFrontendRequestsAreStateful::class,
        'throttle:60,1', // Limit to 60 requests per minute
        \Illuminate\Routing\Middleware\SubstituteBindings::class,
    ],
];
```

## 2. Input Validation

All user inputs regarding playlist URLs are validated. We strictly reject non-HTTP/HTTPS schemes.

## 3. Logging & Auditing

The `AccessLog` model tracks every:
1. Login attempt
2. Playlist addition
3. Stream access (via the proxy or UI interaction events)

This ensures that if an account is compromised or shared publicly, usage patterns (multiple IPs) can be detected.

## 4. Legal Compliance Disclaimer

This application **DOES NOT** come with any content.
- Users **MUST** provide their own M3U playlist.
- The system verifies that the playlist is reachable but does not verify the copyright status of the content within the playlist itself (as it is user-provided).
- **Abuse Prevention**: The admin panel allows suspending users who show irregular patterns (e.g., 100 logins from different countries in an hour).

## 5. Deployment Instructions

### Backend
1. `cd backend`
2. `composer install`
3. `cp .env.example .env` (Configure DB)
4. `php artisan key:generate`
5. `php artisan migrate`
6. `php artisan serve`

### Frontend
1. `cd frontend`
2. `npm install`
3. `npm run dev`
