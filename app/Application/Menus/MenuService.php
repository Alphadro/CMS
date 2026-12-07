<?php

declare(strict_types=1);

namespace App\Application\Menus;

use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\ContentTranslation;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class MenuService
{
    public function changeParent(MenuItem $item, ?int $parentId): MenuItem
    {
        return DB::transaction(function () use ($item, $parentId): MenuItem {
            $lockedItem = MenuItem::query()->lockForUpdate()->findOrFail($item->getKey());

            if ($parentId === null) {
                $lockedItem->parent_id = null;
                $lockedItem->save();

                return $lockedItem->refresh();
            }

            $parent = MenuItem::query()->lockForUpdate()->findOrFail($parentId);

            if ((int) $parent->menu_id !== (int) $lockedItem->menu_id) {
                throw ValidationException::withMessages([
                    'parent_id' => 'A menu item can only have a parent in the same menu.',
                ]);
            }

            if ($parent->is($lockedItem)) {
                throw ValidationException::withMessages([
                    'parent_id' => 'A menu item cannot be its own parent.',
                ]);
            }

            $ancestorId = $parent->parent_id;
            $visited = [(string) $lockedItem->getKey() => true];

            while ($ancestorId !== null) {
                $key = (string) $ancestorId;

                if (isset($visited[$key])) {
                    throw ValidationException::withMessages([
                        'parent_id' => 'The selected parent would create a menu cycle.',
                    ]);
                }

                $visited[$key] = true;
                $ancestorId = MenuItem::query()->whereKey($ancestorId)->value('parent_id');
            }

            $lockedItem->parent_id = $parent->getKey();
            $lockedItem->save();

            return $lockedItem->refresh();
        });
    }

    public function setContentTranslation(MenuItem $item, ?int $translationId): MenuItem
    {
        return DB::transaction(function () use ($item, $translationId): MenuItem {
            $lockedItem = MenuItem::query()->lockForUpdate()->findOrFail($item->getKey());

            if ($translationId === null) {
                $lockedItem->content_translation_id = null;
                $lockedItem->save();

                return $lockedItem->refresh();
            }

            $menu = Menu::query()->findOrFail($lockedItem->menu_id);
            $translation = ContentTranslation::query()->findOrFail($translationId);

            if ($translation->locale !== $menu->locale) {
                throw ValidationException::withMessages([
                    'content_translation_id' => 'The linked page translation must use the menu locale.',
                ]);
            }

            $lockedItem->content_translation_id = $translation->getKey();
            $lockedItem->save();

            return $lockedItem->refresh();
        });
    }
}
