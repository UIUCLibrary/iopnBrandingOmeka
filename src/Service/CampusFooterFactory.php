<?php
namespace IopnBranding\Service;

use IopnBranding\CampusFooter;
use Laminas\ServiceManager\Factory\FactoryInterface;
use Psr\Container\ContainerInterface;

class CampusFooterFactory implements FactoryInterface
{
    public function __invoke(ContainerInterface $services, $requestedName, array $options = null)
    {
        return new CampusFooter($services->get('Omeka\HttpClient'));
    }
}
