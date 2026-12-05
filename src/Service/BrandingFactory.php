<?php
namespace IopnBranding\Service;

use IopnBranding\CampusFooter;
use IopnBranding\Settings;
use IopnBranding\View\Helper\Branding;
use Laminas\ServiceManager\Factory\FactoryInterface;
use Omeka\Settings\Settings as SettingsStorage;
use Psr\Container\ContainerInterface;

class BrandingFactory implements FactoryInterface
{
    public function __invoke(ContainerInterface $services, $requestedName, array $options = null)
    {
        $campusFooter = new CampusFooter($services->get('Omeka\HttpClient'));
        /** @var SettingsStorage $storage */
        $storage = $services->get('Omeka\Settings');

        $branding = new Branding(
            $services->get(Settings::class),
            $campusFooter,
            function (string $operation, array $value = null) use ($storage) {
                if ('get' === $operation) {
                    return $storage->get(CampusFooter::CACHE_SETTING);
                }
                $storage->set(CampusFooter::CACHE_SETTING, $value);
            }
        );

        return $branding;
    }
}
