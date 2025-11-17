<?php
/**
 * Archivo de Conexión a la Base de Datos
 * * Define los parámetros de conexión y crea la instancia de PDO.
 * Este archivo se incluirá en todas las páginas que necesiten
 * interactuar con la base de datos.
 */

// --- Parámetros de Conexión ---
// (Modifica estos valores con los de tu servidor local o de producción)

$host = 'localhost';    // O la IP de tu servidor de BD (ej. 127.0.0.1)
$db   = 'NexoEscolarDB'; // El nombre de la base de datos que creaste
$user = 'root';         // Tu usuario de MySQL
$pass = 'Jun2003';             // Tu contraseña de MySQL (a menudo vacía en XAMPP/WAMP)
$charset = 'utf8mb4';   // El set de caracteres (utf8mb4 es el estándar moderno)

// --- Configuración de PDO ---

// DSN (Data Source Name): Define el tipo de driver, host, dbname y charset
$dsn = "mysql:host=$host;dbname=$db;charset=$charset";

// Opciones de configuración para la conexión PDO
$options = [
    // 1. Modo de Error: Lanza excepciones en lugar de E_WARNINGs
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    
    // 2. Modo de Fetch: Devuelve los resultados como arrays asociativos (ej. $fila['nombre'])
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    
    // 3. Desactiva la emulación de "prepared statements" para usar los nativos de MySQL
    PDO::ATTR_EMULATE_PREPARES   => false,
];

// --- Creación de la Instancia PDO ---

try {
    /**
     * @var PDO $pdo
     * Esta es la variable principal que usarás para todas tus consultas.
     */
    $pdo = new PDO($dsn, $user, $pass, $options);

} catch (\PDOException $e) {
    // Si la conexión falla, detiene la ejecución y muestra el error.
    // (En un entorno de producción, deberías registrar este error y mostrar un mensaje amigable)
    echo "Error de conexión a la base de datos: " . $e->getMessage();
    exit; // Detiene el script
}

// ¡Si el script llega hasta aquí, la conexión fue exitosa!
// No necesitas cerrar esta etiqueta PHP (