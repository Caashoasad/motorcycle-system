<?php

namespace App\Support;

use App\Enums\UserRole;

/**
 * Sidebar menu per role, grouped into sections.
 *
 * An item with `route` => null is a module that is not built yet: it renders
 * disabled with a "Soon" pill and a tooltip naming its phase, instead of a link
 * that leads nowhere. Fill in the route name when the phase ships.
 */
class Navigation
{
    /** @return list<array{title: ?string, items: list<array{label: string, icon: string, route: ?string, phase?: int}>}> */
    public static function for(UserRole $role): array
    {
        return match ($role) {
            UserRole::Admin => [
                ['title' => null, 'items' => [
                    self::item('Dashboard', 'bi-grid-1x2', 'admin.dashboard'),
                ]],
                ['title' => 'Operations', 'items' => [
                    self::item('Orders', 'bi-receipt', 'admin.orders.index'),
                    self::item('Dispatch board', 'bi-kanban', 'admin.dispatch.index'),
                    self::item('Live tracking', 'bi-geo-alt', 'admin.tracking.index'),
                    self::item('Drivers', 'bi-person-badge', 'admin.drivers.index'),
                    self::item('Merchants', 'bi-shop', 'admin.merchants.index'),
                    self::item('Users', 'bi-people', 'admin.users.index'),
                    self::item('Support inbox', 'bi-headset', 'admin.support.index'),
                ]],
                ['title' => 'Catalog', 'items' => [
                    self::item('Categories', 'bi-tags', 'admin.categories.index'),
                ]],
                ['title' => 'Finance', 'items' => [
                    self::item('Payments', 'bi-credit-card', 'admin.payments.index'),
                    self::item('Delivery fees', 'bi-calculator', 'admin.delivery-fees.index'),
                    self::item('Reports', 'bi-bar-chart-line', 'admin.reports.index'),
                ]],
                ['title' => 'System', 'items' => [
                    self::item('My profile', 'bi-person-circle', 'profile.edit'),
                    self::item('Notifications', 'bi-bell', 'notifications.index'),
                    self::item('Activity log', 'bi-journal-text', 'admin.activity.index'),
                ]],
            ],
            UserRole::Customer => [
                ['title' => null, 'items' => [
                    self::item('Dashboard', 'bi-grid-1x2', 'customer.dashboard'),
                ]],
                ['title' => 'Ordering', 'items' => [
                    self::item('Services', 'bi-search', 'customer.services'),
                    self::item('Cart & checkout', 'bi-cart3', 'customer.checkout'),
                    self::item('Send a parcel', 'bi-box-seam', 'customer.request.create', params: ['type' => 'parcel_delivery']),
                    self::item('Personal pickup', 'bi-person-walking', 'customer.request.create', params: ['type' => 'personal_pickup']),
                    self::item('My orders', 'bi-receipt', 'customer.orders.index'),
                ]],
                ['title' => 'Account', 'items' => [
                    self::item('Profile', 'bi-person-circle', 'profile.edit'),
                    self::item('Addresses', 'bi-geo-alt', 'customer.addresses.index'),
                    self::item('Notifications', 'bi-bell', 'notifications.index'),
                    self::item('Support', 'bi-life-preserver', 'support.index'),
                ]],
            ],
            UserRole::Driver => [
                ['title' => null, 'items' => [
                    self::item('Dashboard', 'bi-grid-1x2', 'driver.dashboard'),
                ]],
                ['title' => 'Work', 'items' => [
                    self::item('My deliveries', 'bi-scooter', 'driver.deliveries.index'),
                ]],
                ['title' => 'Account', 'items' => [
                    self::item('My profile', 'bi-person-circle', 'profile.edit'),
                    self::item('Notifications', 'bi-bell', 'notifications.index'),
                    self::item('Support', 'bi-life-preserver', 'support.index'),
                ]],
            ],
            UserRole::Merchant => [
                ['title' => null, 'items' => [
                    self::item('Dashboard', 'bi-grid-1x2', 'merchant.dashboard'),
                ]],
                ['title' => 'Store', 'items' => [
                    self::item('Shop profile', 'bi-shop-window', 'merchant.profile.edit'),
                    self::item('Products', 'bi-box-seam', 'merchant.products.index'),
                    self::item('Orders', 'bi-receipt', 'merchant.orders.index'),
                ]],
                ['title' => 'Account', 'items' => [
                    self::item('My profile', 'bi-person-circle', 'profile.edit'),
                    self::item('Notifications', 'bi-bell', 'notifications.index'),
                    self::item('Support', 'bi-life-preserver', 'support.index'),
                ]],
            ],
        };
    }

    private static function item(string $label, string $icon, ?string $route, ?int $phase = null, array $params = []): array
    {
        return array_filter(compact('label', 'icon', 'route', 'phase'), fn ($v) => $v !== null)
            + ['route' => null, 'params' => $params];
    }

    /** Is this menu item the current page? Parameterised routes must match their params too. */
    public static function isActive(array $item): bool
    {
        // "x.products.index" also covers x.products.create / edit.
        $pattern = str_ends_with((string) $item['route'], '.index')
            ? substr($item['route'], 0, -strlen('index')).'*'
            : $item['route'];

        if (! $item['route'] || ! request()->routeIs($pattern)) {
            return false;
        }

        foreach ($item['params'] as $key => $value) {
            if ((string) request()->route($key) !== (string) $value) {
                return false;
            }
        }

        return true;
    }
}
