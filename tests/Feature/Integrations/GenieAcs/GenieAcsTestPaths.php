<?php

namespace Tests\Feature\Integrations\GenieAcs;

/**
 * TR-069 paths from config/acs-parameters.php used by the GenieACS tests.
 */
final class GenieAcsTestPaths
{
    public const SSID = 'InternetGatewayDevice.LANDevice.1.WLANConfiguration.1.SSID';

    public const ZTE_PASSWORD = 'InternetGatewayDevice.LANDevice.1.WLANConfiguration.1.KeyPassphrase';

    public const HUAWEI_PASSWORD = 'InternetGatewayDevice.LANDevice.1.WLANConfiguration.1.PreSharedKey.1.PreSharedKey';

    public const FIBERHOME_PASSWORD = 'InternetGatewayDevice.LANDevice.1.WLANConfiguration.1.PreSharedKey.1.KeyPassphrase';

    public const PPPOE_USERNAME_1 = 'InternetGatewayDevice.WANDevice.1.WANConnectionDevice.1.WANPPPConnection.1.Username';

    public const PPPOE_USERNAME_2 = 'InternetGatewayDevice.WANDevice.1.WANConnectionDevice.2.WANPPPConnection.1.Username';

    public const MAC_1 = 'InternetGatewayDevice.WANDevice.1.WANConnectionDevice.1.WANPPPConnection.1.MACAddress';

    public const SOFTWARE_VERSION = 'InternetGatewayDevice.DeviceInfo.SoftwareVersion';

    public const UPTIME = 'InternetGatewayDevice.DeviceInfo.UpTime';
}
