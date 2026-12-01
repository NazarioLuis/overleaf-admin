<?php

namespace App\Overleaf;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

final class GoogleInvitationSpreadsheet
{
    public function __construct(private InvitationSpreadsheet $sheet) {}

    public static function exportUrl(string $link): string
    {
        $parts = parse_url(trim($link));
        if (! is_array($parts) || ($parts['scheme'] ?? '') !== 'https' || ($parts['host'] ?? '') !== 'docs.google.com'
            || isset($parts['user']) || isset($parts['pass']) || isset($parts['port'])
            || ! preg_match('~^/spreadsheets/(?:u/\d+/)?d/([a-zA-Z0-9_-]{10,200})(?:/|$)~D', $parts['path'] ?? '', $matches)) {
            throw ValidationException::withMessages(['google_url' => 'Pega el enlace HTTPS de una planilla de Google Sheets: https://docs.google.com/spreadsheets/d/…']);
        }

        return 'https://docs.google.com/spreadsheets/d/'.$matches[1].'/export?format=xlsx';
    }

    public function read(string $link): array
    {
        // Build the export URL from the ID only; never fetch an arbitrary user-supplied URL.
        $url = self::exportUrl($link);
        $file = tempnam(sys_get_temp_dir(), 'manager-google-');
        if ($file === false) {
            throw ValidationException::withMessages(['google_url' => 'No se pudo preparar la descarga temporal.']);
        }
        try {
            for ($redirect = 0; $redirect < 4; $redirect++) {
                $response = Http::connectTimeout(5)->timeout(20)->withoutRedirecting()->withOptions(['stream' => true])->get($url);
                if (in_array($response->status(), [301, 302, 303, 307, 308], true)) {
                    $next = $response->header('Location');
                    $target = parse_url($next);
                    if (! is_array($target) || ($target['scheme'] ?? '') !== 'https' || isset($target['user']) || isset($target['pass']) || isset($target['port'])
                        || ! (($target['host'] ?? '') === 'docs.google.com' || preg_match('/^doc-[a-z0-9-]+-sheets\.googleusercontent\.com$/D', $target['host'] ?? ''))) {
                        throw new \RuntimeException;
                    }
                    $response->toPsrResponse()->getBody()->close();
                    $url = $next;

                    continue;
                }
                if (! $response->successful() || (int) $response->header('Content-Length') > 5 * 1024 * 1024
                    || str_contains(strtolower($response->header('Content-Type')), 'text/html')) {
                    throw new \RuntimeException;
                }
                $stream = $response->toPsrResponse()->getBody();
                $output = fopen($file, 'wb');
                if ($output === false) {
                    throw new \RuntimeException;
                }
                try {
                    $size = 0;
                    while (! $stream->eof()) {
                        $chunk = $stream->read(8192);
                        $size += strlen($chunk);
                        if ($size > 5 * 1024 * 1024 || fwrite($output, $chunk) !== strlen($chunk)) {
                            throw new \RuntimeException;
                        }
                    }
                } finally {
                    fclose($output);
                    $stream->close();
                }
                try {
                    return $this->sheet->read(new UploadedFile($file, 'google-sheet.xlsx', null, null, true));
                } catch (ValidationException $error) {
                    throw ValidationException::withMessages(['google_url' => 'No se pudo analizar la planilla: '.implode(' ', $error->errors()['file'] ?? ['Revisa su formato y permisos de descarga.'])]);
                }
            }
            throw new \RuntimeException;
        } catch (ValidationException $error) {
            throw $error;
        } catch (\Throwable) {
            throw ValidationException::withMessages(['google_url' => 'No se pudo descargar la planilla. Debe poder leerse y descargarse sin iniciar sesión en Google. Si es privada, descarga un Excel e impórtalo como archivo.']);
        } finally {
            if (isset($response)) {
                $response->toPsrResponse()->getBody()->close();
            }
            @unlink($file);
        }
    }
}
