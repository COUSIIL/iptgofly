<?php

namespace App\Http\Controllers;

use App\Models\Playlist;
use App\Models\AccessLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class PlaylistController extends Controller
{
    public function index(Request $request)
    {
        return $request->user()->playlists;
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'source_url' => 'required|url',
        ]);

        // Security: Prevent SSRF by checking for private IP ranges
        $host = parse_url($validated['source_url'], PHP_URL_HOST);
        if ($this->isPrivateIp($host)) {
            abort(400, 'Invalid URL source (Local IPs not allowed)');
        }

        $playlist = $request->user()->playlists()->create($validated);

        AccessLog::create([
            'user_id' => $request->user()->id,
            'ip_address' => $request->ip(),
            'action' => 'playlist_add',
            'resource' => $playlist->name
        ]);

        return $playlist;
    }

    public function parse(Request $request, Playlist $playlist)
    {
        if ($playlist->user_id !== $request->user()->id) {
            abort(403);
        }

        try {
            // SSRF Check again before fetching
            $host = parse_url($playlist->source_url, PHP_URL_HOST);
            if ($this->isPrivateIp($host)) {
               abort(400, 'Invalid URL source');
            }

            $response = Http::timeout(10)->get($playlist->source_url);
            if ($response->failed()) {
                return response()->json(['error' => 'Could not fetch playlist'], 502);
            }
            $content = $response->body();

            // Basic M3U Parser logic
            // Note: Full XMLTV EPG support would require a separate parser service
            // processing the 'url-tvg' tag often found in the #EXTM3U header.
            $channels = $this->parseM3U($content);

            $playlist->update(['last_synced_at' => now()]);

            return response()->json([
                'playlist' => $playlist,
                'channels' => $channels
            ]);

        } catch (\Exception $e) {
             return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    private function parseM3U($content)
    {
        $lines = explode("\n", $content);
        $channels = [];
        $currentChannel = [];

        foreach ($lines as $line) {
            $line = trim($line);
            if (empty($line)) continue;

            if (str_starts_with($line, '#EXTINF:')) {
                $currentChannel = [];
                if (preg_match('/tvg-logo="([^"]+)"/', $line, $matches)) {
                    $currentChannel['logo'] = $matches[1];
                }
                if (preg_match('/group-title="([^"]+)"/', $line, $matches)) {
                    $currentChannel['group'] = $matches[1];
                }
                // Extract Name (last part after comma)
                $parts = explode(',', $line);
                $currentChannel['name'] = end($parts);

            } elseif (!str_starts_with($line, '#')) {
                if (isset($currentChannel['name'])) {
                    $currentChannel['url'] = $line;
                    $channels[] = $currentChannel;
                    $currentChannel = [];
                }
            }
        }
        return $channels;
    }

    private function isPrivateIp($host) {
        $ip = gethostbyname($host);
        return !filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE);
    }
}
