<?php

namespace App\Services\Firebase;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Gets OAuth2 access tokens for Google APIs using a service account.
 *
 * No extra Composer package is needed: the JWT is signed with PHP's openssl
 * extension and exchanged for an access token. Tokens are cached until they
 * are close to expiring.
 */
class GoogleAuth
{
    private const TOKEN_URI = 'https://oauth2.googleapis.com/token';

    private ?array $credentials = null;

    private bool $credentialsLoaded = false;

    public function hasCredentials(): bool
    {
        return $this->credentials() !== null;
    }

    public function projectId(): ?string
    {
        return config('firebase.project_id') ?: ($this->credentials()['project_id'] ?? null);
    }

    public function accessToken(string $scope): string
    {
        $cacheKey = 'google_access_token:' . md5($scope);

        $cached = Cache::get($cacheKey);
        if (is_string($cached) && $cached !== '') {
            return $cached;
        }

        $credentials = $this->credentials();
        if ($credentials === null) {
            throw new RuntimeException('Firebase credentials are not configured.');
        }

        $response = Http::asForm()->timeout(10)->post(self::TOKEN_URI, [
            'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
            'assertion' => $this->buildJwt($credentials, $scope),
        ]);

        $token = $response->json('access_token');

        if (!$response->successful() || !is_string($token) || $token === '') {
            throw new RuntimeException('Could not get a Google access token (HTTP ' . $response->status() . ').');
        }

        // Keep it a bit less than its real lifetime (normally 3600 seconds).
        $ttl = max(60, (int) $response->json('expires_in', 3600) - 300);
        Cache::put($cacheKey, $token, $ttl);

        return $token;
    }

    /**
     * Builds the signed JWT (RS256) that Google asks for in the service account flow.
     */
    public function buildJwt(array $credentials, string $scope, ?int $now = null): string
    {
        $now ??= time();

        $header = ['alg' => 'RS256', 'typ' => 'JWT'];
        $claims = [
            'iss' => $credentials['client_email'],
            'scope' => $scope,
            'aud' => self::TOKEN_URI,
            'iat' => $now,
            'exp' => $now + 3600,
        ];

        $signingInput = $this->base64Url(json_encode($header)) . '.' . $this->base64Url(json_encode($claims));

        $signature = '';
        if (!openssl_sign($signingInput, $signature, $credentials['private_key'], OPENSSL_ALGO_SHA256)) {
            throw new RuntimeException('Could not sign the Google JWT. Check the private key.');
        }

        return $signingInput . '.' . $this->base64Url($signature);
    }

    private function credentials(): ?array
    {
        if ($this->credentialsLoaded) {
            return $this->credentials;
        }

        $this->credentialsLoaded = true;

        $path = config('firebase.credentials');
        if (!$path) {
            return null;
        }

        if (!$this->isAbsolutePath($path)) {
            $path = base_path($path);
        }

        if (!is_file($path) || !is_readable($path)) {
            return null;
        }

        $data = json_decode((string) file_get_contents($path), true);

        if (!is_array($data) || empty($data['client_email']) || empty($data['private_key'])) {
            return null;
        }

        return $this->credentials = $data;
    }

    private function isAbsolutePath(string $path): bool
    {
        return str_starts_with($path, '/') || str_starts_with($path, '\\') || preg_match('/^[A-Za-z]:[\\\\\/]/', $path) === 1;
    }

    private function base64Url(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }
}
