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
                    self::item(__('Dashboard'), 'bi-grid-1x2', 'admin.dashboard'),
                ]],
                ['title' => __('Operations'), 'items' => [
                    self::item(__('Orders'), 'bi-receipt', 'admin.orders.index'),
                    self::item(__('Dispatch board'), 'bi-kanban', 'admin.dispatch.index'),
                    self::item(__('Live tracking'), 'bi-geo-alt', 'admin.tracking.index'),
                    self::item(__('Drivers'), 'bi-person-badge', 'admin.drivers.index'),
                    self::item(__('Merchants'), 'bi-shop', 'admin.merchants.index'),
                    self::item(__('Users'), 'bi-people', 'admin.users.index'),
                    self::item(__('Support inbox'), 'bi-headset', 'admin.support.index'),
                ]],
                ['title' => __('Catalog'), 'items' => [
                    self::item(__('Categories'), 'bi-tags', 'admin.categories.index'),
                ]],
                ['title' => __('Finance'), 'items' => [
                    self::item(__('Payments'), 'bi-credit-card', 'admin.payments.index'),
                    self::item(__('Delivery fees'), 'bi-calculator', 'admin.delivery-fees.index'),
                    self::item(__('Reports'), 'bi-bar-chart-line', 'admin.reports.index'),
                ]],
                ['title' => __('System'), 'items' => [
                    self::item(__('My profile'), 'bi-person-circle', 'profile.edit'),
                    self::item(__('Notifications'), 'bi-bell', 'notifications.index'),
                    self::item(__('Activity log'), 'bi-journal-text', 'admin.activity.index'),
                ]],
            ],
            UserRole::Customer => [
                ['title' => null, 'items' => [
                    self::item(__('Dashboard'), 'bi-grid-1x2', 'customer.dashboard'),
                ]],
                ['title' => __('Ordering'), 'items' => [
                    self::item(__('Services'), 'bi-search', 'customer.services'),
                    self::item(__('Cart & checkout'), 'bi-cart3', 'customer.checkout'),
                    self::item(__('Send a parcel'), 'bi-box-seam', 'customer.request.create', params: ['type' => 'parcel_delivery']),
                    self::item(__('Personal pickup'), 'bi-person-walking', 'customer.request.create', params: ['type' => 'personal_pickup']),
                    self::item(__('My orders'), 'bi-receipt', 'customer.orders.index'),
                ]],
                ['title' => __('Account'), 'items' => [
                    self::item(__('Profile'), 'bi-person-circle', 'profile.edit'),
                    self::item(__('Addresses'), 'bi-geo-alt', 'customer.addresses.index'),
                    self::item(__('Notifications'), 'bi-bell', 'notifications.index'),
                    self::item(__('Support'), 'bi-life-preserver', 'support.index'),
                ]],
            ],
            UserRole::Driver => [
                ['title' => null, 'items' => [
                    self::item(__('Dashboard'), 'bi-grid-1x2', 'driver.dashboard'),
                ]],
                ['title' => __('Work'), 'items' => [
                    self::item(__('My deliveries'), 'bi-scooter', 'driver.deliveries.index'),
                ]],
                ['title' => __('Account'), 'items' => [
                    self::item(__('My profile'), 'bi-person-circle', 'profile.edit'),
                    self::item(__('Notifications'), 'bi-bell', 'notifications.index'),
                    self::item(__('Support'), 'bi-life-preserver', 'support.index'),
                ]],
            ],
            UserRole::Merchant => [
                ['title' => null, 'items' => [
                    self::item(__('Dashboard'), 'bi-grid-1x2', 'merchant.dashboard'),
                ]],
                ['title' => __('Store'), 'items' => [
                    self::item(__('Shop profile'), 'bi-shop-window', 'merchant.profile.edit'),
                    self::item(__('Products'), 'bi-box-seam', 'merchant.products.index'),
                    self::item(__('Orders'), 'bi-receipt', 'merchant.orders.index'),
                ]],
                ['title' => __('Account'), 'items' => [
                    self::item(__('My profile'), 'bi-person-circle', 'profile.edit'),
                    self::item(__('Notifications'), 'bi-bell', 'notifications.index'),
                    self::item(__('Support'), 'bi-life-preserver', 'support.index'),
                ]],
            ],
        };
    }

    /**
     * The four pages each role opens most, for the bar at the bottom of a phone.
     *
     * @return list<array{label: string, icon: string, route: string, params: array<string, string>}>
     */
    public static function tabs(UserRole $role): array
    {
        return match ($role) {
            UserRole::Admin => [
                self::item(__('Home'), 'bi-house', 'admin.dashboard'),
                self::item(__('Orders'), 'bi-receipt', 'admin.orders.index'),
                self::item(__('Dispatch'), 'bi-kanban', 'admin.dispatch.index'),
                self::item(__('Map'), 'bi-geo-alt', 'admin.tracking.index'),
            ],
            UserRole::Merchant => [
                self::item(__('Home'), 'bi-house', 'merchant.dashboard'),
                self::item(__('Orders'), 'bi-receipt', 'merchant.orders.index'),
                self::item(__('Products'), 'bi-box-seam', 'merchant.products.index'),
                self::item(__('Shop'), 'bi-shop', 'merchant.profile.edit'),
            ],
            UserRole::Driver => [
                self::item(__('Home'), 'bi-house', 'driver.dashboard'),
                self::item(__('Deliveries'), 'bi-scooter', 'driver.deliveries.index'),
                self::item(__('Notifications'), 'bi-bell', 'notifications.index'),
                self::item(__('Support'), 'bi-headset', 'support.index'),
            ],
            UserRole::Customer => [],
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
