<?php
// CONEXION/conexion.php

$host = 'localhost';
$port = '3312';
$usuario = 'root';
$password = '30910864';
$base_de_datos = 'BAKTUN_SEGURITY';

// Nueva conexión usando MySQLi orientado a objetos
$conexion = new mysqli($host, $usuario, $password, $base_de_datos, $port);

// Verifica la conexión
if ($conexion->connect_error) {
    die('Error de conexión: (' . $conexion->connect_errno . ') ' . $conexion->connect_error);
}

// Si quieres retornar la conexión como función:
function obtenerConexion() {
    global $host, $usuario, $password, $base_de_datos, $port;
    $conexion = new mysqli($host, $usuario, $password, $base_de_datos, $port);
    if ($conexion->connect_error) {
        die('Error de conexión: (' . $conexion->connect_errno . ') ' . $conexion->connect_error);
    }
    return $conexion;
}
?>
