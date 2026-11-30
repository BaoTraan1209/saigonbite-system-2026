<?php
namespace App\Repositories;
use App\Core\Database;
class DeliveryRepository {
    public function createForOrder(int $orderId): int { $s=Database::connection()->prepare("INSERT INTO deliveries(order_id,status) VALUES(?,'WAITING_PICKUP') ON DUPLICATE KEY UPDATE id=LAST_INSERT_ID(id)");$s->execute([$orderId]);return (int)Database::connection()->lastInsertId(); }
    
    public function update(int $orderId, array $d): void
    {
        $sql = "
            UPDATE deliveries
            SET
                shipper_name = COALESCE(?, shipper_name),

                shipper_phone = COALESCE(?, shipper_phone),

                status = ?,

                failure_reason = COALESCE(?, failure_reason),

                cod_collected = COALESCE(?, cod_collected),

                picked_up_at = CASE
                    WHEN ? = 'PICKED_UP'
                        THEN COALESCE(picked_up_at, NOW())
                    ELSE picked_up_at
                END,

                delivered_at = CASE
                    WHEN ? = 'DELIVERED'
                        THEN COALESCE(delivered_at, NOW())
                    ELSE delivered_at
                END

            WHERE order_id = ?
        ";

        $s = Database::connection()->prepare($sql);

        $s->execute([
            $d['shipper_name'] ?? null,
            $d['shipper_phone'] ?? null,
            $d['status'],
            $d['failure_reason'] ?? null,
            $d['cod_collected'] ?? null,
            $d['status'],
            $d['status'],
            $orderId
        ]);
    }

    public function findByOrder(int $id): ?array { $s=Database::connection()->prepare('SELECT * FROM deliveries WHERE order_id=?');$s->execute([$id]);return $s->fetch()?:null; }
}
