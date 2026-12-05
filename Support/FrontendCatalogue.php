<?php

declare(strict_types=1);

namespace Studeo\Cms\Support;

final class FrontendCatalogue
{
    /**
     * @return list<Frontend>
     */
    public function all(): array
    {
        return [
            new Frontend('livewire', 'Livewire', 'studeo/cms-livewire', 'cms-livewire:install'),
            new Frontend('inertia', 'Inertia with Vue', 'studeo/cms-inertia-vue', 'cms-inertia-vue:install'),
        ];
    }

    public function find(string $key): ?Frontend
    {
        foreach ($this->all() as $frontend) {
            if ($frontend->key === $key) {
                return $frontend;
            }
        }

        return null;
    }

    /**
     * @return list<string>
     */
    public function keys(): array
    {
        return array_map(
            static fn (Frontend $frontend): string => $frontend->key,
            $this->all(),
        );
    }
}
