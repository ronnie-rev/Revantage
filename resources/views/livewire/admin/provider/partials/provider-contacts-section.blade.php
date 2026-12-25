<div class="card shadow-sm border-0">
    <div class="card-header bg-white border-bottom d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <h5 class="mb-0">Provider Contacts</h5>
            <small class="text-muted">Credentialing coordinators, office managers, or assistants for this provider.</small>
        </div>
        @if ($canManage)
            <button type="button" wire:click="openCreateModal" class="btn btn-sm btn-primary">
                <i class="ti tabler-plus me-1"></i>Add Contact
            </button>
        @endif
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Name</th>
                    <th>Title</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th>Primary</th>
                    @if ($canManage)
                        <th class="text-end">Actions</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @forelse($contacts as $contact)
                    <tr>
                        <td class="fw-semibold">{{ $contact->name }}</td>
                        <td>{{ $contact->title ?: '—' }}</td>
                        <td>{{ $contact->email ?: '—' }}</td>
                        <td>{{ $contact->phone ?: '—' }}</td>
                        <td>@if($contact->is_primary)<span class="badge bg-success">Primary</span>@else — @endif</td>
                        @if ($canManage)
                            <td class="text-end">
                                <button type="button" wire:click="openEditModal({{ $contact->id }})" class="btn btn-sm btn-icon btn-outline-primary"><i class="ti tabler-edit"></i></button>
                                <button type="button" wire:click="delete({{ $contact->id }})" class="btn btn-sm btn-icon btn-outline-danger"><i class="ti tabler-trash"></i></button>
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr><td colspan="{{ $canManage ? 6 : 5 }}" class="text-center text-muted py-3">No contacts added yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($showModal)
        <div class="modal fade show d-block" tabindex="-1" style="background: rgba(0,0,0,.5); z-index: 2000; position: fixed; inset: 0;">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">{{ $modalMode === 'create' ? 'Add Contact' : 'Edit Contact' }}</h5>
                        <button type="button" class="btn-close" wire:click="closeModal"></button>
                    </div>
                    <form wire:submit.prevent="save">
                        <div class="modal-body">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">Name <span class="text-danger">*</span></label>
                                    <input type="text" wire:model="formData.name" class="form-control @error('formData.name') is-invalid @enderror">
                                    @error('formData.name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Title</label>
                                    <input type="text" wire:model="formData.title" class="form-control" placeholder="Credentialing Coordinator">
                                    @error('formData.title')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Email</label>
                                    <input type="email" wire:model="formData.email" class="form-control @error('formData.email') is-invalid @enderror">
                                    @error('formData.email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Phone</label>
                                    <input type="text" wire:model="formData.phone" class="form-control @error('formData.phone') is-invalid @enderror">
                                    @error('formData.phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Fax</label>
                                    <input type="text" wire:model="formData.fax" class="form-control @error('formData.fax') is-invalid @enderror">
                                    @error('formData.fax')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-md-6 d-flex align-items-end">
                                    <div class="form-check form-switch">
                                        <input type="checkbox" class="form-check-input" wire:model="formData.is_primary" id="providerContactPrimary-{{ $providerId }}">
                                        <label class="form-check-label" for="providerContactPrimary-{{ $providerId }}">Primary Contact</label>
                                    </div>
                                </div>
                                <div class="col-12">
                                    <label class="form-label">Notes</label>
                                    <textarea wire:model="formData.notes" rows="2" class="form-control @error('formData.notes') is-invalid @enderror"></textarea>
                                    @error('formData.notes')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" wire:click="closeModal">Cancel</button>
                            <button type="submit" class="btn btn-primary">Save</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif
</div>
