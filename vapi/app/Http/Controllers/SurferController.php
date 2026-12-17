<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class SurferController extends Controller
{
    public function show(Request $request)
    {
        $url = $request->input('url');

        if (empty($url) || !filter_var($url, FILTER_VALIDATE_URL)) {
            return response()->json(["success" => "false", "cause" => "invalidOrMissingUrl"], 400);
        }

        $parsed = parse_url($url);
        $scheme = strtolower($parsed['scheme'] ?? '');
        $host = $parsed['host'] ?? '';

        if ($scheme !== 'https' || empty($host)) {
            return response()->json(["success" => "false", "msg" => "Only HTTPS URLs are allowed"], 403);
        }

        $ip = gethostbyname($host);
        if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            return response()->json(["success" => "false", "msg" => "Access to internal or reserved IPs is blocked"], 403);
        }

        $context = stream_context_create([
            'http' => [
                'follow_location' => 0,
                'timeout' => 5,
            ],
        ]);

        $data = @file_get_contents($url, false, $context);
        if ($data === false) {
            return response()->json(["success" => "false", "msg" => "Failed to fetch external URL"], 502);
        }

        return response()->json(["success" => "true", "data" => base64_encode($data)], 200);
    }
}
