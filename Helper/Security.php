<?php
/**
 * Copyright 2017 Lengow SAS
 *
 * NOTICE OF LICENSE
 *
 * This source file is subject to the Open Software License (OSL 3.0)
 * that is bundled with this package in the file LICENSE.txt.
 * It is also available through the world-wide-web at this URL:
 * http://opensource.org/licenses/osl-3.0.php
 *
 * @category    Lengow
 * @package     Lengow_Connector
 * @subpackage  Helper
 * @author      Team module <team-module@lengow.com>
 * @copyright   2017 Lengow SAS
 * @license     http://opensource.org/licenses/osl-3.0.php  Open Software License (OSL 3.0)
 */

namespace Lengow\Connector\Helper;

use Lengow\Connector\Helper\Config as ConfigHelper;
use Magento\Framework\App\Helper\AbstractHelper;
use Magento\Framework\App\Helper\Context;
use Magento\Framework\App\ProductMetadataInterface as ProductMetadata;
use Magento\Framework\HTTP\PhpEnvironment\ServerAddress;
use Magento\Framework\Module\Dir as ModuleDir;

class Security extends AbstractHelper
{
    /**
     * @var string Lengow module name
     */
    public const MODULE_NAME = 'Lengow_Connector';

    /**
     * @var array lengow authorized ips
     */
    private $ipsLengow = [
        '46.19.183.204',
        '46.19.183.217',
        '46.19.183.218',
        '46.19.183.219',
        '46.19.183.222',
        '52.50.58.130',
        '89.107.175.172',
        '89.107.175.185',
        '89.107.175.186',
        '89.107.175.187',
        '90.63.241.226',
        '109.190.189.175',
        '146.185.41.180',
        '146.185.41.177',
        '185.61.176.129',
        '185.61.176.130',
        '185.61.176.131',
        '185.61.176.132',
        '185.61.176.133',
        '185.61.176.134',
        '185.61.176.137',
        '185.61.176.138',
        '185.61.176.139',
        '185.61.176.140',
        '185.61.176.141',
        '185.61.176.142',
    ];

    /**
     * @var ServerAddress Magento server address instance
     */
    private $serverAddress;

    /**
     * @var ProductMetadata Magento product metadata instance
     */
    private $productMetadata;

    /**
     * @var ConfigHelper Lengow config helper instance
     */
    private $configHelper;

    /**
     *
     * @var ModuleDir $moduleDir
     */
    private $moduleDir;

    /**
     * Constructor
     *
     * @param Context           $context          Magento context instance
     * @param ServerAddress     $serverAddress    Magento server address instance
     * @param ProductMetadata   $productMetadata  Magento product metadata instance
     * @param ConfigHelper      $configHelper     Lengow config helper instance
     * @param ModuleDir         $moduleDir        MagentoFramework Module Dir
     */
    public function __construct(
        Context $context,
        ServerAddress $serverAddress,
        ProductMetadata $productMetadata,
        ConfigHelper $configHelper,
        ModuleDir $moduleDir
    ) {
        $this->serverAddress = $serverAddress;
        $this->productMetadata = $productMetadata;
        $this->configHelper = $configHelper;
        $this->moduleDir = $moduleDir;
        parent::__construct($context);
    }

    /**
     * Check Webservice access (export and cron)
     *
     * @param string $token store token
     * @param integer $storeId Magento store id
     *
     * @return boolean
     */
    public function checkWebserviceAccess(string $token, int $storeId = 0): bool
    {
        if ($this->isAuthorizedIpEnabled()) {
            return $this->checkIp();
        }

        return $this->checkToken($token, $storeId);
    }

    /**
     * Normalize ip authorization flag.
     *
     * @return bool
     */
    private function isAuthorizedIpEnabled(): bool
    {
        $rawValue = $this->configHelper->get(ConfigHelper::AUTHORIZED_IP_ENABLED);

        if (is_bool($rawValue)) {
            return $rawValue;
        }

        if (is_int($rawValue) || is_float($rawValue)) {
            return (int) $rawValue === 1;
        }

        if (is_string($rawValue)) {
            return in_array(
                strtolower(trim($rawValue)),
                ['1', 'true', 'yes', 'on'],
                true
            );
        }

        return false;
    }

    /**
     * Check if token is correct
     *
     * @param string $token store token
     * @param integer $storeId Magento store id
     *
     * @return boolean
     */
    public function checkToken(string $token, int $storeId = 0): bool
    {
        return $token === $this->configHelper->getToken($storeId);
    }

    /**
     * Check if current IP is authorized
     *
     * @return boolean
     */
    public function checkIp(): bool
    {
        $authorizedIps = array_merge($this->configHelper->getAuthorizedIps(), $this->ipsLengow);
        $authorizedIps[] = $this->getServerIp();
        return in_array($this->getRemoteIp(), $authorizedIps, true);
    }

    /**
     * Get server IP
     *
     * @return string
     */
    public function getServerIp(): string
    {
        return (string) $this->serverAddress->getServerAddress();
    }

    /**
     * Get remote IP
     *
     * @return string
     */
    public function getRemoteIp(): string
    {
        return (string) $this->_remoteAddress->getRemoteAddress();
    }

    /**
     * Get plugin version
     *
     * @return string
     */
    public function getPluginVersion(): string
    {
        $modulePath = $this->moduleDir->getDir(self::MODULE_NAME);

        if (!file_exists($modulePath . '/composer.json')) {
            return '';
        }
        $composerJson = json_decode(
            file_get_contents($modulePath . '/composer.json'),
            true
        );

        return $composerJson['version'] ?? '';
    }

    /**
     * Get Magento version
     *
     * @return string
     */
    public function getMagentoVersion(): string
    {
        return (string) $this->productMetadata->getVersion();
    }
}
