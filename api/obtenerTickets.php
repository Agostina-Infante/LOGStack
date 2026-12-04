<?php
header("Content-Type: application/json");
date_default_timezone_set("America/Argentina/Buenos_Aires");
require_once "conexion.php";

try {
    $sql = "SELECT 
                t.ID_T AS id,
                t.Tipo_Prob AS tipo,
                t.Descripcion AS texto_crudo,
                t.Nvl_Urgencia AS urgencia,
                t.ID_P AS id_proyecto,
                p.Nom_P AS nombre_proyecto,
                COALESCE(e.Nom_E, 'Desconocido') AS solicitante,
                COALESCE(e_asig.Nom_E, 'Sin asignar') AS asignado,
                COALESCE(
                    (SELECT CONCAT(emp.Nom_E, ' (', DATE_FORMAT(m.Fecha_Modifica, '%d/%m/%Y'), ' ', TIME_FORMAT(m.Hora_modifica, '%H:%i'), ')')
                     FROM modifica m 
                     JOIN empleados emp ON m.DNI_E_Modifica = emp.DNI_E 
                     WHERE m.ID_T = t.ID_T 
                     ORDER BY m.Fecha_Modifica DESC, m.Hora_modifica DESC 
                     LIMIT 1),
                    'Sin modificaciones'
                ) AS modificado_por,
                t.Fecha_Creacion,
                COALESCE(
                    (SELECT m.Estado 
                     FROM modifica m 
                     WHERE m.ID_T = t.ID_T 
                     ORDER BY m.Fecha_Modifica DESC, m.Hora_modifica DESC 
                     LIMIT 1),
                    'Pendiente'
                ) AS estado,
                CASE 
                    WHEN COALESCE(
                        (SELECT m.Estado 
                         FROM modifica m 
                         WHERE m.ID_T = t.ID_T 
                         ORDER BY m.Fecha_Modifica DESC, m.Hora_modifica DESC 
                         LIMIT 1),
                        'Pendiente'
                    ) <> 'Resuelto'
                    AND DATEDIFF(
                        CURDATE(),
                        COALESCE(
                            (SELECT MAX(m.Fecha_Modifica) FROM modifica m WHERE m.ID_T = t.ID_T),
                            t.Fecha_Creacion
                        )
                    ) > 3
                    THEN 1
                    ELSE 0
                END AS estancado
            FROM ticket t
            LEFT JOIN empleados e ON t.DNI_E = e.DNI_E
            LEFT JOIN empleados e_asig ON t.DNI_E_Asignado = e_asig.DNI_E
            LEFT JOIN proyectos p ON t.ID_P = p.ID_P
            ORDER BY t.ID_T DESC";

    $stmt = $pdo->query($sql);
    $filas = $stmt->fetchAll();
    $tickets = [];

    foreach ($filas as $fila) {
        $crudo = $fila["texto_crudo"] ?? "";
        $detalleGuardado = "";

        if (preg_match('/\[\[DET:(.*?)\]\]/', $crudo, $coincidencia)) {
            $detalleGuardado = trim($coincidencia[1]);
            $crudo = trim(preg_replace('/\s*\[\[DET:.*?\]\]/', '', $crudo));
        }

        $partes = explode(" — ", $crudo, 2);
        $titulo = $partes[0];
        $descripcion = $partes[1] ?? $partes[0];

        if ($fila["tipo"] === "Desarrollo") {
            $detalleFinal = $fila["nombre_proyecto"]
                ? $fila["nombre_proyecto"] . " (ID: " . $fila["id_proyecto"] . ")"
                : "Proyecto ID: " . $fila["id_proyecto"];
        } else {
            $detalleFinal = $detalleGuardado !== "" ? $detalleGuardado : "No especificado";
        }

        $tickets[] = [
            "id"             => $fila["id"],
            "tipo"           => $fila["tipo"],
            "titulo"         => $titulo,
            "descripcion"    => $descripcion,
            "urgencia"       => $fila["urgencia"],
            "solicitante"    => $fila["solicitante"],
            "asignado"       => $fila["asignado"],
            "modificadoPor"  => $fila["modificado_por"],
            "detalle"        => $detalleFinal,
            "estancado"      => ((int)$fila["estancado"] === 1),
            "Fecha_Creacion" => $fila["Fecha_Creacion"],
            "estado"         => $fila["estado"]
        ];
    }

    echo json_encode($tickets, JSON_PRETTY_PRINT);
} catch (Exception $e) {
    echo json_encode(["exito" => false, "mensaje" => "Error al obtener los tickets: " . $e->getMessage()]);
}
?>