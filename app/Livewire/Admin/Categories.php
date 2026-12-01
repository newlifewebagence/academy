<?php

namespace App\Livewire\Admin;

use App\Models\Category;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Catégories')]
class Categories extends Component
{
    public ?int $editingId = null;

    public string $name = '';

    public string $color = '#0B4DA2';

    public function edit(int $id): void
    {
        $category = Category::findOrFail($id);
        $this->editingId = $category->id;
        $this->name = $category->name;
        $this->color = $category->color;
        $this->resetValidation();
    }

    public function cancel(): void
    {
        $this->reset('editingId', 'name', 'color');
        $this->resetValidation();
    }

    public function save(): void
    {
        $data = $this->validate([
            'name' => ['required', 'string', 'max:80', Rule::unique('categories')->ignore($this->editingId)],
            'color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
        ], ['color.regex' => 'La couleur doit être au format #RRGGBB.'], ['name' => 'nom', 'color' => 'couleur']);

        $data['slug'] = Str::slug($data['name']);

        if ($this->editingId) {
            Category::findOrFail($this->editingId)->update($data);
        } else {
            Category::create($data + ['position' => (int) Category::max('position') + 1]);
        }

        $this->cancel();
        $this->dispatch('notify', message: 'Catégorie enregistrée.');
    }

    public function delete(int $id): void
    {
        Category::findOrFail($id)->delete();
        $this->dispatch('notify', message: 'Catégorie supprimée. Ses cours sont désormais « sans catégorie ».');
    }

    public function render()
    {
        return view('livewire.admin.categories', [
            'categories' => Category::withCount('courses')->orderBy('position')->get(),
        ]);
    }
}
