<?php
/**
 * Основной класс плагина (Singleton)
 */
class Multisite_Robots_Main {
    private static $instance = null;

    /**
     * Получение экземпляра класса (Singleton)
     */
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Приватный конструктор
     */
    private function __construct() {
        // Инициализация настроек
        Multisite_Robots_Settings::get_instance();
        // Инициализация генератора robots.txt
        Multisite_Robots_Generator::get_instance();
    }
}
?>