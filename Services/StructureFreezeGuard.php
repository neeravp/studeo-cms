<?php

declare(strict_types=1);

namespace Studeo\Cms\Services;

use Studeo\Cms\Cms;
use Studeo\Cms\Data\UpdateFragmentInput;
use Studeo\Cms\Data\UpdateMenuInput;
use Studeo\Cms\Data\UpdatePageInput;
use Studeo\Cms\Exceptions\StructureFrozenException;
use Studeo\Cms\Models\CmsFragment;
use Studeo\Cms\Models\CmsMenu;
use Studeo\Cms\Models\CmsPage;

final class StructureFreezeGuard
{
    public function ensureCanCreatePage(): void
    {
        if (Cms::isStructureFrozen()) {
            throw StructureFrozenException::cannotCreatePage();
        }
    }

    public function ensureCanDeletePage(): void
    {
        if (Cms::isStructureFrozen()) {
            throw StructureFrozenException::cannotDeletePage();
        }
    }

    public function ensureCanUpdatePageStructure(CmsPage $page, UpdatePageInput $input): void
    {
        if (! Cms::isStructureFrozen()) {
            return;
        }

        if ($this->hasPageStructureChange($page, $input)) {
            throw StructureFrozenException::cannotModifyPageStructure();
        }
    }

    public function ensureCanCreateFragment(): void
    {
        if (Cms::isStructureFrozen()) {
            throw StructureFrozenException::cannotCreateFragment();
        }
    }

    public function ensureCanDeleteFragment(): void
    {
        if (Cms::isStructureFrozen()) {
            throw StructureFrozenException::cannotDeleteFragment();
        }
    }

    public function ensureCanUpdateFragmentStructure(CmsFragment $fragment, UpdateFragmentInput $input): void
    {
        if (! Cms::isStructureFrozen()) {
            return;
        }

        if ($this->hasFragmentStructureChange($fragment, $input)) {
            throw StructureFrozenException::cannotModifyFragmentStructure();
        }
    }

    public function ensureCanCreateMenu(): void
    {
        if (Cms::isStructureFrozen()) {
            throw StructureFrozenException::cannotCreateMenu();
        }
    }

    public function ensureCanDeleteMenu(): void
    {
        if (Cms::isStructureFrozen()) {
            throw StructureFrozenException::cannotDeleteMenu();
        }
    }

    public function ensureCanUpdateMenuStructure(CmsMenu $menu, UpdateMenuInput $input): void
    {
        if (! Cms::isStructureFrozen()) {
            return;
        }

        if ($this->hasMenuStructureChange($menu, $input)) {
            throw StructureFrozenException::cannotModifyMenuStructure();
        }
    }

    private function hasMenuStructureChange(CmsMenu $menu, UpdateMenuInput $input): bool
    {
        return $this->hasMenuKeyChange($menu, $input)
            || $this->hasMaxRootItemsChange($menu, $input)
            || $this->hasMaxDepthChange($menu, $input);
    }

    private function hasMenuKeyChange(CmsMenu $menu, UpdateMenuInput $input): bool
    {
        return $input->has('key') && (string) ($input->key ?? '') !== $menu->key;
    }

    private function hasMaxRootItemsChange(CmsMenu $menu, UpdateMenuInput $input): bool
    {
        return $input->has('max_root_items') && $input->max_root_items !== $menu->max_root_items;
    }

    private function hasMaxDepthChange(CmsMenu $menu, UpdateMenuInput $input): bool
    {
        return $input->has('max_depth') && (int) ($input->max_depth ?? 0) !== $menu->max_depth;
    }

    private function hasPageStructureChange(CmsPage $page, UpdatePageInput $input): bool
    {
        return $this->hasRoutingStructureChange($page, $input)
            || $this->hasRenderingStructureChange($page, $input);
    }

    private function hasRoutingStructureChange(CmsPage $page, UpdatePageInput $input): bool
    {
        return $this->hasSlugChange($page, $input)
            || $this->hasParentChange($page, $input)
            || $this->hasHomeFlagChange($page, $input);
    }

    private function hasRenderingStructureChange(CmsPage $page, UpdatePageInput $input): bool
    {
        return $this->hasTemplateChange($page, $input)
            || $this->hasBlueprintChange($input->has('blueprint_key'), $input->blueprint_key, $page->blueprint_key);
    }

    private function hasFragmentStructureChange(CmsFragment $fragment, UpdateFragmentInput $input): bool
    {
        return $this->hasFragmentKeyChange($fragment, $input)
            || $this->hasBlueprintChange($input->has('blueprint_key'), $input->blueprint_key, $fragment->blueprint_key);
    }

    private function hasSlugChange(CmsPage $page, UpdatePageInput $input): bool
    {
        return $input->has('slug') && (string) ($input->slug ?? '') !== $page->slug;
    }

    private function hasParentChange(CmsPage $page, UpdatePageInput $input): bool
    {
        return $input->has('parent_id') && $input->parent_id !== $page->parent_id;
    }

    private function hasHomeFlagChange(CmsPage $page, UpdatePageInput $input): bool
    {
        return $input->has('is_home') && (bool) $input->is_home !== $page->is_home;
    }

    private function hasTemplateChange(CmsPage $page, UpdatePageInput $input): bool
    {
        return $input->has('template')
            && $this->nullableTrimmed($input->template) !== $this->nullableTrimmed($page->template);
    }

    private function hasFragmentKeyChange(CmsFragment $fragment, UpdateFragmentInput $input): bool
    {
        return $input->has('key') && (string) ($input->key ?? '') !== $fragment->key;
    }

    private function hasBlueprintChange(bool $provided, ?string $incoming, ?string $current): bool
    {
        return $provided && $this->nullableTrimmed($incoming) !== $this->nullableTrimmed($current);
    }

    private function nullableTrimmed(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed === '' ? null : $trimmed;
    }
}
