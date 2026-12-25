<?php

namespace App\Services;

use App\Models\ProviderContact;
use Illuminate\Support\Arr;

class ProviderContactService
{
    public const FIELDS = ['name', 'title', 'email', 'phone', 'fax', 'is_primary', 'notes'];

    public static function rules(string $prefix = 'formData'): array
    {
        return PracticeContactService::rules($prefix);
    }

    public static function emptyRow(): array
    {
        return PracticeContactService::emptyRow();
    }

    public function create(int $providerId, array $data): ProviderContact
    {
        $payload = $this->payload($data);

        if ($payload['is_primary'] ?? false) {
            $this->clearPrimary($providerId);
        }

        return ProviderContact::create([...$payload, 'provider_id' => $providerId]);
    }

    public function update(ProviderContact $contact, array $data): ProviderContact
    {
        $payload = $this->payload($data);

        if ($payload['is_primary'] ?? false) {
            $this->clearPrimary((int) $contact->provider_id);
        }

        $contact->update($payload);

        return $contact->fresh();
    }

    protected function clearPrimary(int $providerId): void
    {
        ProviderContact::where('provider_id', $providerId)->update(['is_primary' => false]);
    }

    protected function payload(array $data): array
    {
        $payload = Arr::only($data, self::FIELDS);

        if (array_key_exists('is_primary', $payload)) {
            $payload['is_primary'] = (bool) $payload['is_primary'];
        }

        return $payload;
    }
}
