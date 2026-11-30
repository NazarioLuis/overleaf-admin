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
        $filters = $request->validate(['user' => 'nullable|string|max:254', 'membership' => 'nullable|in:owner,shared,all', 'page' => 'nullable|integer|min:1|max:1000000']);
        $filters['membership'] = $filters['membership'] ?? 'owner';

        $selected = preg_match('/^[a-f0-9]{24}$/iD', $filters['user'] ?? '') ? $catalog->user($filters['user']) : null;

        return view('projects', ['projects' => $catalog->projects((int) ($filters['page'] ?? 1), $filters), 'filters' => $filters, 'userInput' => $selected['email'] ?? ($filters['user'] ?? '')]);
    }

    public function userSuggestions(Request $request, Catalog $catalog)
    {
        $input = $request->validate(['q' => 'nullable|string|max:120']);

        return response()->json(['users' => $catalog->suggestions($input['q'] ?? '')]);
    }

    public function project(Request $request, Catalog $catalog, string $id)
    {
        $pages = $request->validate(['members_page' => 'nullable|integer|min:1|max:1000000', 'invites_page' => 'nullable|integer|min:1|max:1000000', 'audit_page' => 'nullable|integer|min:1|max:1000000']);
        $data = $catalog->projectDetails($id, array_filter($pages, fn ($value) => $value !== null));
        abort_unless($data, 404);
        Audit::record('project_view', $id);

        return view('projects.show', $data);
    }

    public function audit()
    {
        return view('audit', ['entries' => DB::connection('sqlite')->table('manager_audits')->orderByDesc('id')->paginate(50)]);
    }
}
