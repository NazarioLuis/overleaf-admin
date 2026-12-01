<?php

namespace App\Overleaf;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Reader\IReadFilter;
use PhpOffice\PhpSpreadsheet\Reader\Xls;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;

final class InvitationSpreadsheet
{
    public function __construct(private Reader $db) {}

    public static function isEmailHeader(string $header): bool
    {
        $normalized = preg_replace('/[^a-z0-9]/', '', Str::lower(Str::ascii($header)));

        return in_array($normalized, ['correo', 'email', 'correoelectronico', 'direcciondecorreoelectronico', 'direcciondecorreo', 'direcciondeemail', 'direccionemail', 'emailaddress'], true);
    }

    public function read(UploadedFile $file): array
    {
        $book = null;
        try {
            $extension = strtolower($file->getClientOriginalExtension());
            if (! in_array($extension, ['xlsx', 'xls'], true)) {
                throw new \RuntimeException;
            }
            if ($extension === 'xlsx') {
                $zip = new \ZipArchive;
                if ($zip->open($file->getPathname()) !== true) {
                    throw new \RuntimeException;
                }
                try {
                    $size = 0;
                    for ($i = 0; $i < $zip->numFiles; $i++) {
                        $size += $zip->statIndex($i)['size'];
                    }
                    if ($size > 50 * 1024 * 1024 || $zip->numFiles > 10000) {
                        throw new \RuntimeException;
                    }
                } finally {
                    $zip->close();
                }
            }
            $reader = $extension === 'xlsx' ? new Xlsx : new Xls;
            $info = $reader->listWorksheetInfo($file->getPathname())[0] ?? null;
            if (! $info || $info['totalRows'] > 1001 || $info['totalColumns'] > 50) {
                throw ValidationException::withMessages(['file' => 'La primera hoja admite hasta 1.000 filas de datos y 50 columnas, más la cabecera.']);
            }
            $reader->setReadDataOnly(true)->setLoadSheetsOnly($info['worksheetName']);
            $reader->setReadFilter(new class implements IReadFilter
            {
                public function readCell(string $columnAddress, int $row, string $worksheetName = ''): bool
                {
                    return $row <= 1001 && Coordinate::columnIndexFromString($columnAddress) <= 50;
                }
            });
            $book = $reader->load($file->getPathname());
            $sheet = $book->getSheet(0);
            $column = null;
            for ($c = 1; $c <= $info['totalColumns']; $c++) {
                if (self::isEmailHeader((string) $sheet->getCell([$c, 1])->getValue())) {
                    if ($column !== null) {
                        throw ValidationException::withMessages(['file' => 'Deja una sola columna de correo (Correo, Email o Dirección de correo electrónico).']);
                    }
                    $column = $c;
                }
            }
            if ($column === null) {
                throw ValidationException::withMessages(['file' => 'La primera fila debe incluir una columna Correo, Email o Dirección de correo electrónico.']);
            }
            $rows = [];
            $seen = [];
            for ($r = 2; $r <= $info['totalRows']; $r++) {
                $cell = $sheet->getCell([$column, $r]);
                $email = mb_strtolower(trim((string) $cell->getValue()));
                if ($email === '') {
                    continue;
                }
                $state = strlen($email) <= 254 && filter_var($email, FILTER_VALIDATE_EMAIL) && $cell->getDataType() !== DataType::TYPE_FORMULA ? 'pending' : 'invalid';
                if ($state === 'pending') {
                    $state = isset($seen[$email]) ? 'duplicate' : 'pending';
                    $seen[$email] = true;
                }
                $rows[] = ['row' => $r, 'email' => mb_substr($email, 0, 254), 'state' => $state, 'message' => ''];
            }
        } catch (ValidationException $error) {
            throw $error;
        } catch (\Throwable) {
            throw ValidationException::withMessages(['file' => 'No se pudo leer la planilla. Usa un archivo Excel .xlsx o .xls válido, sin contraseña.']);
        } finally {
            $book?->disconnectWorksheets();
        }
        if (! $rows) {
            throw ValidationException::withMessages(['file' => 'No hay correos en la columna seleccionada.']);
        }
        $existing = $this->registered(array_keys($seen));
        foreach ($rows as &$row) {
            if ($row['state'] === 'pending' && isset($existing[$row['email']])) {
                $row['state'] = 'existing';
            }
        }

        return $rows;
    }

    public function registered(array $emails): array
    {
        $found = [];
        foreach (array_chunk($emails, 200) as $chunk) {
            $users = $this->db->find('users', ['$or' => [['email' => ['$in' => $chunk]], ['emails.email' => ['$in' => $chunk]]]], ['projection' => ['email' => 1, 'emails.email' => 1], 'collation' => ['locale' => 'en', 'strength' => 2]]);
            foreach ($users as $user) {
                foreach ([$user['email'] ?? '', ...array_column($user['emails'] ?? [], 'email')] as $email) {
                    $found[mb_strtolower(trim($email))] = true;
                }
            }
        }

        return $found;
    }
}
