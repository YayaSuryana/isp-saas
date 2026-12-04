<?php

/*
 * Admin sidebar, in display order (docs/ui/design-tokens.md, section 4).
 *
 * permissions: an item shows when the user holds at least one of them; an
 * empty list means every signed-in user. The same list protects the route,
 * so a hidden item is also a 403. Mapping approved in session S2.4.
 *
 * technician_routes: the only admin screens a Teknisi uses (S4.7-E); the
 * rest of the panel sends them to /teknisi and is left out of the sidebar.
 */

return [
    'technician_routes' => ['customers.*', 'services.*', 'devices.*', 'network-gis.*'],
    'main' => [
        ['label' => 'Dashboard', 'icon' => 'space_dashboard', 'route' => 'dashboard', 'active' => 'dashboard', 'permissions' => []],
        ['label' => 'Customers', 'icon' => 'group', 'route' => 'customers.index', 'active' => 'customers.*', 'permissions' => ['customer.view']],
        ['label' => 'Services', 'icon' => 'lan', 'route' => 'services.index', 'active' => 'services.*', 'permissions' => ['network.view']],
        ['label' => 'Devices', 'icon' => 'router', 'route' => 'devices.index', 'active' => 'devices.*', 'permissions' => ['device.view']],
        ['label' => 'Billing', 'icon' => 'receipt_long', 'route' => 'billing.index', 'active' => 'billing.*', 'permissions' => ['billing.view', 'wallet.view']],
        ['label' => 'Tickets', 'icon' => 'confirmation_number', 'route' => 'tickets.index', 'active' => 'tickets.*', 'permissions' => ['helpdesk.view']],
        ['label' => 'Network GIS', 'icon' => 'map', 'route' => 'network-gis.index', 'active' => 'network-gis.*', 'permissions' => ['gis.view']],
        ['label' => 'Settings', 'icon' => 'settings', 'route' => 'settings.index', 'active' => 'settings.*', 'permissions' => ['core.view']],
    ],
    'bottom' => [
        ['label' => 'Help Desk', 'icon' => 'support', 'route' => 'help.index', 'active' => 'help.*', 'permissions' => []],
        ['label' => 'System Status', 'icon' => 'sensors', 'route' => 'system-status.index', 'active' => 'system-status.*', 'permissions' => []],
    ],
];
