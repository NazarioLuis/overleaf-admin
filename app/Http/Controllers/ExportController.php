<?php

namespace App\Http\Controllers;

use App\Http\Requests\UserFilters;
use App\Overleaf\Catalog;
use App\Services\Audit;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

final class ExportController extends Controller
{
    private const HEADERS = ['ID', 'Nombre', 'Correo', 'Administrador', 'Estado', 'Registro', 'Último acceso', 'Última actividad'];

    public static function safeCsv(string $value): string
    {
        return preg_match('/^[\s\x00-\x1F]*[=+@\-]/u', $value) ? "'".$value : $value;
    }

    private function row(array $user): array
    {
        $state = ! empty($user['_deleted']) ? 'Eliminado' : (! empty($user['suspended']) ? 'Suspendido' : (! empty($user['holdingAccount']) ? 'Cuenta de espera' : 'Activo'));

        return [(string) $user['_id'], trim(($user['first_name'] ?? '').' '.($user['last_name'] ?? '')), $user['email'] ?? '', ! empty($user['isAdmin']) ? 'Sí' : 'No', $state, Catalog::date($user['signUpDate'] ?? null), Catalog::date($user['lastLoggedIn'] ?? null), Catalog::date($user['lastActive'] ?? null)];
    }

    public function __invoke(UserFilters $request, Catalog $catalog, string $format)
    {
        $filters = $request->validated();
        Audit::record('export_users_'.$format);
        if ($format === 'csv') {
            return response()->streamDownload(function () use ($catalog, $filters) {
                $stream = fopen('php://output', 'w');
                fwrite($stream, "\xEF\xBB\xBF");
                fputcsv($stream, self::HEADERS, ';', '"', '');
                foreach ($catalog->exportUsers($filters) as $user) {
                    fputcsv($stream, array_map(self::safeCsv(...), $this->row($user)), ';', '"', '');
                }
                fclose($stream);
            }, 'usuarios.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
        }
        // Bound Excel memory before constructing cells. CSV streams larger datasets.
        $book = new Spreadsheet;
        $sheet = $book->getActiveSheet();
        $sheet->fromArray(self::HEADERS);
        $index = 2;
        foreach ($catalog->exportUsers($filters) as $user) {
            abort_if($index > 10001, 422, 'Excel admite hasta 10.000 usuarios por exportación. Use filtros o CSV.');
            foreach ($this->row($user) as $column => $value) {
                $sheet->setCellValueExplicit([$column + 1, $index], $value, DataType::TYPE_STRING);
            }
            $index++;
        }
        $sheet->freezePane('A2');
        $sheet->setAutoFilter('A1:H'.($index - 1));

        return response()->streamDownload(function () use ($book) {
            (new Xlsx($book))->save('php://output');
            $book->disconnectWorksheets();
        }, 'usuarios.xlsx', ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }
}
