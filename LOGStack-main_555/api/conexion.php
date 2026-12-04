<?php
$host = "127.0.0.1";
$db   = "gestion_de_reportes";
$user = "root";
$pass = "";
$charset = "utf8mb4";

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    //Si ocurre un error en una consulta SQL 
    // PHP detiene el código y lanza una alerta clara en lugar de fallar en silencio.
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, 

    //Hace que cuando pidas filas a la base de datos, 
    //te las devuelva ordenadas por el nombre de cada columna 
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,

    //Obliga a que las consultas preparadas se ejecuten de forma nativa en MySQL
    // lo que protege al sistema contra ataques de inyección SQL 
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
    echo json_encode(["exito" => false, "mensaje" => "Error de conexión: " . $e->getMessage()]);
    exit;
}
?>
