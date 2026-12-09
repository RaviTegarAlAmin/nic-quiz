<?php

namespace App\Livewire\Admin\Teacher;

use App\Models\Teacher;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithPagination;

class IndexTeacherDataTable extends Component
{
    use WithPagination;

    public string $search = '';

    /**
     * A new search starts on the first page.
     */
    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    #[On('refresh-teacher-table')]
    public function render()
    {
        $teachers = Teacher::query()
            ->with('user')
            ->when($this->search !== '', function ($query) {
                $query->where(function ($subQuery) {
                    $subQuery
                        ->where('name', 'like', '%'.$this->search.'%')
                        ->orWhere('nip', 'like', '%'.$this->search.'%')
                        ->orWhere('address', 'like', '%'.$this->search.'%');
                });
            })
            ->orderBy('name')
            ->paginate(10);

        return view('livewire.admin.teacher.index-teacher-data-table', [
            'teachers' => $teachers,
        ]);
    }
}
