<?php

namespace App\Http\Controllers;

use App\Overleaf\Catalog;
use App\Services\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class ManagerController extends Controller
{
    public function dashboard(Catalog $catalog)
    {
        return view('dashboard', $catalog->dashboard());
    }

    public function users()
    {
        return view('users.index');
    }

    public function user(Request $request, Catalog $catalog, string $id)
    {
        $user = $catalog->user($id);
        abort_unless($user, 404);
        Audit::record('user_view', $id);

        return view('users.show', ['user' => $user] + $catalog->relations($user, max(1, $request->integer('page', 1))));
    }

    public function projects(Request $request, Catalog $catalog)
    {
        return view('projects', ['projects' => $catalog->projects(max(1, $request->integer('page', 1)))]);
    }

    public function audit()
    {
        return view('audit', ['entries' => DB::connection('sqlite')->table('manager_audits')->orderByDesc('id')->paginate(50)]);
    }
}
