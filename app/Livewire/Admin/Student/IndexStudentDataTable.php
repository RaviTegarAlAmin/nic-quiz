<?php

namespace App\Livewire\Admin\Student;

use App\Models\Student;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithPagination;

class IndexStudentDataTable extends Component
{
    use WithPagination;

    /**
     * Rows per page of the table (the mockup's "Menampilkan 1-10 dari 34 siswa").
     */
    public const PER_PAGE = 10;

    public int $currentClassroomId;

    public $currentStudents;

    public function mount(int $classroomId)
    {

        $this->currentClassroomId = $classroomId;
    }

    public function updateCurrentStudents()
    {

        $this->currentStudents = Cache::remember(
            "students.classroom_id:{$this->currentClassroomId}",
            now()->addMinutes(60),
            function () {
                return Student::where('classroom_id', $this->currentClassroomId)->orderBy('name')->get();
            }
        );

    }

    /**
     * One page of the class's students, cut from the list already loaded (no extra query). A page
     * past the end (after the last student of the last page is deleted) falls back to the last one.
     */
    private function currentPageOfStudents(): LengthAwarePaginator
    {
        $total = $this->currentStudents->count();
        $lastPage = max(1, (int) ceil($total / self::PER_PAGE));

        if ($this->getPage() > $lastPage) {
            $this->setPage($lastPage);
        }

        $page = max(1, (int) $this->getPage());

        return new LengthAwarePaginator(
            $this->currentStudents->forPage($page, self::PER_PAGE)->values(),
            $total,
            self::PER_PAGE,
            $page,
        );
    }

    #[On('refresh-table')]
    public function render()
    {

        $this->updateCurrentStudents();

        return view('livewire.admin.student.index-student-data-table', [
            'students' => $this->currentPageOfStudents(),
        ]);
    }
}
