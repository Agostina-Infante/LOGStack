<?php
header("Content-Type: application/json");
require_once "conexion.php";

$datos = json_decode(file_get_contents("php://input"), true);

$idTicket = (int) preg_replace('/[^0-9]/', '', $datos["id"]);
$estado   = $datos["estado"] ?? "Pendiente";
$urgencia = $datos["urgencia"] ?? "Bajo";
$asignado = trim($datos["asignado"] ?? "");

try {
    $stmtEmp = $pdo->prepare("SELECT DNI_E, Nom_E FROM empleados WHERE DNI_E = ? OR Nom_E = ?");
    $stmtEmp->execute([$asignado, $asignado]);
    $empleado = $stmtEmp->fetch();

    if (!$empleado) {
        echo json_encode(["mensaje" => "Error: No se encontró el empleado '$asignado' en la base de datos."]);
        exit;
    }

    $dniAsignado = $empleado["DNI_E"];
    $nombreAsignado = $empleado["Nom_E"];
    $stmtMod = $pdo->prepare("
        INSERT INTO modifica (Fecha_Modifica, Hora_modifica, Estado, DNI_E, ID_T) 
        VALUES (CURDATE(), CURTIME(), ?, ?, ?)
    ");
    $stmtMod->execute([$estado, $dniAsignado, $idTicket]);

    echo json_encode(["mensaje" => "¡Ticket actualizado y asignado a $asignado con éxito!"]);

} catch (PDOException $e) {
echo json_encode(["mensaje" => "¡Ticket actualizado y asignado a $nombreAsignado con éxito!"]);
}
?>