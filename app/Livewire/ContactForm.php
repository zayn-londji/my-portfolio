<?php

namespace App\Livewire;

use App\Models\Inquiry;
use Livewire\Component;

class ContactForm extends Component
{
    public string $name = '';
    public string $email = '';
    public string $organization = '';
    public string $service_pillar = 'Accompagnement complet';
    public string $budget_range = 'À définir ensemble';
    public string $message = '';
    public bool $submitted = false;

    public function mount(): void
    {
        if (request()->filled('email')) {
            $this->email = (string) request()->string('email');
        }
    }

    protected array $rules = [
        'name' => 'required|string|min:2|max:120',
        'email' => 'required|email|max:160',
        'organization' => 'nullable|string|max:160',
        'service_pillar' => 'required|string|max:100',
        'budget_range' => 'nullable|string|max:80',
        'message' => 'required|string|min:15|max:3000',
    ];

    public function submit(): void
    {
        $validated = $this->validate();

        Inquiry::create($validated);

        $this->reset(['name', 'email', 'organization', 'message']);
        $this->submitted = true;
    }

    public function render()
    {
        return view('livewire.contact-form');
    }
}
