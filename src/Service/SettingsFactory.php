<?php
namespace IopnBranding\Service;

use IopnBranding\Settings;
use Laminas\ServiceManager\Factory\FactoryInterface;
use Psr\Container\ContainerInterface;

class SettingsFactory implements FactoryInterface
{
    public function __invoke(ContainerInterface $services, $requestedName, array $options = null)
    {
        return new Settings($services->get('Omeka\Settings'));
    }
}
