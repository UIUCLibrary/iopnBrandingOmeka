<?php
/**
 * Copyright (c) 2026 Board of Trustees of the University of Illinois.
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 */

namespace IopnBranding;

use IopnBranding\Form\ConfigForm;
use IopnBranding\View\Helper\Branding;
use Laminas\EventManager\Event;
use Laminas\EventManager\SharedEventManagerInterface;
use Laminas\Http\PhpEnvironment\Response as PhpResponse;
use Laminas\Loader\AutoloaderFactory;
use Laminas\Mvc\Controller\AbstractController;
use Laminas\Mvc\MvcEvent;
use Laminas\ServiceManager\ServiceLocatorInterface;
use Laminas\View\Renderer\PhpRenderer;
use Omeka\Module\AbstractModule;
use Omeka\Settings\Settings as SettingsStorage;

/**
 * University of Illinois branding for public Omeka S sites.
 *
 * Every public page of every site gets the university header as the first
 * element inside <body> and the university footer as the last, whatever theme
 * the site uses. The module overrides no theme or core templates, so the
 * theme's own header and footer (and the "Powered by Omeka S" footer the
 * university footer sits above) keep working, and its stylesheet is scoped to
 * the markup it inserts.
 *
 * Pages are adjusted after the whole layout has been rendered, so a theme
 * cannot place or drop the branding.
 */
class Module extends AbstractModule
{
    public function getConfig()
    {
        return include __DIR__ . '/config/module.config.php';
    }

    /**
     * Omeka's default autoloader appends the PHP namespace to the module
     * directory, which only works when the directory is spelled exactly like
     * the namespace. Omeka also derives the module id from the directory, so
     * installations that use the lower-case directory name (the repository
     * name, as PKP plugins do) would not find the classes on a
     * case-sensitive filesystem. Point the namespace at the real directory.
     */
    public function getAutoloaderConfig()
    {
        return [
            'Laminas\Loader\StandardAutoloader' => [
                'namespaces' => [
                    __NAMESPACE__ => __DIR__ . '/src',
                ],
            ],
        ];
    }

    public function onBootstrap(MvcEvent $event): void
    {
        parent::onBootstrap($event);

        if (!$event->getApplication()->getServiceManager()->get('Omeka\Status')->isSiteRequest()) {
            return;
        }

        // Only rendered pages are branded: the same routes can return API and
        // file responses, which must stay untouched.
        $event->getApplication()->getEventManager()->attach(MvcEvent::EVENT_RENDER, [$this, 'addBranding'], -10000);
    }

    public function attachListeners(SharedEventManagerInterface $sharedEventManager): void
    {
        // Every site controller triggers this from the layout template, so the
        // wildcard catches pages, items, browse routes and module routes alike.
        $sharedEventManager->attach('*', 'view.layout', [$this, 'addPublicAssets']);
    }

    public function install(ServiceLocatorInterface $services): void
    {
        $this->registerSelfAutoloader();

        /** @var SettingsStorage $storage */
        $storage = $services->get('Omeka\Settings');
        foreach (Settings::DEFAULT_SETTINGS as $name => $default) {
            $storage->set(Settings::key($name), $default);
        }
    }

    public function uninstall(ServiceLocatorInterface $services): void
    {
        $this->registerSelfAutoloader();

        /** @var SettingsStorage $storage */
        $storage = $services->get('Omeka\Settings');
        foreach (array_keys(Settings::DEFAULT_SETTINGS) as $name) {
            $storage->delete(Settings::key($name));
        }
    }

    /**
     * Register this module's autoloader before install() or uninstall() uses
     * any class from src/.
     *
     * Omeka does not do it for us. ModuleManagerFactory only calls
     * require_once on a module's Module.php when its row is active, so a module
     * that is being installed for the first time is never handed to Laminas's
     * AutoloaderListener, which is the only caller of getAutoloaderConfig().
     * Manager::getModuleObject() then falls back to a bare
     * `new "<dir>\Module"`, and any reference to Settings, CampusFooter or
     * ConfigForm from install() fails with "Class not found".
     *
     * Beware the false negative when testing this. If the module has been
     * active at any point in the current process, the classes are already
     * loaded and class_exists() says yes even though nothing would have
     * registered the autoloader on a cold install. Reproduce on a fresh
     * process and a fresh database, or you will conclude the bug is fixed.
     *
     * Registration is guarded because install() and uninstall() both call
     * this, and AutoloaderFactory would otherwise stack a second StandardAutoloader
     * on each call.
     */
    private function registerSelfAutoloader(): void
    {
        static $registered = false;
        if ($registered) {
            return;
        }

        $config = $this->getAutoloaderConfig();
        if (!$config) {
            return;
        }

        AutoloaderFactory::factory($config);
        $registered = true;
    }

    /**
     * The configuration form. Core supplies the <form> element, the CSRF
     * token and the save button around whatever this returns.
     */
    public function getConfigForm(PhpRenderer $view): string
    {
        /** @var Settings $settings */
        $settings = $this->getServiceLocator()->get(Settings::class);

        $form = new ConfigForm('iopn-branding-settings');
        $form->init();
        $form->setData($settings->toArray());

        return $view->formCollectionElementGroups($form);
    }

    /**
     * Save the settings, or leave the administrator on the configuration form
     * with the invalid fields marked.
     */
    public function handleConfigForm(AbstractController $controller): bool
    {
        /** @var Settings $settings */
        $settings = $this->getServiceLocator()->get(Settings::class);

        $form = new ConfigForm('iopn-branding-settings');
        $form->init();
        $form->setData((array) $controller->params()->fromPost());

        if (!$form->isValid()) {
            $controller->messenger()->addErrors($form->getMessages());
            return false;
        }

        $settings->save($form->getData());
        return true;
    }

    /**
     * Add the module's styles and scripts to a public page.
     */
    public function addPublicAssets(Event $event): void
    {
        /** @var PhpRenderer $view */
        $view = $event->getTarget();
        if (!$view->status()->isSiteRequest()) {
            return;
        }
        /** @var Branding $helper */
        $helper = $view->plugin('branding');
        $branding = $helper->data();

        // The Toolkit script upgrades <ilw-header> and <ilw-footer> on load; its
        // stylesheet draws the light-DOM fallback until then, and is all the
        // static mode needs.
        $view->headLink()->appendStylesheet(Settings::toolkitUrl('css'));
        $view->headScript()->appendFile(Settings::toolkitUrl('js'), 'module');

        $view->headLink()->appendStylesheet($view->assetUrl('css/iopn-branding.css', Settings::moduleId()));

        foreach ($branding['faviconLinks'] as $href) {
            $type = strtolower(pathinfo($href, PATHINFO_EXTENSION));
            $view->headLink(['rel' => 'icon', 'type' => 'image/' . $type, 'href' => $href]);
        }
    }

    /**
     * Insert the university header and footer into the rendered page.
     */
    public function addBranding(MvcEvent $event): void
    {
        $response = $event->getResponse();
        if (!$response instanceof PhpResponse || 200 !== $response->getStatusCode()) {
            return;
        }
        $contentType = (string) $response->getHeaders()->get('Content-Type');
        if ('' !== $contentType && false === stripos($contentType, 'html')) {
            return;
        }

        /** @var Branding $branding */
        $branding = $event->getApplication()->getServiceManager()->get('ViewHelperManager')->get('branding');
        $content = BrandingInjector::inject(
            (string) $response->getContent(),
            $branding->header(),
            $branding->footer(),
            Settings::MODE_NONE === $branding->data()['mode']
        );
        if (null !== $content) {
            $response->setContent($content);
        }
    }
}
