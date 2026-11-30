<?php

namespace App\Http\Controllers;

use App\Overleaf\AdministrationFailure;
use App\Overleaf\ProjectDeletion;
use App\Overleaf\Reader;
use App\Services\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Validation\ValidationException;
use MongoDB\BSON\ObjectId;

final class ProjectDeletionController extends Controller
{
    private function project(Reader $reader, string $id): array
    {
        $project = $reader->one('projects', ['_id' => new ObjectId($id)], ['projection' => ['name' => 1, 'owner_ref' => 1]]);
        abort_unless($project, 404);

        return $project;
    }

    public function confirm(Reader $reader, ProjectDeletion $deletion, string $id)
    {
        abort_unless($deletion->enabled(), 403, 'El Manager está en modo de solo lectura.');
        $project = $this->project($reader, $id);
        $owner = isset($project['owner_ref']) ? $reader->one('users', ['_id' => $project['owner_ref']], ['projection' => ['email' => 1]]) : null;
        $confirmation = Crypt::encryptString(json_encode([
            'id' => (string) $project['_id'], 'owner' => (string) ($project['owner_ref'] ?? ''),
            'name' => $project['name'] ?? '', 'admin' => Auth::id(), 'expires' => now()->addMinutes(10)->timestamp,
        ], JSON_THROW_ON_ERROR));

        return view('projects.delete', compact('project', 'owner', 'confirmation'));
    }

    public function destroy(Request $request, Reader $reader, ProjectDeletion $deletion, string $id)
    {
        abort_unless($deletion->enabled(), 403, 'El Manager está en modo de solo lectura.');
        $input = $request->validate(['confirmation' => 'required|string|max:4096', 'project_id' => 'required|string|size:24']);
        $project = $this->project($reader, $id);
        try {
            $snapshot = json_decode(Crypt::decryptString($input['confirmation']), true, flags: JSON_THROW_ON_ERROR);
        } catch (\Throwable) {
            throw ValidationException::withMessages(['project_id' => 'Confirmación inválida. Vuelve a abrir la página de eliminación.']);
        }
        if (! (is_array($snapshot) && ($snapshot['id'] ?? null) === (string) $project['_id']
            && $input['project_id'] === (string) $project['_id'] && ($snapshot['admin'] ?? null) === Auth::id()
            && ($snapshot['expires'] ?? 0) > now()->timestamp
            && ($snapshot['owner'] ?? null) === (string) ($project['owner_ref'] ?? '')
            && ($snapshot['name'] ?? null) === ($project['name'] ?? ''))) {
            throw ValidationException::withMessages(['project_id' => 'El ID no coincide, el proyecto cambió o la confirmación caducó. Vuelve a revisar sus datos.']);
        }
        try {
            $valid = Auth::getProvider()->retrieveById(Auth::id()) !== null;
        } catch (\Throwable) {
            abort(503);
        }
        if (! $valid) {
            Audit::record('project_delete_authorization_rejected', (string) $project['_id']);
            abort(403, 'Tu cuenta ya no tiene permisos administrativos.');
        }
        $lock = Cache::lock('project-delete:'.$project['_id'], 210);
        if (! $lock->get()) {
            return back()->withErrors(['project_id' => 'Ya hay una eliminación en curso para este proyecto.']);
        }
        try {
            Audit::record('project_delete_requested', (string) $project['_id']);
            try {
                $deletion->delete((string) $project['_id'], Auth::id(), (string) ($project['owner_ref'] ?? ''), $project['name'] ?? '');
            } catch (\Throwable $error) {
                Audit::record('project_delete_unconfirmed', (string) $project['_id']);

                return back()->withErrors(['project_id' => $error instanceof AdministrationFailure ? $error->getMessage() : 'Overleaf no confirmó la eliminación. Revisa la conexión SSH y el estado del proyecto antes de reintentar.']);
            }
            Audit::record('project_deleted', (string) $project['_id']);

            return redirect()->route('projects')->with('status', 'Overleaf confirmó la eliminación del proyecto.');
        } finally {
            $lock->release();
        }
    }
}
