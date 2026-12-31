<?php
/**
 * Plugin Name: CloudCusp Mailer - CRM & Marketing Solution 
 * Plugin URI: https://cloudcusp.com/mailer
 * Description: A comprehensive CRM & marketing solution for WordPress with email, push notifications, automation, analytics, and more.
 * Version: 2.2.3
 * Author: CLOUDCUSP
 * Author URI: https://cloudcusp.com
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: ccsp-mailer
 * Domain Path: /languages
 * Requires at least: 6.4
 * Requires PHP: 8.0
 * 
 */

                        
if (!defined('ABSPATH')) {
    exit;
}

                                                                               
                                                                
                                                                               
                                                                               
                                                                               
                                                                                
                                                                              
  
                                                                             
                                                                             
                                                                              
                                                                           
  
                                                                              
                                                                                
                                                                               
                                             
  
                                                                              
                                                                       
                                                                               
if (!defined('CCSP_MAILER_FREE_ACTIVE')) {
    define('CCSP_MAILER_FREE_ACTIVE', true);
}

   
                                                         
  
                                                                        
                                                                             
                                                                                
                                                                               
                                                                
  
               
   
function ccsp_mailer_free_define_constants() {
    if (defined('CCSP_MAILER_PLUGIN_DIR')) {
        return;                                                            
    }

                       
    define('CCSP_MAILER_VERSION', '2.2.3');                                        
    define('CCSP_MAILER_PLUGIN_DIR', plugin_dir_path(__FILE__));
    define('CCSP_MAILER_PLUGIN_URL', plugin_dir_url(__FILE__));

                                                                             
                                                                                
                                                                         
                               
    define('CCSP_MAILER_PLUGIN_ENTRY', __FILE__);
    define('CCSP_MAILER_PLUGIN_BASENAME', plugin_basename(__FILE__));

                                                                                  
                                                                   
      
                                                                               
                                                                         
                                                                             
                                                                    
                                 
                                                                              
                                                                                
                                                                               
                                                                         
                                                    
      
                                                                             
                                                       
                                                                                  
    define('CCSP_MAILER_DB_VERSION_FREE', 1);
    define('CCSP_MAILER_DB_VERSION_PRO', 1);

                                                                                 
                                                       
                                                                             

       
    define('CCSP_MAILER_PROD', true);                              

    if (!defined('CCSP_MAILER_ISPRO')) {
          
                                                                                                                                                                                                                       
                                                                                   
                                                                                   
                                                                                     
                                                                                     
                                                                                     
                                                                                     
                                                                                   
                                                                                   
                                                                                     
                                                                                     
                                                                                   
                                                                                   
                                                                                                                                                                                                                       
          
        define('CCSP_MAILER_ISPRO', false);                                             
    }

      
    define('CCSP_MAILER_BASE_DIR', 
        CCSP_MAILER_PROD 
            ? CCSP_MAILER_PLUGIN_DIR . 'base_ccsp/'
            : CCSP_MAILER_PLUGIN_DIR
    );

    define('CCSP_MAILER_BASE_URL', 
        CCSP_MAILER_PROD 
            ? CCSP_MAILER_PLUGIN_URL . 'base_ccsp/'
            : CCSP_MAILER_PLUGIN_URL
    );

      
    define('CCSP_MAILER_INCLUDES_DIR', CCSP_MAILER_BASE_DIR . 'includes/');
    define('CCSP_MAILER_ADMIN_DIR', CCSP_MAILER_BASE_DIR . 'admin/');
    define('CCSP_MAILER_PUBLIC_DIR', CCSP_MAILER_BASE_DIR . 'public/');
    define('CCSP_MAILER_UPDATER_DIR', CCSP_MAILER_BASE_DIR . 'updater/');



    define('CCSP_MAILER_INCLUDES_URL', CCSP_MAILER_BASE_URL . 'includes/');
    define('CCSP_MAILER_ADMIN_URL', CCSP_MAILER_BASE_URL . 'admin/');
    define('CCSP_MAILER_PUBLIC_URL', CCSP_MAILER_BASE_URL . 'public/');
    define('CCSP_MAILER_UPDATER_URL', CCSP_MAILER_BASE_URL . 'updater/');

                        
    define('CCSP_MAILER_PACKAGE_DIR', CCSP_MAILER_PLUGIN_DIR . 'package/');
    define('CCSP_MAILER_PACKAGE_URL', CCSP_MAILER_BASE_URL . 'package/');


                           
    define('CCSP_MAILER_DEBUG_MODE', defined('CCSP_MAILER_PROD') && CCSP_MAILER_PROD === true ? true : false);
}

   
                                                         
  
                                                                             
                                                                              
  
                                                                               
                                                                                
                                                                    
  
                                                              
   

function ccsp_mailer_free_init_file() {
    ccsp_mailer_free_define_constants();

                              
                                                                
                                                             
         
    if (CCSP_MAILER_PROD) {
                                                                              
                                                                    
        $runtime = (
            defined('CCSP_MAILER_ISPRO')
            && CCSP_MAILER_ISPRO === true
        )
            ? 'app_init_pro.php'
            : 'app_init_core.php';

        $tier_file = CCSP_MAILER_INCLUDES_DIR . $runtime;

        $file = is_file($tier_file)
            ? $tier_file
            : CCSP_MAILER_INCLUDES_DIR . 'app_init.php';
    }
    
    else {
                                                                  
        $runtime = (defined('CCSP_MAILER_ISPRO') && CCSP_MAILER_ISPRO)
            ? 'app_init_pro.php'
            : 'app_init_core.php';

        $file = CCSP_MAILER_INCLUDES_DIR . $runtime;

                                                                    
        if (!is_file($file)) {
            $file = CCSP_MAILER_INCLUDES_DIR . 'app_init.php';
        }
    }

    if (!is_file($file)) {
        wp_die(
            esc_html('CloudCusp Mailer runtime is missing: ' . basename($file)),
            esc_html('CloudCusp Mailer could not start'),
            array('back_link' => true)
        );
    }

    return $file;
}
   
                                                     
  
                                                                             
  
                   
   
function ccsp_mailer_free_requirement_errors() {
    $errors = array();

    if (!function_exists('get_file_data')) {
        $errors[] = __(
            'CloudCusp Mailer could not read its PHP and WordPress requirements. The plugin has not been loaded.',
            'ccsp-mailer'
        );

        return $errors;
    }

    $headers = get_file_data(
        __FILE__,
        array(
            'RequiresPHP' => 'Requires PHP',
            'RequiresWP'  => 'Requires at least',
        ),
        'plugin'
    );

    $required_php = isset($headers['RequiresPHP'])
        ? trim((string) $headers['RequiresPHP'])
        : '';

    $required_wp = isset($headers['RequiresWP'])
        ? trim((string) $headers['RequiresWP'])
        : '';

                                                               
    $valid_version_pattern = '/^\d+(?:\.\d+)*$/';

    if (
        $required_php === ''
        || !preg_match($valid_version_pattern, $required_php)
    ) {
        $errors[] = __(
            'CloudCusp Mailer could not read a valid "Requires PHP" value from its plugin header. The plugin has not been loaded.',
            'ccsp-mailer'
        );
    } elseif (version_compare(PHP_VERSION, $required_php, '<')) {
        $errors[] = sprintf(
            /* translators: 1: installed PHP version, 2: required PHP version */
            __('This plugin requires PHP %2$s or newer. Your server is running PHP %1$s.', 'ccsp-mailer'),
            PHP_VERSION,
            $required_php
        );
    }

    if (
        $required_wp === ''
        || !preg_match($valid_version_pattern, $required_wp)
    ) {
        $errors[] = __(
            'CloudCusp Mailer could not read a valid "Requires at least" value from its plugin header. The plugin has not been loaded.',
            'ccsp-mailer'
        );
    } elseif (!function_exists('get_bloginfo')) {
        $errors[] = __(
            'CloudCusp Mailer could not determine the installed WordPress version. The plugin has not been loaded.',
            'ccsp-mailer'
        );
    } else {
        $wordpress_version = (string) get_bloginfo('version');

        if (
            $wordpress_version === ''
            || version_compare($wordpress_version, $required_wp, '<')
        ) {
            $errors[] = sprintf(
                /* translators: 1: installed WordPress version, 2: required WordPress version */
                __('This plugin requires WordPress %2$s or newer. This site is running WordPress %1$s.', 'ccsp-mailer'),
                $wordpress_version !== '' ? $wordpress_version : __('an unknown version', 'ccsp-mailer'),
                $required_wp
            );
        }
    }

    return $errors;
}

   
                                                                           
  
               
   
function ccsp_mailer_free_check_requirements_on_activation() {
    $errors = ccsp_mailer_free_requirement_errors();

    if (empty($errors)) {
        return;
    }

    wp_die(
        wp_kses_post(implode('<br>', array_map('esc_html', $errors))),
        esc_html__('CloudCusp Mailer requirements not met', 'ccsp-mailer'),
        array('back_link' => true)
    );
}

   
                                
  
                                                                             
                                                                            
                                                                             
  
               
   
function ccsp_mailer_free_activate() {
    if (defined('CCSP_MAILER_PRO_ACTIVE')) {
        return;                                                   
    }

    require_once ccsp_mailer_free_init_file();

    if (class_exists('CCSP_Mailer_Plugin')) {
        CCSP_Mailer_Plugin::get_instance()->activate();
    }
}

   
                                  
  
                                                                            
                                                                             
                                                                            
                                                               
  
               
   
function ccsp_mailer_free_deactivate() {
    if (defined('CCSP_MAILER_PRO_ACTIVE')) {
        return;                                             
    }

    require_once ccsp_mailer_free_init_file();

    if (class_exists('CCSP_Mailer_Plugin')) {
        CCSP_Mailer_Plugin::get_instance()->deactivate();
    }
}

   
                                                               
  
                                                                          
                                                                             
                                                                                 
                                                                    
                                              
  
                                                                  
                                                                            
  
               
   
function ccsp_mailer_free_boot() {
    if (defined('CCSP_MAILER_PRO_ACTIVE')) {
        return;                                              
    }

    require_once ccsp_mailer_free_init_file();

    if (class_exists('CCSP_Mailer_Plugin')) {
        CCSP_Mailer_Plugin::get_instance();
    }
}

   
                                                                               
  
                                                                             
                                                                           
                                                                             
                                                                              
                                                                              
              
  
               
   
function ccsp_mailer_free_dormant_notice() {
    if (!defined('CCSP_MAILER_PRO_ACTIVE')) {
        return;
    }

    if (!current_user_can('manage_options')) {
        return;
    }

    echo '<div class="notice notice-info is-dismissible"><p>';
    echo '<strong>' . esc_html__('CloudCusp Mailer Pro is active.', 'ccsp-mailer') . '</strong> ';
    echo esc_html__('The free version is dormant — all features are currently running through the Pro version. You can keep both plugins activated; deactivating or removing Pro will instantly reactivate the free version.', 'ccsp-mailer');
    echo '</p></div>';
}

                                                                           
register_activation_hook(__FILE__, 'ccsp_mailer_free_check_requirements_on_activation');

$ccsp_mailer_free_requirement_errors = ccsp_mailer_free_requirement_errors();

if (!empty($ccsp_mailer_free_requirement_errors)) {
    add_action('admin_notices', function () use ($ccsp_mailer_free_requirement_errors) {
        if (!current_user_can('activate_plugins')) {
            return;
        }

        echo '<div class="notice notice-error"><p>';
        echo esc_html__('CloudCusp Mailer cannot run because this site does not meet its requirements:', 'ccsp-mailer');
        echo '</p><ul>';

        foreach ($ccsp_mailer_free_requirement_errors as $error) {
            echo '<li>' . esc_html($error) . '</li>';
        }

        echo '</ul></div>';
    });

    return;
}

                                                                           
                                                                           
register_activation_hook(__FILE__, 'ccsp_mailer_free_activate');
register_deactivation_hook(__FILE__, 'ccsp_mailer_free_deactivate');

                                                                              
                                                                              
add_action('plugins_loaded', 'ccsp_mailer_free_boot', 0);