<?php

namespace CbHub\Infrastructure;

/**
 * Reads releases and release assets from the GitHub REST API (version 2022-11-28).
 *
 * The token, when set, is sent to api.github.com only. Asset downloads answer
 * with a redirect to a signed storage URL, which is fetched without the token.
 */
final class GitHubClient
{
    private const API_VERSION = '2022-11-28';
    private const TIMEOUT = 20;

    public function __construct(private readonly ?string $token)
    {
    }

    /** @return array<string,mixed> */
    public function latestRelease(string $repo): array
    {
        $response = wp_remote_get('https://api.github.com/repos/' . $repo . '/releases/latest', [
            'timeout' => self::TIMEOUT,
            'headers' => $this->headers('application/vnd.github+json'),
        ]);
        return $this->decode($this->body($response, $repo));
    }

    /** @return array<string,mixed> */
    public function jsonAsset(string $url): array
    {
        $file = $this->downloadAsset($url);
        try {
            return $this->decode((string) file_get_contents($file));
        } finally {
            wp_delete_file($file);
        }
    }

    /** Downloads an asset to a temporary file and returns its path. */
    public function downloadAsset(string $url): string
    {
        $response = wp_remote_get($url, [
            'timeout' => self::TIMEOUT,
            'redirection' => 0,
            'headers' => $this->headers('application/octet-stream'),
        ]);
        if (is_wp_error($response)) {
            throw new GitHubError($response->get_error_message());
        }
        $status = (int) wp_remote_retrieve_response_code($response);
        $location = (string) wp_remote_retrieve_header($response, 'location');
        if (!in_array($status, [301, 302, 307], true) || !str_starts_with($location, 'https://')) {
            throw new GitHubError($this->statusMessage($status, 'asset'));
        }

        $file = wp_tempnam('cb-hub');
        $download = wp_safe_remote_get($location, ['timeout' => 300, 'stream' => true, 'filename' => $file]);
        if (is_wp_error($download) || (int) wp_remote_retrieve_response_code($download) !== 200) {
            wp_delete_file($file);
            throw new GitHubError('Download of the release asset failed.');
        }
        return $file;
    }

    /** @return array<string,string> */
    private function headers(string $accept): array
    {
        $headers = ['Accept' => $accept, 'X-GitHub-Api-Version' => self::API_VERSION, 'User-Agent' => 'cb-hub'];
        if ($this->token !== null && $this->token !== '') {
            $headers['Authorization'] = 'Bearer ' . $this->token;
        }
        return $headers;
    }

    /** @param array<string,mixed>|\WP_Error $response */
    private function body(array|\WP_Error $response, string $repo): string
    {
        if (is_wp_error($response)) {
            throw new GitHubError($response->get_error_message());
        }
        $status = (int) wp_remote_retrieve_response_code($response);
        if ($status !== 200) {
            throw new GitHubError($this->statusMessage($status, $repo));
        }
        return (string) wp_remote_retrieve_body($response);
    }

    private function statusMessage(int $status, string $what): string
    {
        return match ($status) {
            404 => sprintf('No release found for %s. A private repository needs CB_HUB_GITHUB_TOKEN.', $what),
            401 => 'GitHub refused the token (CB_HUB_GITHUB_TOKEN).',
            403, 429 => 'GitHub refused the request (rate limit or token permissions).',
            default => sprintf('GitHub answered HTTP %d for %s.', $status, $what),
        };
    }

    /** @return array<string,mixed> */
    private function decode(string $json): array
    {
        $data = json_decode($json, true);
        if (!is_array($data)) {
            throw new GitHubError('GitHub sent a response that is not JSON.');
        }
        return $data;
    }
}
