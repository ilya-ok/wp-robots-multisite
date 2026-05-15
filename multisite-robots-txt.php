<?php
/*
Plugin Name: IT Multisite Robots.txt Generator
Plugin URI: https://example.com
Description: Плагин для создания индивидуальных файлов robots.txt для мультисайтовых и одиночных установок WordPress. Позволяет задавать общие правила и индивидуальные правила, включая Host и Sitemap, для каждого сайта.
Version: 1.0
Author: IT
Author URI: https://x.ai
License: GPL2
Network: true
*/

// Проверяем, что плагин запущен внутри WordPress
if (!defined('ABSPATH')) {
    exit; // Защита от прямого доступа
}

// Подключаем файлы классов
require_once plugin_dir_path(__FILE__) . 'classes/class-multisite-robots-main.php';
require_once plugin_dir_path(__FILE__) . 'classes/class-multisite-robots-settings.php';
require_once plugin_dir_path(__FILE__) . 'classes/class-multisite-robots-generator.php';

// Запускаем основной класс
Multisite_Robots_Main::get_instance();
?>