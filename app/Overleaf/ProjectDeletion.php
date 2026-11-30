<?php

namespace App\Overleaf;

use DOMDocument;
use DOMXPath;
use GuzzleHttp\Cookie\CookieJar;
use Illuminate\Support\Facades\Http;
use RuntimeException;

final class ProjectDeletion
{
    public function enabled(): bool
    {
        return config('overleaf.read_only') === false && app(AdminPolicy::class)->configured();
    }

    private function csrf(string $html): string
    {
        $document = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        try {
            $document->loadHTML($html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
            $xpath = new DOMXPath($document);
            $nodes = $xpath->query('//meta[@name="ol-csrfToken"]/@content | //input[@name="_csrf"]/@value');
            foreach ($nodes as $node) {
                $value = $node->nodeValue;
                $decoded = json_decode($value, true);
                $token = is_string($decoded) ? $decoded : $value;
                if ($token !== '' && strlen($token) <= 1024 && ! preg_match('/[\x00-\x1f]/', $token)) {
                    return $token;
                }
            }
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
        throw new RuntimeException('No se pudo verificar el formulario de Overleaf.');
    }

    public function delete(string $projectId, string $email, #[\SensitiveParameter] string $password): void
    {
        if (! $this->enabled() || ! preg_match('/^[a-f0-9]{24}$/D', $projectId)) {
            throw new RuntimeException('Eliminación no habilitada.');
        }
        $base = rtrim((string) config('overleaf.base_url'), '/');
        $url = parse_url($base);
        if (! filter_var($base, FILTER_VALIDATE_URL) || ($url['scheme'] ?? '') !== 'https' || isset($url['user']) || isset($url['pass']) || isset($url['query']) || isset($url['fragment'])) {
            throw new RuntimeException('OVERLEAF_BASE_URL debe ser una URL HTTPS sin credenciales.');
        }

        // An isolated cookie jar lives only for this operation. No stored passwords,
        // shared browser session, automatic redirects or retries on DELETE.
        $cookies = new CookieJar;
        $client = fn () => Http::connectTimeout(5)->timeout(15)->withoutRedirecting()
            ->withOptions(['cookies' => $cookies])->acceptJson();
        $authenticated = false;
        $token = null;
        try {
            $loginPage = $client()->accept('text/html')->get($base.'/login');
            if ($loginPage->status() !== 200) {
                throw new RuntimeException('Acceso de Overleaf no disponible.');
            }
            $token = $this->csrf($loginPage->body());
            $login = $client()->asForm()->post($base.'/login', ['email' => $email, 'password' => $password, '_csrf' => $token]);
            if ($login->status() !== 200 || $login->json('redir') !== '/project') {
                throw new RuntimeException('Overleaf no autorizó el acceso local.');
            }
            $authenticated = true;
            $projectPage = $client()->accept('text/html')->get($base.'/project');
            if ($projectPage->status() !== 200) {
                throw new RuntimeException('Overleaf requiere controles adicionales.');
            }
            $token = $this->csrf($projectPage->body());
            $response = $client()->timeout(60)->withHeaders(['X-CSRF-Token' => $token])
                ->delete($base.'/Project/'.$projectId, ['_csrf' => $token]);
            // Native endpoint returns 200. A login redirect or a 200 HTML page is
            // never accepted as deletion confirmation.
            if ($response->status() !== 200 || trim($response->body()) !== 'OK') {
                throw new RuntimeException('No se pudo confirmar la eliminación en Overleaf.');
            }
        } finally {
            if ($authenticated && $token !== null) {
                try {
                    $client()->asForm()->post($base.'/logout', ['_csrf' => $token]);
                } catch (\Throwable) {
                }
            }
            $cookies->clear();
        }
    }
}
