<?php

namespace App\Repositories;

use App\DTO\CitaDTO;
use App\Database\Database;
use App\Repositories\DAOInterface;
use PDO;

/**
 * CitaDAO — Data Access Object para citas
 */
class CitaDAO implements DAOInterface
{
    private PDO $conn;

    public function __construct()
    {
        $this->conn = Database::getInstance()->getConnection();
    }

    public function findById(int $id): ?CitaDTO
    {
        $stmt = $this->conn->prepare('
            SELECT c.*, 
                   p.id_paciente,
                   u.nombre_apellido AS nombre_paciente,
                   t.nombre          AS nombre_tratamiento,
                   d.id_dentista,
                   ud.nombre_apellido AS nombre_dentista
            FROM citas c
            JOIN pacientes p   ON c.id_paciente   = p.id_paciente
            JOIN usuarios u    ON p.id_usuario     = u.id_usuario
            JOIN tratamientos t ON c.id_tratamiento = t.id_tratamiento
            LEFT JOIN dentistas d  ON c.id_dentista  = d.id_dentista
            LEFT JOIN usuarios ud  ON d.id_usuario   = ud.id_usuario
            WHERE c.id_cita = :id
            LIMIT 1
        ');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        return $row ? CitaDTO::fromArray($row) : null;
    }

    /**
     * Devuelve la fila cruda (array asociativo) de una cita con datos relacionados
     * (paciente, tratamiento, dentista y resumen de pagos). Útil para reportes/PDFs.
     *
     * @param int $id
     * @return array|null
     */
    public function findRawById(int $id): ?array
    {
        $stmt = $this->conn->prepare('SELECT c.id_cita, c.fecha_hora, c.duracion, c.estado, c.notas,
                    u.nombre_apellido  AS nombre_paciente,
                    t.nombre           AS nombre_tratamiento,
                    ud.nombre_apellido AS nombre_dentista,
                    pg.id_pago,
                    pg.monto_pagado,
                    pg.estado_pago
            FROM citas c
            JOIN pacientes pa      ON c.id_paciente    = pa.id_paciente
            JOIN usuarios u        ON pa.id_usuario    = u.id_usuario
            JOIN tratamientos t    ON c.id_tratamiento = t.id_tratamiento
            LEFT JOIN dentistas d  ON c.id_dentista    = d.id_dentista
            LEFT JOIN usuarios ud  ON d.id_usuario     = ud.id_usuario
            LEFT JOIN (
                SELECT id_cita,
                       MAX(id_pago) AS id_pago,
                       SUM(monto) AS monto_pagado,
                       CASE
                           WHEN SUM(monto) > 0 THEN "Abonado"
                           ELSE "Pendiente"
                       END AS estado_pago
                FROM pagos
                WHERE estado != "Anulado"
                GROUP BY id_cita
            ) pg ON c.id_cita = pg.id_cita
            WHERE c.id_cita = :id
            LIMIT 1');

        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch(\PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function findAll(int $limit = 50, int $offset = 0): array
    {
        $stmt = $this->conn->prepare('
            SELECT c.*,
                   u.nombre_apellido  AS nombre_paciente,
                   t.nombre           AS nombre_tratamiento,
                   ud.nombre_apellido AS nombre_dentista
            FROM citas c
            JOIN pacientes p    ON c.id_paciente   = p.id_paciente
            JOIN usuarios u     ON p.id_usuario     = u.id_usuario
            JOIN tratamientos t ON c.id_tratamiento = t.id_tratamiento
            LEFT JOIN dentistas d  ON c.id_dentista = d.id_dentista
            LEFT JOIN usuarios ud  ON d.id_usuario  = ud.id_usuario
            ORDER BY c.fecha_hora DESC
            LIMIT :limit OFFSET :offset
        ');
        $stmt->bindValue(':limit',  $limit,  PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return array_map(
            fn($row) => CitaDTO::fromArray($row),
            $stmt->fetchAll()
        );
    }

    /**
     * Devolver todas las citas como arrays crudos con datos extra del pago asociado
     */
    public function findAllRaw(): array
    {
        $stmt = $this->conn->query("
            SELECT c.id_cita, c.fecha_hora, c.duracion, c.estado, c.notas,
                   u.nombre_apellido  AS nombre_paciente,
                   t.nombre           AS nombre_tratamiento,
                   ud.nombre_apellido AS nombre_dentista,
                   pg.id_pago,
                   pg.monto_pagado,
                   pg.estado_pago
            FROM citas c
            JOIN pacientes pa      ON c.id_paciente    = pa.id_paciente
            JOIN usuarios u        ON pa.id_usuario    = u.id_usuario
            JOIN tratamientos t    ON c.id_tratamiento = t.id_tratamiento
            LEFT JOIN dentistas d  ON c.id_dentista    = d.id_dentista
            LEFT JOIN usuarios ud  ON d.id_usuario     = ud.id_usuario
            LEFT JOIN (
                SELECT id_cita,
                       MAX(id_pago) AS id_pago,
                       SUM(monto) AS monto_pagado,
                       CASE
                           WHEN SUM(monto) > 0 THEN 'Abonado'
                           ELSE 'Pendiente'
                       END AS estado_pago
                FROM pagos
                WHERE estado != 'Anulado'
                GROUP BY id_cita
            ) pg ON c.id_cita = pg.id_cita
            ORDER BY c.fecha_hora DESC
        ");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function save(mixed $dto): int
    {
        /** @var CitaDTO $dto */
        $stmt = $this->conn->prepare('
            INSERT INTO citas (
                id_paciente, id_tratamiento, id_dentista,
                fecha_hora, duracion, estado,
                notas, recordatorio_enviado, creado_por
            ) VALUES (
                :id_paciente, :id_tratamiento, :id_dentista,
                :fecha_hora, :duracion, :estado,
                :notas, :recordatorio_enviado, :creado_por
            )
        ');

        $stmt->execute($dto->toArray());
        return (int) $this->conn->lastInsertId();
    }

    public function update(CitaDTO $dto): bool
    {
        $stmt = $this->conn->prepare('
            UPDATE citas SET
                id_tratamiento       = :id_tratamiento,
                id_dentista          = :id_dentista,
                fecha_hora           = :fecha_hora,
                duracion             = :duracion,
                estado               = :estado,
                notas                = :notas,
                recordatorio_enviado = :recordatorio_enviado
            WHERE id_cita = :id
        ');

        return $stmt->execute([
            ':id'                  => $dto->id,
            ':id_tratamiento'      => $dto->idTratamiento,
            ':id_dentista'         => $dto->idDentista,
            ':fecha_hora'          => $dto->fechaHora,
            ':duracion'            => $dto->duracion,
            ':estado'              => $dto->estado,
            ':notas'               => $dto->notas,
            ':recordatorio_enviado'=> $dto->recordatorioEnviado,
        ]);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->conn->prepare(
            'DELETE FROM citas WHERE id_cita = :id'
        );
        $stmt->execute([':id' => $id]);
        return $stmt->rowCount() > 0;
    }

    public function findByDentista(int $idDentista, ?string $fecha = null): array
    {
        $sql = '
            SELECT c.*,
                   u.nombre_apellido AS nombre_paciente,
                   t.nombre          AS nombre_tratamiento
            FROM citas c
            JOIN pacientes p    ON c.id_paciente   = p.id_paciente
            JOIN usuarios u     ON p.id_usuario     = u.id_usuario
            JOIN tratamientos t ON c.id_tratamiento = t.id_tratamiento
            WHERE c.id_dentista = :id_dentista
        ';

        $params = [':id_dentista' => $idDentista];

        if ($fecha) {
            $sql .= ' AND DATE(c.fecha_hora) = :fecha';
            $params[':fecha'] = $fecha;
        }

        $sql .= ' ORDER BY c.fecha_hora ASC';

        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);

        return array_map(
            fn($row) => CitaDTO::fromArray($row),
            $stmt->fetchAll()
        );
    }

    public function findByPaciente(int $idPaciente): array
    {
        $stmt = $this->conn->prepare('
            SELECT c.*,
                   t.nombre          AS nombre_tratamiento,
                   ud.nombre_apellido AS nombre_dentista
            FROM citas c
            JOIN tratamientos t ON c.id_tratamiento = t.id_tratamiento
            LEFT JOIN dentistas d  ON c.id_dentista = d.id_dentista
            LEFT JOIN usuarios ud  ON d.id_usuario  = ud.id_usuario
            WHERE c.id_paciente = :id_paciente
            ORDER BY c.fecha_hora DESC
        ');
        $stmt->execute([':id_paciente' => $idPaciente]);

        return array_map(
            fn($row) => CitaDTO::fromArray($row),
            $stmt->fetchAll()
        );
    }

    /**
     * Devolver todas las citas de un paciente como arrays crudos con datos extra del pago asociado
     */
    public function findRawByPaciente(int $idPaciente): array
    {
        $stmt = $this->conn->prepare("
            SELECT c.id_cita, c.fecha_hora, c.duracion, c.estado, c.notas,
                   u.nombre_apellido  AS nombre_paciente,
                   t.nombre           AS nombre_tratamiento,
                   ud.nombre_apellido AS nombre_dentista,
                   pg.id_pago,
                   pg.monto_pagado,
                   pg.estado_pago
            FROM citas c
            JOIN pacientes pa      ON c.id_paciente    = pa.id_paciente
            JOIN usuarios u        ON pa.id_usuario    = u.id_usuario
            JOIN tratamientos t    ON c.id_tratamiento = t.id_tratamiento
            LEFT JOIN dentistas d  ON c.id_dentista    = d.id_dentista
            LEFT JOIN usuarios ud  ON d.id_usuario     = ud.id_usuario
            LEFT JOIN (
                SELECT id_cita,
                       MAX(id_pago) AS id_pago,
                       SUM(monto) AS monto_pagado,
                       CASE
                           WHEN SUM(monto) > 0 THEN 'Abonado'
                           ELSE 'Pendiente'
                       END AS estado_pago
                FROM pagos
                WHERE estado != 'Anulado'
                GROUP BY id_cita
            ) pg ON c.id_cita = pg.id_cita
            WHERE c.id_paciente = :id_paciente
            ORDER BY c.fecha_hora DESC
        ");
        $stmt->execute([':id_paciente' => $idPaciente]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Devolver todas las citas de un dentista como arrays crudos con datos extra del pago asociado
     */
    public function findRawByDentista(int $idDentista, ?string $fecha = null): array
    {
        $sql = "
            SELECT c.id_cita, c.fecha_hora, c.duracion, c.estado, c.notas,
                   u.nombre_apellido  AS nombre_paciente,
                   t.nombre           AS nombre_tratamiento,
                   ud.nombre_apellido AS nombre_dentista,
                   pg.id_pago,
                   pg.monto_pagado,
                   pg.estado_pago
            FROM citas c
            JOIN pacientes pa      ON c.id_paciente    = pa.id_paciente
            JOIN usuarios u        ON pa.id_usuario    = u.id_usuario
            JOIN tratamientos t    ON c.id_tratamiento = t.id_tratamiento
            LEFT JOIN dentistas d  ON c.id_dentista    = d.id_dentista
            LEFT JOIN usuarios ud  ON d.id_usuario     = ud.id_usuario
            LEFT JOIN (
                SELECT id_cita,
                       MAX(id_pago) AS id_pago,
                       SUM(monto) AS monto_pagado,
                       CASE
                           WHEN SUM(monto) > 0 THEN 'Abonado'
                           ELSE 'Pendiente'
                       END AS estado_pago
                FROM pagos
                WHERE estado != 'Anulado'
                GROUP BY id_cita
            ) pg ON c.id_cita = pg.id_cita
            WHERE c.id_dentista = :id_dentista
        ";
        $params = [':id_dentista' => $idDentista];

        if ($fecha) {
            $sql .= " AND DATE(c.fecha_hora) = :fecha";
            $params[':fecha'] = $fecha;
        }

        $sql .= " ORDER BY c.fecha_hora DESC";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function updateEstado(int $id, string $estado): bool
    {
        $stmt = $this->conn->prepare(
            'UPDATE citas SET estado = :estado WHERE id_cita = :id'
        );
        return $stmt->execute([':estado' => $estado, ':id' => $id]);
    }

    public function countHoy(): int
    {
        $stmt = $this->conn->query(
            "SELECT COUNT(*) FROM citas WHERE DATE(fecha_hora) = CURDATE()"
        );
        return (int) $stmt->fetchColumn();
    }

    public function contarPorFecha(string $fecha): int
    {
        $stmt = $this->conn->prepare(
            "SELECT COUNT(*) FROM citas WHERE DATE(fecha_hora) = :fecha"
        );
        $stmt->execute([':fecha' => $fecha]);
        return (int) $stmt->fetchColumn();
    }
}
