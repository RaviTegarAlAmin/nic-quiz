<?php

namespace App\Livewire\Admin\Classroom;

use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.staff')]
#[Title('Manajemen Kelas')]
class Index extends Component
{
    public bool $classroomSelected = false;

    public bool $toast = false;

    public bool $modalForm = false;

    #[On('classroom-selected')]
    public function onClassroomSelected()
    {
        $this->classroomSelected = true;
    }

    #[On('show-toast')]
    public function showToast()
    {
        $this->toast = true;
    }

    #[On('show-modal')]
    public function showModal()
    {
        $this->modalForm = true;
    }

    public function render()
    {
        return view('livewire.admin.classroom.index');
    }
}
