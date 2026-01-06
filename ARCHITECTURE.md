# Architecture & Design - Secure IPTV Platform

## 1. System Overview

This platform is a **Bring Your Own Subscription (BYOS)** IPTV web player. It does not host content. It acts as a secure client for users to consume their legally obtained M3U playlists.

### Core Components
1.  **Frontend (Nuxt 3)**: A responsive SPA/SSR application. Handles user interface, video playback (HLS.js), and playlist management.
2.  **Backend (Laravel API)**: REST API. Handles authentication, playlist parsing (M3U), access logging, and security policies.
3.  **Database (MySQL)**: Stores user credentials, playlist metadata (URLs), and security logs.

## 2. Database Schema

### `users`
| Column | Type | Notes |
| :--- | :--- | :--- |
| `id` | BIGINT (PK) | |
| `email` | VARCHAR | Unique, Indexed |
| `password` | VARCHAR | Hashed (Bcrypt/Argon2) |
| `role` | ENUM | 'admin', 'user' |
| `is_active` | BOOLEAN | Account suspension switch |
| `created_at` | TIMESTAMP | |

### `playlists`
| Column | Type | Notes |
| :--- | :--- | :--- |
| `id` | BIGINT (PK) | |
| `user_id` | BIGINT (FK) | Owner of the subscription |
| `name` | VARCHAR | e.g., "My Living Room Provider" |
| `source_url` | TEXT | URL to the M3U file (User provided) |
| `credentials` | JSON | Encrypted. (Optional: username/password for M3U auth) |
| `last_synced` | TIMESTAMP | |

### `access_logs`
| Column | Type | Notes |
| :--- | :--- | :--- |
| `id` | BIGINT (PK) | |
| `user_id` | BIGINT (FK) | Who accessed |
| `ip_address` | VARCHAR | User IP |
| `action` | VARCHAR | 'login', 'stream_start', 'playlist_sync' |
| `resource` | TEXT | Details (Channel Name, etc.) |
| `created_at` | TIMESTAMP | |

## 3. API Endpoints

### Authentication
- `POST /api/auth/login`: Returns JWT + Refresh Token.
- `POST /api/auth/logout`: Revokes token.
- `GET /api/auth/user`: Get current user info.

### Playlist Management
- `GET /api/playlists`: List user's playlists.
- `POST /api/playlists`: Add a new M3U source (URL validation required).
- `POST /api/playlists/{id}/sync`: Force refresh of the M3U parsing.
- `GET /api/playlists/{id}/channels`: Get parsed channels (JSON) for frontend.

### EPG (Electronic Program Guide)
- *Note:* This architecture supports EPG via XMLTV. The parser logic (located in `PlaylistController` for M3U) would need to be extended or a dedicated service added to fetch and parse the XMLTV link usually found in the `#EXTM3U` header. For this version, we focus on stream functionality.

### Admin
- `GET /api/admin/users`: List users.
- `POST /api/admin/users/{id}/suspend`: Deactivate account.
- `GET /api/admin/logs`: specific audit logs.

## 4. Security & Compliance Strategy

### A. Legality
- **No Hosted Content**: The server never stores video files.
- **User Ownership**: Users must provide their own M3U link.
- **Terms of Service**: Mandatory acceptance that they hold rights to the stream.

### B. Stream Protection
- **No Proxying (Default)**: To save bandwidth and legal liability, the backend parses the M3U and provides the direct stream URL to the frontend.
- **Referrer Checks**: The frontend player sends strict headers.
- **Hotlink Protection**: If the provider supports it, we append user-specific tokens.

### C. Application Security
- **Rate Limiting**: 60 requests/min per API route.
- **Input Validation**: Strict validation on M3U URLs (must be http/https, valid structure).
- **Audit Logging**: Every stream start event is logged to `access_logs` to detect account sharing (e.g., simultaneous IPs).

## 5. Technology Stack
- **Frontend**: Nuxt 3, TailwindCSS, Pinia (Store), Hls.js
- **Backend**: Laravel 10+, Sanctum (Auth), Guzzle (HTTP Client for M3U)
