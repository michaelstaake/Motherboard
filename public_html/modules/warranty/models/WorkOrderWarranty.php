<?php
require_once ROOT_PATH . '/core/Model.php';

class WorkOrderWarranty extends Model {
    protected $table = 'work_order_warranty';

    /**
     * The description line and the sidebar section both ask for the same row on one page
     * render, and the print view asks again for the inventory prices.
     */
    private static array $cache = [];

    public function getForWorkOrder(int $workOrderId): ?array {
        if ($workOrderId <= 0) {
            return null;
        }
        if (array_key_exists($workOrderId, self::$cache)) {
            return self::$cache[$workOrderId];
        }

        $stmt = $this->db->prepare("
            SELECT w.work_order_id, w.reference_work_order_id, w.created_at, w.updated_at,
                   ref.created_at AS reference_created_at
            FROM work_order_warranty w
            LEFT JOIN work_orders ref ON ref.id = w.reference_work_order_id
            WHERE w.work_order_id = ?
            LIMIT 1
        ");
        $stmt->execute([$workOrderId]);
        $row = $stmt->fetch();

        if ($row) {
            $row['reference_work_order_id'] = $row['reference_work_order_id'] !== null
                ? (int) $row['reference_work_order_id']
                : null;
        }

        self::$cache[$workOrderId] = $row ?: null;
        return self::$cache[$workOrderId];
    }

    public function isWarranty(int $workOrderId): bool {
        return $this->getForWorkOrder($workOrderId) !== null;
    }

    public function setWarranty(int $workOrderId, ?int $referenceWorkOrderId): void {
        $now = date('Y-m-d H:i:s');
        $stmt = $this->db->prepare("
            INSERT INTO work_order_warranty (work_order_id, reference_work_order_id, created_at, updated_at)
            VALUES (?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE reference_work_order_id = VALUES(reference_work_order_id), updated_at = VALUES(updated_at)
        ");
        $stmt->execute([$workOrderId, $referenceWorkOrderId, $now, $now]);
        unset(self::$cache[$workOrderId]);
    }

    public function clearWarranty(int $workOrderId): void {
        $stmt = $this->db->prepare('DELETE FROM work_order_warranty WHERE work_order_id = ?');
        $stmt->execute([$workOrderId]);
        unset(self::$cache[$workOrderId]);
    }

    /**
     * Whether this customer has any other work order the picker could point at.
     * A single existence check, so a walk-in customer with thousands of jobs does
     * not have to be loaded just to show the warranty box.
     */
    public function hasOtherWorkOrders(int $customerId, int $excludeWorkOrderId = 0): bool {
        if ($customerId <= 0) {
            return false;
        }
        $stmt = $this->db->prepare('SELECT 1 FROM work_orders WHERE customer_id = ? AND id <> ? LIMIT 1');
        $stmt->execute([$customerId, $excludeWorkOrderId]);
        return (bool) $stmt->fetchColumn();
    }

    /**
     * One work order, only if it belongs to this customer. Used to label a reference
     * that was already chosen, without loading the rest of the history.
     */
    public function findReference(int $customerId, int $workOrderId): ?array {
        if ($customerId <= 0 || $workOrderId <= 0) {
            return null;
        }
        $stmt = $this->db->prepare('
            SELECT id, computer, model, status, created_at
            FROM work_orders
            WHERE id = ? AND customer_id = ?
            LIMIT 1
        ');
        $stmt->execute([$workOrderId, $customerId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * A short page of this customer's other work orders for the typeahead.
     * An empty query returns the newest ones. Never the whole history.
     */
    public function searchReferences(int $customerId, string $query, int $excludeWorkOrderId = 0, int $limit = 20): array {
        if ($customerId <= 0) {
            return [];
        }
        $limit = max(1, min(50, $limit));
        $sql = '
            SELECT id, computer, model, status, created_at
            FROM work_orders
            WHERE customer_id = ? AND id <> ?
        ';
        $params = [$customerId, $excludeWorkOrderId];
        $query = trim($query);
        if ($query !== '') {
            $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $query) . '%';
            $sql .= ' AND (computer LIKE ? OR model LIKE ? OR CAST(id AS CHAR) LIKE ?)';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }
        $sql .= ' ORDER BY id DESC LIMIT ' . $limit;
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Only a work order belonging to the same customer may be referenced; anything else is
     * dropped rather than rejected, so a stale picker cannot block saving the warranty flag.
     */
    public function validateReference(int $customerId, ?int $referenceWorkOrderId, int $excludeWorkOrderId = 0): ?int {
        if (!$referenceWorkOrderId || $customerId <= 0 || $referenceWorkOrderId === $excludeWorkOrderId) {
            return null;
        }
        $stmt = $this->db->prepare('SELECT id FROM work_orders WHERE id = ? AND customer_id = ? LIMIT 1');
        $stmt->execute([$referenceWorkOrderId, $customerId]);
        return $stmt->fetch() ? $referenceWorkOrderId : null;
    }
}
