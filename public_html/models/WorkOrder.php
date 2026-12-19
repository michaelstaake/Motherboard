<?php
require_once 'core/Model.php';
require_once 'core/Crypto.php';

class WorkOrder extends Model {
    protected $table = 'work_orders';

    public const ACTIVE_STATUSES = ['Open', 'In Progress', 'Awaiting Parts'];
    public const LIST_SORT_COLUMNS = ['number', 'customer', 'opened', 'computer', 'technician', 'status'];
    
    public function countWorkOrders($status = null, $priority = null, $search = null, $assignedTo = null) {
        [$where, $params] = $this->buildListFilters($status, $priority, $search, $assignedTo);
        $sql = "SELECT COUNT(*) as count FROM work_orders wo LEFT JOIN customers c ON wo.customer_id = c.id WHERE 1=1" . $where;

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetch()['count'];
    }

    /**
     * Returns [status => count] under the same priority, search, and assignee filters as the list,
     * so the counts on the status tabs match what clicking them shows.
     */
    public function countByStatus($priority = null, $search = null, $assignedTo = null): array {
        [$where, $params] = $this->buildListFilters(null, $priority, $search, $assignedTo);
        $sql = "SELECT wo.status, COUNT(*) as count FROM work_orders wo LEFT JOIN customers c ON wo.customer_id = c.id WHERE 1=1" . $where . " GROUP BY wo.status";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return array_map('intval', array_column($stmt->fetchAll(), 'count', 'status'));
    }

    /**
     * $sort is [column, 'asc'|'desc'] with a column from LIST_SORT_COLUMNS. Ties fall back to
     * newest first so the order stays stable across pages.
     */
    public function getWorkOrders($status = null, $priority = null, $search = null, $limit = 10, $offset = 0, $assignedTo = null, array $sort = ['number', 'desc']) {
        [$where, $params] = $this->buildListFilters($status, $priority, $search, $assignedTo);
        $sql = "
            SELECT wo.*, c.name as customer_name, c.company as customer_company,
                   u.username as technician_username, u.name as technician_name,
                   COALESCE(NULLIF(u.name, ''), u.username) as technician_display_name
            FROM work_orders wo
            LEFT JOIN customers c ON wo.customer_id = c.id
            LEFT JOIN users u ON wo.assigned_to = u.id
            WHERE 1=1
        " . $where;
        
        [$column, $direction] = $sort;
        $direction = $direction === 'asc' ? 'ASC' : 'DESC';
        switch ($column) {
            case 'opened':
                $order = "wo.created_at {$direction}, wo.id {$direction}";
                break;
            case 'customer':
                $order = "c.name {$direction}, wo.id DESC";
                break;
            case 'computer':
                $order = "wo.computer {$direction}, wo.model {$direction}, wo.id DESC";
                break;
            case 'technician':
                // Unassigned work orders list after every technician.
                $order = "(wo.assigned_to IS NULL) ASC, technician_display_name {$direction}, wo.id DESC";
                break;
            case 'status':
                // Statuses sort in workflow order rather than alphabetically.
                $order = "FIELD(wo.status, 'Open', 'In Progress', 'Awaiting Parts', 'Closed', 'Picked Up') {$direction}, wo.id DESC";
                break;
            default:
                $order = "wo.id {$direction}";
        }
        $sql .= " ORDER BY {$order} LIMIT ? OFFSET ?";
        $params[] = $limit;
        $params[] = $offset;
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Shared by the list and its count so the two always match, which pagination relies on.
     * Expects work_orders aliased as wo and customers as c.
     */
    private function buildListFilters($status, $priority, $search, $assignedTo): array {
        $sql = '';
        $params = [];
        
        if ($status && $status !== 'All') {
            if ($status === 'Priority') {
                $sql .= " AND wo.priority = 'Priority'";
            } elseif ($status === 'Active') {
                $sql .= " AND wo.status IN ('" . implode("', '", self::ACTIVE_STATUSES) . "')";
            } else {
                $sql .= " AND wo.status = ?";
                $params[] = $status;
            }
        }
        
        if ($priority && $priority !== 'All') {
            $sql .= " AND wo.priority = ?";
            $params[] = $priority;
        }
        
        if ($assignedTo) {
            $sql .= " AND wo.assigned_to = ? AND wo.status NOT IN ('Closed', 'Picked Up')";
            $params[] = $assignedTo;
        }
        
        if ($search) {
            $columns = [
                'wo.work_order_number', 'c.name', 'c.phone', 'c.company', 'c.email',
                'wo.imei', 'wo.serial_number', 'wo.computer', 'wo.model', 'wo.description', 'wo.remarks',
            ];
            $sql .= ' AND (' . implode(' OR ', array_map(fn($column) => "$column LIKE ?", $columns)) . ')';
            $params = array_merge($params, array_fill(0, count($columns), "%$search%"));
        }
        
        return [$sql, $params];
    }
    
    public function getWorkOrderById($id) {
        $stmt = $this->db->prepare("
            SELECT wo.*, c.name as customer_name, c.email as customer_email, 
                   c.phone as customer_phone, c.company as customer_company,
                   u.username as technician_username, u.name as technician_name,
                   COALESCE(NULLIF(u.name, ''), u.username) as technician_display_name,
                   creator.username as creator_username, creator.name as creator_name,
                   COALESCE(NULLIF(creator.name, ''), creator.username) as creator_display_name
            FROM work_orders wo
            LEFT JOIN customers c ON wo.customer_id = c.id
            LEFT JOIN users u ON wo.assigned_to = u.id
            LEFT JOIN users creator ON wo.created_by = creator.id
            WHERE wo.id = ?
        ");
        $stmt->execute([$id]);
        $workOrder = $stmt->fetch();
        if ($workOrder && array_key_exists('password', $workOrder)) {
            $workOrder['password'] = Crypto::decrypt($workOrder['password']);
        }
        return $workOrder;
    }
    
    public function createWorkOrder($data) {
        $ownsTransaction = !$this->db->inTransaction();
        if ($ownsTransaction) {
            $this->db->beginTransaction();
        }

        try {
            if (!empty($data['password'])) {
                $data['password'] = Crypto::encrypt($data['password']);
            }
            $data['work_order_number'] = $this->allocateWorkOrderNumber();
            $data['status'] = 'Open';
            $data['created_at'] = date('Y-m-d H:i:s');

            $workOrderId = $this->create($data);
            $this->logWorkOrderAction($workOrderId, 'created', 'Work order created');

            if ($ownsTransaction) {
                $this->db->commit();
            }
            return $workOrderId;
        } catch (Throwable $e) {
            if ($ownsTransaction && $this->db->inTransaction()) {
                $this->db->rollback();
            }
            throw $e;
        }
    }
    
    public function updateWorkOrder($id, $data) {
        $oldData = $this->findById($id);
        if ($oldData && array_key_exists('password', $oldData)) {
            $oldData['password'] = Crypto::decrypt($oldData['password']);
        }

        $storageData = $data;
        if (array_key_exists('password', $storageData) && $storageData['password'] !== '') {
            $storageData['password'] = Crypto::encrypt($storageData['password']);
        }
        $result = $this->update($id, $storageData);
        
        if ($result) {
            foreach ($data as $field => $newValue) {
                $oldValue = $oldData[$field] ?? null;
                if ($this->fieldValueChanged($field, $oldValue, $newValue)) {
                    $this->logWorkOrderChange($id, $field, $oldValue, $newValue);
                }
            }

            // Fired here rather than in a controller so every path that changes status
            // (the details form and the quick status API) reaches it.
            if ($oldData && array_key_exists('status', $data) && (string) $oldData['status'] !== (string) $data['status']) {
                Hooks::doAction('work_order.status.changed', (int) $id, (string) $oldData['status'], (string) $data['status']);
            }
        }
        
        return $result;
    }

    private function fieldValueChanged($field, $oldValue, $newValue): bool {
        if ($field === 'accessories') {
            return $this->normalizeAccessoriesJson($oldValue) !== $this->normalizeAccessoriesJson($newValue);
        }

        return (string) ($oldValue ?? '') !== (string) ($newValue ?? '');
    }

    private function normalizeAccessoriesJson($value): string {
        $items = is_string($value) ? json_decode($value, true) : $value;
        if (!is_array($items)) {
            $items = [];
        }

        $items = array_values(array_filter(array_map('trim', $items)));
        sort($items);

        return json_encode($items);
    }
    
    public function getWorkOrdersByCustomer($customerId) {
        return $this->findWhere('customer_id = ? ORDER BY created_at DESC', [$customerId]);
    }

    // Distinct devices from a customer's past work orders, most recently seen first.
    public function getRecentDevicesByCustomer(int $customerId, int $limit = 5) {
        $stmt = $this->db->prepare("
            SELECT computer, model, serial_number, imei, MAX(created_at) AS last_seen
            FROM work_orders
            WHERE customer_id = ?
            GROUP BY computer, model, serial_number, imei
            ORDER BY last_seen DESC
            LIMIT " . max(1, $limit)
        );
        $stmt->execute([$customerId]);
        return $stmt->fetchAll();
    }
    
    public function getWorkOrdersByTechnician($technicianId) {
        $stmt = $this->db->prepare("
            SELECT wo.*, c.name as customer_name, wo.computer as device_type, wo.model as device_model
            FROM work_orders wo
            LEFT JOIN customers c ON wo.customer_id = c.id
            WHERE wo.assigned_to = ? AND wo.status NOT IN (?, ?) 
            ORDER BY wo.created_at DESC
        ");
        $stmt->execute([$technicianId, 'Closed', 'Picked Up']);
        return $stmt->fetchAll();
    }
    
    public function getStatusCounts() {
        $stmt = $this->db->query("
            SELECT status, COUNT(*) as count 
            FROM work_orders 
            GROUP BY status
        ");
        $results = $stmt->fetchAll();
        
        $counts = [
            'Open' => 0,
            'In Progress' => 0,
            'Awaiting Parts' => 0,
            'Closed' => 0,
            'Picked Up' => 0
        ];
        
        foreach ($results as $row) {
            $counts[$row['status']] = $row['count'];
        }
        
        return $counts;
    }
    
    public function getPriorityCount() {
        $stmt = $this->db->query("SELECT COUNT(*) as count FROM work_orders WHERE priority = 'Priority' AND status NOT IN ('Closed', 'Picked Up')");
        return $stmt->fetch()['count'];
    }
    
    public function getAssignedCount($userId) {
        $stmt = $this->db->prepare("
            SELECT COUNT(*) as count 
            FROM work_orders 
            WHERE assigned_to = ? AND status NOT IN ('Closed', 'Picked Up')
        ");
        $stmt->execute([$userId]);
        return $stmt->fetch()['count'];
    }
    
    public function getTotalCount() {
        return $this->count();
    }
    
    private function allocateWorkOrderNumber(): string {
        $prefix = 'WO';
        $year = (int) date('Y');

        $seed = $this->db->prepare(
            'INSERT INTO work_order_counters (counter_year, next_number) VALUES (?, 0)
             ON DUPLICATE KEY UPDATE next_number = next_number'
        );
        $seed->execute([$year]);

        $counter = $this->db->prepare(
            'SELECT next_number FROM work_order_counters WHERE counter_year = ? FOR UPDATE'
        );
        $counter->execute([$year]);
        $number = (int) $counter->fetchColumn();

        if ($number < 1) {
            $existing = $this->db->prepare(
                'SELECT MAX(CAST(SUBSTRING(work_order_number, 7) AS UNSIGNED))
                 FROM work_orders WHERE work_order_number LIKE ?'
            );
            $existing->execute([$prefix . $year . '%']);
            $number = max(1, (int) $existing->fetchColumn() + 1);
        }

        $update = $this->db->prepare(
            'UPDATE work_order_counters SET next_number = ? WHERE counter_year = ?'
        );
        $update->execute([$number + 1, $year]);

        return $prefix . $year . str_pad((string) $number, 4, '0', STR_PAD_LEFT);
    }
    
    /**
     * Pass $bySystem for entries Motherboard makes on its own (such as an automatic email), so
     * they are not credited to whoever happened to trigger them.
     */
    public function logWorkOrderAction($workOrderId, $action, $details, bool $bySystem = false) {
        $stmt = $this->db->prepare("
            INSERT INTO work_order_logs (work_order_id, user_id, action, details, created_at) 
            VALUES (?, ?, ?, ?, NOW())
        ");
        return $stmt->execute([
            $workOrderId, 
            $bySystem ? null : ($_SESSION['user_id'] ?? null), 
            $action, 
            $details
        ]);
    }
    
    public function logWorkOrderChange($workOrderId, $field, $oldValue, $newValue) {
        $details = '';
        $oldValueForLog = $oldValue;
        $newValueForLog = $newValue;
        
        // Handle special cases
        if ($field === 'assigned_to') {
            // Get usernames for assignment changes
            $oldUser = $oldValue ? $this->getUserById($oldValue) : null;
            $newUser = $newValue ? $this->getUserById($newValue) : null;
            
            $oldValueForLog = $oldUser ? $oldUser['username'] : 'Unassigned';
            $newValueForLog = $newUser ? $newUser['username'] : 'Unassigned';
            $details = "Assigned to {$newValueForLog}" . ($oldUser ? " (was {$oldValueForLog})" : "");
            
        } elseif ($field === 'password') {
            $details = 'Password updated';

        } elseif ($field === 'accessories') {
            $details = 'Accessories updated';

        } elseif (in_array($field, ['description', 'resolution', 'notes', 'remarks', 'return_address'])) {
            // For long text fields, just indicate what changed
            if ($field === 'return_address') {
                $details = t('wo.log_return_address');
            } else {
                $fieldName = ucfirst($field);
                $details = "{$fieldName} updated";
            }
            
        } else {
            // For other fields, show the change
            if ($field === 'delivered_via_mail') {
                $details = t('wo.log_delivered_via_mail', [
                    'old' => !empty($oldValueForLog) ? t('common.yes') : t('common.no'),
                    'new' => !empty($newValueForLog) ? t('common.yes') : t('common.no'),
                ]);
            } elseif ($field === 'return_tracking_number') {
                $details = t('wo.log_return_tracking', [
                    'old' => (string) $oldValueForLog,
                    'new' => (string) $newValueForLog,
                ]);
            } else {
                $fieldLabels = [
                    'computer' => 'Device',
                    'serial_number' => 'Serial Number',
                    'model' => 'Model',
                ];
                $fieldName = $fieldLabels[$field] ?? ucfirst(str_replace('_', ' ', $field));
                $details = "Changed {$fieldName} from '{$oldValueForLog}' to '{$newValueForLog}'";
            }
        }
        
        // Store additional data for modal viewing (concatenated into details for now)
        if (in_array($field, ['description', 'resolution', 'notes', 'remarks', 'return_address'])) {
            $details .= "|||OLD:" . base64_encode($oldValue) . "|||NEW:" . base64_encode($newValue);
        }
        
        $stmt = $this->db->prepare("
            INSERT INTO work_order_logs (work_order_id, user_id, action, details, created_at) 
            VALUES (?, ?, ?, ?, NOW())
        ");
        return $stmt->execute([
            $workOrderId, 
            $_SESSION['user_id'] ?? null, 
            'updated', 
            $details
        ]);
    }
    
    private function getUserById($userId) {
        $stmt = $this->db->prepare("SELECT id, username, name FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        return $stmt->fetch();
    }
    
    public function getWorkOrderLogs($workOrderId) {
        $stmt = $this->db->prepare("
            SELECT wol.*, u.username, u.name as user_name,
                   COALESCE(NULLIF(u.name, ''), u.username) as user_display_name
            FROM work_order_logs wol
            LEFT JOIN users u ON wol.user_id = u.id
            WHERE wol.work_order_id = ?
            ORDER BY wol.created_at DESC
        ");
        $stmt->execute([$workOrderId]);
        return $stmt->fetchAll();
    }
    
    public function getWorkOrdersByCustomerId($customerId) {
        $stmt = $this->db->prepare("SELECT * FROM work_orders WHERE customer_id = ?");
        $stmt->execute([$customerId]);
        return $stmt->fetchAll();
    }
    
    public function deleteWorkOrder($id) {
        require_once 'models/WorkOrderAttachment.php';
        $attachmentModel = new WorkOrderAttachment();
        $attachments = $attachmentModel->getByWorkOrder($id);

        try {
            $this->db->beginTransaction();
            Hooks::doAction('work_order.delete.transaction', (int) $id, $this->db);
            
            // Delete related logs first
            $stmt = $this->db->prepare("DELETE FROM work_order_logs WHERE work_order_id = ?");
            $stmt->execute([$id]);
            
            // Delete the work order (attachment rows cascade)
            $stmt = $this->db->prepare("DELETE FROM work_orders WHERE id = ?");
            $result = $stmt->execute([$id]);
            
            $this->db->commit();
        } catch (Exception $e) {
            $this->db->rollback();
            throw $e;
        }

        $attachmentModel->removeStoredFiles($id, $attachments);
        return $result;
    }
}
