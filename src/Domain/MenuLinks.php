<?php

namespace CbHub\Domain;

/**
 * Links to each catalog plugin's admin page, for the CB menu.
 *
 * The original menus stay where they are: WordPress derives a page's hook name
 * from its parent menu, so moving a page would stop its load-{hook} actions.
 * Each link keeps the capability of the page it points to.
 */
final class MenuLinks
{
    public function __construct(private readonly Catalog $catalog)
    {
    }

    /**
     * @param array<int|string,array<int,string>> $menu WordPress $menu
     * @param array<string,array<int,array<int,string>>> $submenu WordPress $submenu
     * @return list<array{label:string,capability:string,url:string}>
     */
    public function build(array $menu, array $submenu): array
    {
        $capabilities = [];
        foreach ($menu as $item) {
            $capabilities[$item[2] ?? ''] ??= $item[1] ?? '';
        }
        foreach ($submenu as $items) {
            foreach ($items as $item) {
                $capabilities[$item[2] ?? ''] ??= $item[1] ?? '';
            }
        }

        $links = [];
        foreach ($this->catalog->entries() as $entry) {
            $capability = $entry->menuSlug === null ? null : ($capabilities[$entry->menuSlug] ?? null);
            if ($capability === null || $capability === '') {
                continue;
            }
            $links[] = ['label' => $entry->name, 'capability' => $capability, 'url' => 'admin.php?page=' . $entry->menuSlug];
        }
        return $links;
    }
}
