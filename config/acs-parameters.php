<?php

/*
 * TR-069 parameter paths per ONT vendor for the GenieACS driver
 * (decision ACS-C). Changing a path needs no code change.
 *
 * PERLU DIVERIFIKASI DI PERANGKAT: these are the InternetGatewayDevice
 * (TR-098) paths commonly used by ZTE F6xx, Huawei HG8xxx and Fiberhome
 * AN55xx. Paths differ between models and firmware; check them in the
 * GenieACS device view of a real ONT before relying on them.
 *
 * - match: case-insensitive substrings of DeviceID.Manufacturer (GenieACS
 *   `_deviceId._Manufacturer`). The first vendor that matches wins; a
 *   device that matches none uses `default`.
 * - label: stored in acs_devices.vendor.
 * - parameters: candidate paths per field, tried in order. Reading uses the
 *   first path the device reports; writing uses the first path the device
 *   reports, or the first path listed when it reports none.
 */

$wlan = 'InternetGatewayDevice.LANDevice.1.WLANConfiguration.1';
$pppoe = 'InternetGatewayDevice.WANDevice.1.WANConnectionDevice.%d.WANPPPConnection.1';

$common = [
    'ssid' => ["{$wlan}.SSID"],
    'pppoe_username' => [sprintf("{$pppoe}.Username", 1), sprintf("{$pppoe}.Username", 2), sprintf("{$pppoe}.Username", 3)],
    'mac_address' => [sprintf("{$pppoe}.MACAddress", 1), sprintf("{$pppoe}.MACAddress", 2), 'InternetGatewayDevice.LANDevice.1.LANEthernetInterfaceConfig.1.MACAddress'],
    'software_version' => ['InternetGatewayDevice.DeviceInfo.SoftwareVersion'],
    'uptime' => ['InternetGatewayDevice.DeviceInfo.UpTime'],
];

return [
    'vendors' => [
        'zte' => [
            'label' => 'ZTE',
            'match' => ['zte'],
            'parameters' => [...$common, 'wifi_password' => ["{$wlan}.KeyPassphrase", "{$wlan}.PreSharedKey.1.KeyPassphrase"]],
        ],
        'huawei' => [
            'label' => 'Huawei',
            'match' => ['huawei'],
            'parameters' => [...$common, 'wifi_password' => ["{$wlan}.PreSharedKey.1.PreSharedKey", "{$wlan}.KeyPassphrase"]],
        ],
        'fiberhome' => [
            'label' => 'Fiberhome',
            'match' => ['fiberhome'],
            'parameters' => [...$common, 'wifi_password' => ["{$wlan}.PreSharedKey.1.KeyPassphrase", "{$wlan}.KeyPassphrase"]],
        ],
    ],

    'default' => [
        'parameters' => [...$common, 'wifi_password' => ["{$wlan}.KeyPassphrase", "{$wlan}.PreSharedKey.1.KeyPassphrase", "{$wlan}.PreSharedKey.1.PreSharedKey"]],
    ],
];
