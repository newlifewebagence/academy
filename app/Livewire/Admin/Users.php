<?php

namespace App\Livewire\Admin;

use App\Enums\Role;
use App\Livewire\Concerns\Paginates;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Title('Utilisateurs')]
class Users extends Component
{
    use Paginates;

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(as: 'role', except: '')]
    public string $roleFilter = '';

    #[Url(as: 'nouveau', except: false)]
    public bool $showForm = false;

    public ?int $editingId = null;

    public string $name = '';

    public string $email = '';

    public string $phone = '';

    public string $role = 'etudiant';

    public string $password = '';

    public ?int $confirmingDelete = null;

    /** Mot de passe généré, affiché une seule fois après création. */
    public ?array $created = null;

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedRoleFilter(): void
    {
        $this->resetPage();
    }

    public function openCreate(): void
    {
        $this->resetForm();
        $this->showForm = true;
    }

    public function openEdit(int $id): void
    {
        $user = User::findOrFail($id);
        $this->resetForm();
        $this->editingId = $user->id;
        $this->name = $user->name;
        $this->email = $user->email;
        $this->phone = (string) $user->phone;
        $this->role = $user->role->value;
        $this->showForm = true;
    }

    public function closeForm(): void
    {
        $this->resetForm();
    }

    private function resetForm(): void
    {
        $this->reset('showForm', 'editingId', 'name', 'email', 'phone', 'role', 'password');
        $this->resetValidation();
    }

    public function generatePassword(): void
    {
        $this->password = Str::password(12, symbols: false);
    }

    public function save(): void
    {
        $data = $this->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', Rule::unique('users')->ignore($this->editingId)],
            'phone' => ['nullable', 'string', 'max:30'],
            'role' => ['required', new Enum(Role::class)],
            'password' => [$this->editingId ? 'nullable' : 'required', Password::min(8)],
        ], [], ['name' => 'nom', 'email' => 'adresse e-mail', 'phone' => 'téléphone', 'role' => 'rôle', 'password' => 'mot de passe']);

        if ($this->editingId) {
            $user = User::findOrFail($this->editingId);

            // On ne retire pas ses propres droits d'admin par erreur.
            if ($user->is(Auth::user()) && $data['role'] !== Role::Admin->value) {
                $this->addError('role', 'Vous ne pouvez pas retirer votre propre rôle administrateur.');

                return;
            }

            $update = collect($data)->except('password')->all();
            if ($this->password !== '') {
                $update['password'] = Hash::make($this->password);
            }
            $user->update($update);
            $this->resetForm();
            $this->dispatch('notify', message: 'Utilisateur mis à jour.');

            return;
        }

        $user = User::create([
            ...collect($data)->except('password')->all(),
            'password' => Hash::make($data['password']),
        ]);

        // Compte créé par l'admin : adresse considérée comme confirmée, aucun e-mail de vérification.
        $user->markEmailAsVerified();

        Log::info('Compte créé par un administrateur', ['admin_id' => Auth::id(), 'user_id' => $user->id, 'role' => $user->role->value]);

        $this->created = ['name' => $user->name, 'email' => $user->email, 'password' => $data['password'], 'role' => $user->role->label()];
        $this->resetForm();
    }

    public function delete(int $id): void
    {
        $user = User::findOrFail($id);

        if ($user->is(Auth::user())) {
            $this->confirmingDelete = null;
            $this->dispatch('notify', message: 'Vous ne pouvez pas supprimer votre propre compte.');

            return;
        }

        Log::info('Compte supprimé par un administrateur', ['admin_id' => Auth::id(), 'user_id' => $user->id]);
        $user->delete();
        $this->confirmingDelete = null;
        $this->dispatch('notify', message: 'Utilisateur supprimé.');
    }

    public function render()
    {
        $users = User::query()
            ->withCount(['courses', 'enrollments'])
            ->when(trim($this->search) !== '', function ($q) {
                $term = '%'.trim($this->search).'%';
                $q->where(fn ($w) => $w->where('name', 'like', $term)->orWhere('email', 'like', $term));
            })
            ->when(Role::tryFrom($this->roleFilter), fn ($q, $role) => $q->where('role', $role))
            ->orderBy('name')
            ->paginate(15);

        return view('livewire.admin.users', [
            'users' => $users,
            'counts' => User::selectRaw('role, count(*) as total')->groupBy('role')->pluck('total', 'role'),
            'deleting' => $this->confirmingDelete ? User::withCount(['courses', 'enrollments'])->find($this->confirmingDelete) : null,
        ]);
    }
}
