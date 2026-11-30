<?php

namespace App\Livewire;

use App\Http\Requests\UserFilters;
use App\Overleaf\Catalog;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

final class UsersTable extends Component
{
    use WithPagination;

    #[Url]
    public string $search = '';

    #[Url]
    public string $role = '';

    #[Url]
    public string $state = '';

    #[Url]
    public string $from = '';

    #[Url]
    public string $until = '';

    public function updated($property): void
    {
        $this->resetPage();
    }

    public function render(Catalog $catalog)
    {
        $rules = (new UserFilters)->rules();
        if ($this->from !== '') {
            $rules['until'][] = 'after_or_equal:from';
        }
        $filters = $this->validate($rules);

        return view('livewire.users-table', ['users' => $catalog->users($filters, $this->getPage()), 'filters' => $filters]);
    }
}
