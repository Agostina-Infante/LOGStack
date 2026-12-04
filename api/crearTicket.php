<?php
header("Content-Type: application/json");
date_default_timezone_set("America/Argentina/Buenos_Aires");
require_once "conexion.php";

$datos = json_decode(file_get_contents("php://input"), true);

if (!$datos || empty(trim($datos["titulo"] ?? ""))) {
    echo json_encode(["exito" => false, "mensaje" => "Error: Debe ingresar un asunto o descripción breve."]);
    exit;
}

try {
    $solicitante = trim($datos["solicitante"] ?? "");
    $stmtEmp = $pdo->prepare("SELECT DNI_E FROM empleados WHERE Nom_E = ?");
    $stmtEmp->execute([$solicitante]);  
    $empleado = $stmtEmp->fetch();
    $dniEmpleado = $empleado ? $empleado["DNI_E"] : 1111111;

    $idP = !empty($datos["idProyecto"]) ? (int)$datos["idProyecto"] : 1;

    $urgenciasValidas = ["Bajo", "Medio", "Urgente"];
    $urgencia = in_array($datos["urgencia"] ?? "", $urgenciasValidas, true)
        ? $datos["urgencia"]
        : "Bajo";

    $tipo = trim($datos["tipo"] ?? "Hardware");
    $titulo = trim($datos["titulo"]);
    $descCuerpo = trim($datos["descripcion"] ?? "");
    $detalle = trim($datos["detalle"] ?? "");

    $textoBase = $titulo . ($descCuerpo !== "" ? " — " . $descCuerpo : "");
    $descripcionFinal = $textoBase . " [[DET:" . $detalle . "]]";

    $sql = "INSERT INTO ticket (DNI_E, Descripcion, Nvl_Urgencia, Tipo_Prob, Fecha_Creacion, ID_P) 
            VALUES (?, ?, ?, ?, CURDATE(), ?)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        $dniEmpleado,
        $descripcionFinal,
        $urgencia,
        $tipo,
        $idP
    ]);

    $idNuevoID = $pdo->lastInsertId();

    echo json_encode([
        "exito" => true,
        "id" => (int)$idNuevoID,
        "mensaje" => "¡Ticket TK-0{$idNuevoID} registrado con éxito en MySQL!"
    ]);
} catch (Exception $e) {
    echo json_encode(["exito" => false, "mensaje" => "Error al registrar ticket: " . $e->getMessage()]);
}
?>