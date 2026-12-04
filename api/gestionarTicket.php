<?php
header("Content-Type: application/json");
date_default_timezone_set("America/Argentina/Buenos_Aires");
require_once "conexion.php";

$datos = json_decode(file_get_contents("php://input"), true);

if (!$datos || empty($datos["id"])) {
    echo json_encode(["exito" => false, "mensaje" => "Falta el ID del ticket."]);
    exit;
}

$idTicketReal = (int) preg_replace('/[^0-9]/', '', $datos["id"]);
if ($idTicketReal <= 0) {
    echo json_encode(["exito" => false, "mensaje" => "ID de ticket inválido."]);
    exit;
}

$estado      = $datos["estado"] ?? "Pendiente";
$urgencia    = $datos["urgencia"] ?? "Bajo";
$asignado    = trim($datos["asignado"] ?? "");
$dniModifica = $datos["dniTecnico"] ?? null; // Siempre es el usuario logueado que editó

if (!$dniModifica) {
    echo json_encode(["exito" => false, "mensaje" => "Error: No se identificó el usuario que realiza la modificación."]);
    exit;
}

try {
    // 1. Buscar el DNI del técnico asignado (si no es "Sin asignar")
    $dniAsignado = null;
    $nombreMostrar = "Sin asignar";

    if ($asignado !== "" && strcasecmp($asignado, "Sin asignar") !== 0) {
        $stmtTec = $pdo->prepare("SELECT DNI_E, Nom_E FROM empleados WHERE DNI_E = ? OR Nom_E = ?");
        $stmtTec->execute([$asignado, $asignado]);
        $tecnico = $stmtTec->fetch();

        if (!$tecnico) {
            echo json_encode(["exito" => false, "mensaje" => "Error: No se encontró el empleado '$asignado'."]);
            exit;
        }
        $dniAsignado = $tecnico["DNI_E"];
        $nombreMostrar = $tecnico["Nom_E"];
    }

    // 2. Actualizar urgencia y técnico asignado en la tabla ticket
    $stmtTicket = $pdo->prepare("UPDATE ticket SET Nvl_Urgencia = ?, DNI_E_Asignado = ? WHERE ID_T = ?");
    $stmtTicket->execute([$urgencia, $dniAsignado, $idTicketReal]);

    // 3. Registrar en 'modifica' QUIÉN hizo el cambio (DNI_E_Modifica)
    $sqlModifica = "INSERT INTO modifica (Fecha_Modifica, Hora_modifica, Estado, DNI_E_Modifica, ID_T) 
                    VALUES (CURDATE(), CURTIME(), ?, ?, ?)";
    $stmtModifica = $pdo->prepare($sqlModifica);
    $stmtModifica->execute([$estado, $dniModifica, $idTicketReal]);

    echo json_encode([
        "exito" => true,
        "mensaje" => "¡Ticket #{$idTicketReal} actualizado y asignado a {$nombreMostrar} con éxito!"
    ]);
} catch (Exception $e) {
    echo json_encode(["exito" => false, "mensaje" => "Error al gestionar el ticket: " . $e->getMessage()]);
}
?>