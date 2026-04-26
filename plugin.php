<?php

class J2GProductBadgePlugin
{
    /**
     * @var \J2G\ProductBadge\Autoloader
     */
    private $autoloader;

    /**
     * @var string
     */
    private $classesBasePath;

    /**
     * @var \J2G\ProductBadgePlugin
     */
    private static $instance = null;

    /**
     * @var string
     */
    private $pluginDir;

    /**
     * @var string
     */
    private static $relativePath;

    /**
     * @var \J2G\ProductBadge\FileUploader
     */
    private $fileUploader;

    /**
    * Constructor
    */
    private function __construct()
    {
        $this->pluginDir = plugin_dir_path(J2G_PRODUCT_BADGE_PLUGIN_FILE);
        $this->classesBasePath = trailingslashit($this->getPluginPath('includes'));

        register_activation_hook(J2G_PRODUCT_BADGE_PLUGIN_FILE, array( $this, 'activate' ));
        register_deactivation_hook(J2G_PRODUCT_BADGE_PLUGIN_FILE, array( $this, 'deactivate' ));
    }

    /**
     * @return \J2GProductBadgePlugin
     */
    public static function getInstance()
    {
        if (! isset(self::$instance)) {

            self::$instance = new self();
            self::$instance->afterConstruct();
        }
        return self::$instance;
    }

    /**
     * @return void
     */
    public function activate(): void
    {
    }

    /**
     * @return void
     */
    public function deactivate(): void
    {
    }

    /**
     * add Include Files
     *
     * @return void
     */
    public function includeFiles(): void
    {
        $this->requireOnce('includes/class-autoloader.php');
        $this->requireOnce('includes/admin/class-admin-menu.php');
        $this->requireOnce('includes/class-product-attribute.php');
        $this->requireOnce('includes/class-product.php');
        
    }

    /**
     * @return string $relativePath
     *
     * @return void
     */
    protected function requireOnce(string $relativePath): void
    {
        require_once $this->getPluginPath($relativePath);
    }

    /**
     * Retrieve full path for the relative to plugin root path.
     *
     * @param string $relativePath
     *
     * @return string
     */
    public function getPluginPath(string $relativePath = ''): string
    {
        return $this->pluginDir . $relativePath;
    }
    
    /**
     * @return void
     */
    protected function afterConstruct(): void
    {
        $this->includeFiles();

        $globalNamespace = 'J2G\ProductBadge\\';
        $this->autoloader = new \J2G\ProductBadge\Autoloader($globalNamespace, $this->classesBasePath);

        new \J2G\ProductBadge\AdminMenu();
        new \J2G\ProductBadge\Product();
        new \J2G\ProductBadge\ProductAttribute();
        
    }
}
    
J2GProductBadgePlugin::getInstance();

/**
 *
 * @return \J2GProductBadgePlugin
 */
function J2GPBP()
{
    return J2GProductBadgePlugin::getInstance();
}