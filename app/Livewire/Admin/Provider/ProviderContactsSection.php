<?php

namespace App\Livewire\Admin\Provider;

use App\Models\ProviderContact;
use App\Models\ProviderDetails;
use App\Services\AdminScopeService;
use App\Services\ProviderContactService;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Component;

class ProviderContactsSection extends Component
{
    #[Locked]
    public int $providerId;

    #[Locked]
    public bool $canManage = false;

    public bool $showModal = false;

    public string $modalMode = 'create';

    #[Locked]
    public ?int $contactId = null;

    public array $formData = [];

    public function mount(): void
    {
        $this->authorizeProvider();
        $this->canManage = Auth::guard('admin')->user()?->can('admin.providers.edit') ?? false;
    }

    protected function authorizeProvider(): void
    {
        $admin = Auth::guard('admin')->user();
        if (! $admin || ! $this->providerId) {
            return;
        }

        $provider = ProviderDetails::findOrFail($this->providerId);
        abort_unless(app(AdminScopeService::class)->canAccessProvider($admin, $provider), 403);
    }

    protected function rules(): array
    {
        return ProviderContactService::rules('formData');
    }

    public function openCreateModal(): void
    {
        $this->canManage = (bool) Auth::guard('admin')->user()?->can('admin.providers.edit');
        abort_unless($this->canManage, 403);
        $this->authorizeProvider();

        $this->resetForm();
        $this->modalMode = 'create';
        $this->formData = ProviderContactService::emptyRow();
        $this->showModal = true;
    }

    public function openEditModal(int $id): void
    {
        $this->canManage = (bool) Auth::guard('admin')->user()?->can('admin.providers.edit');
        abort_unless($this->canManage, 403);
        $this->authorizeProvider();

        $contact = ProviderContact::where('provider_id', $this->providerId)->findOrFail($id);
        $this->contactId = $id;
        $this->modalMode = 'edit';
        $this->formData = $contact->only(ProviderContactService::FIELDS);
        $this->showModal = true;
    }

    public function save(): void
    {
        $this->canManage = (bool) Auth::guard('admin')->user()?->can('admin.providers.edit');
        abort_unless($this->canManage, 403);
        $this->authorizeProvider();

        $this->validate();

        $service = app(ProviderContactService::class);

        if ($this->modalMode === 'create') {
            $service->create($this->providerId, $this->formData);
            flash()->success('Contact added successfully!');
        } else {
            $contact = ProviderContact::where('provider_id', $this->providerId)->findOrFail($this->contactId);
            $service->update($contact, $this->formData);
            flash()->success('Contact updated successfully!');
        }

        $this->closeModal();
    }

    public function delete(int $id): void
    {
        $this->canManage = (bool) Auth::guard('admin')->user()?->can('admin.providers.edit');
        abort_unless($this->canManage, 403);
        $this->authorizeProvider();

        ProviderContact::where('provider_id', $this->providerId)->findOrFail($id)->delete();
        flash()->info('Contact deleted.');
    }

    public function closeModal(): void
    {
        $this->showModal = false;
        $this->resetForm();
    }

    private function resetForm(): void
    {
        $this->formData = [];
        $this->contactId = null;
        $this->resetValidation();
    }

    public function render()
    {
        $this->authorizeProvider();

        $contacts = ProviderContact::where('provider_id', $this->providerId)
            ->orderByDesc('is_primary')
            ->orderBy('name')
            ->get();

        return view('livewire.admin.provider.partials.provider-contacts-section', compact('contacts'));
    }
}
