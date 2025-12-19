<?php
declare(strict_types=1);

namespace App\Controllers;

use Lib\DataController;
use Lib\Validator;

/**
 * Improved HR Controller with enhanced data controls
 * Supports: Filtering, Pagination, Sorting, Export, Better Validation
 */
class ImprovedHrController extends BaseController
{
    /**
     * Get employees with advanced filtering, pagination, and sorting
     * Query params: page, per_page, sort_by, sort_order, search, status, department
     */
    public function employeesIndex(array $req): void
    {
        $user = $this->user();
        if (!$user) return;
        if (!$this->enforceCompany($user, (int) $user['company_id'])) return;
        if (!$this->requirePermission((int) $user['id'], 'hrms.employees.read')) return;

        // Parse query parameters
        $params = DataController::parseQueryParams($req['query'] ?? []);
        
        // Build filters
        $searchColumns = ['first_name', 'last_name', 'email', 'job_title', 'department'];
        $filters = DataController::buildFilters($params, $searchColumns);
        
        // Build sort
        $allowedSort = ['id', 'first_name', 'last_name', 'email', 'hire_date', 'created_at'];
        $sort = DataController::buildSort($params['sort_by'], $params['sort_order'], $allowedSort);
        
        // Build pagination
        $pagination = DataController::buildPagination($params['page'], $params['per_page']);
        
        // Get total count
        $totalResult = $this->db->fetchOne(
            "SELECT COUNT(*) as count FROM employees 
             WHERE company_id = :cid {$filters['where']}",
            array_merge(['cid' => $user['company_id']], $filters['bindings'])
        );
        $total = (int)($totalResult['count'] ?? 0);
        
        // Get data
        $employees = $this->db->fetchAll(
            "SELECT id, first_name, last_name, email, phone, job_title, department, 
                    status, hire_date, created_at, updated_at
             FROM employees 
             WHERE company_id = :cid {$filters['where']}
             {$sort} {$pagination['limit']}",
            array_merge(['cid' => $user['company_id']], $filters['bindings'])
        );
        
        // Get stats
        $stats = DataController::getStats($this->db, 'employees', (int)$user['company_id']);
        
        // Add department breakdown
        $deptStats = $this->db->fetchAll(
            "SELECT department, COUNT(*) as count 
             FROM employees 
             WHERE company_id = :cid AND department IS NOT NULL 
             GROUP BY department",
            ['cid' => $user['company_id']]
        );
        $stats['by_department'] = [];
        foreach ($deptStats as $row) {
            $stats['by_department'][$row['department']] = (int)$row['count'];
        }
        
        // Prepare response
        $meta = DataController::getPaginationMeta($total, $params['page'], $params['per_page']);
        $response = DataController::enhancedResponse($employees, $meta, $stats);
        
        json_response($response);
    }

    /**
     * Create employee with enhanced validation
     */
    public function employeesStore(array $req): void
    {
        $user = $this->user();
        if (!$user) return;
        if (!$this->enforceCompany($user, (int) $user['company_id'])) return;
        if (!$this->requirePermission((int) $user['id'], 'hrms.employees.write')) return;

        $body = $req['body'] ?? [];
        
        // Enhanced validation
        $validator = Validator::make($body);
        $validator->required('first_name', 'First name is required')
                  ->min('first_name', 2, 'First name must be at least 2 characters')
                  ->required('last_name', 'Last name is required')
                  ->min('last_name', 2, 'Last name must be at least 2 characters')
                  ->required('email', 'Email is required')
                  ->email('email', 'Invalid email format');
        
        if ($validator->fails()) {
            json_response([
                'error' => 'Validation failed',
                'errors' => $validator->errors(),
                'first_error' => $validator->firstError()
            ], 422);
            return;
        }
        
        // Check for duplicate email
        $existing = $this->db->fetchOne(
            'SELECT id FROM employees WHERE company_id = :cid AND email = :email',
            ['cid' => $user['company_id'], 'email' => $body['email']]
        );
        
        if ($existing) {
            json_response([
                'error' => 'Validation failed',
                'errors' => ['email' => ['Email already exists in your company']]
            ], 422);
            return;
        }
        
        // Sanitize inputs
        $firstName = DataController::sanitizeString($body['first_name']);
        $lastName = DataController::sanitizeString($body['last_name']);
        $email = strtolower(trim($body['email']));
        $phone = DataController::sanitizeString($body['phone'] ?? null);
        $jobTitle = DataController::sanitizeString($body['job_title'] ?? null);
        $department = DataController::sanitizeString($body['department'] ?? null);
        $status = DataController::validateEnum($body['status'] ?? 'active', ['active', 'inactive', 'terminated']) 
                  ? $body['status'] : 'active';
        $hireDate = !empty($body['hire_date']) && DataController::isValidDate($body['hire_date']) 
                    ? $body['hire_date'] : null;
        
        // Insert employee
        $id = $this->db->insert(
            'INSERT INTO employees 
             (company_id, first_name, last_name, email, phone, job_title, department, status, hire_date) 
             VALUES (:cid, :first, :last, :email, :phone, :job, :dept, :status, :hire_date)',
            [
                'cid' => $user['company_id'],
                'first' => $firstName,
                'last' => $lastName,
                'email' => $email,
                'phone' => $phone,
                'job' => $jobTitle,
                'dept' => $department,
                'status' => $status,
                'hire_date' => $hireDate,
            ]
        );
        
        // Audit log
        audit(
            $this->db,
            (int) $user['company_id'],
            (int) $user['id'],
            'create',
            'employee',
            $id,
            null,
            [
                'first_name' => $firstName,
                'last_name' => $lastName,
                'email' => $email,
                'department' => $department,
                'job_title' => $jobTitle,
            ]
        );
        
        json_response([
            'id' => $id,
            'message' => 'Employee created successfully',
            'success' => true
        ], 201);
    }

    /**
     * Update employee with change tracking
     */
    public function employeesUpdate(array $req): void
    {
        $user = $this->user();
        if (!$user) return;
        if (!$this->enforceCompany($user, (int) $user['company_id'])) return;
        if (!$this->requirePermission((int) $user['id'], 'hrms.employees.write')) return;

        $id = (int)($req['params']['id'] ?? 0);
        if (!$id) {
            json_response(['error' => 'Invalid employee ID'], 400);
            return;
        }
        
        // Get current employee data
        $oldData = $this->db->fetchOne(
            'SELECT * FROM employees WHERE id = :id AND company_id = :cid',
            ['id' => $id, 'cid' => $user['company_id']]
        );
        
        if (!$oldData) {
            json_response(['error' => 'Employee not found'], 404);
            return;
        }
        
        $body = $req['body'] ?? [];
        
        // Validation
        $validator = Validator::make($body);
        if (isset($body['email'])) {
            $validator->email('email', 'Invalid email format');
            
            // Check duplicate email (excluding current employee)
            $existing = $this->db->fetchOne(
                'SELECT id FROM employees WHERE company_id = :cid AND email = :email AND id != :id',
                ['cid' => $user['company_id'], 'email' => $body['email'], 'id' => $id]
            );
            
            if ($existing) {
                json_response([
                    'error' => 'Validation failed',
                    'errors' => ['email' => ['Email already exists in your company']]
                ], 422);
                return;
            }
        }
        
        if ($validator->fails()) {
            json_response([
                'error' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
            return;
        }
        
        // Prepare update data
        $updateData = [];
        $bindings = ['id' => $id, 'cid' => $user['company_id']];
        
        if (isset($body['first_name'])) {
            $updateData[] = 'first_name = :first';
            $bindings['first'] = DataController::sanitizeString($body['first_name']);
        }
        if (isset($body['last_name'])) {
            $updateData[] = 'last_name = :last';
            $bindings['last'] = DataController::sanitizeString($body['last_name']);
        }
        if (isset($body['email'])) {
            $updateData[] = 'email = :email';
            $bindings['email'] = strtolower(trim($body['email']));
        }
        if (isset($body['phone'])) {
            $updateData[] = 'phone = :phone';
            $bindings['phone'] = DataController::sanitizeString($body['phone']);
        }
        if (isset($body['job_title'])) {
            $updateData[] = 'job_title = :job';
            $bindings['job'] = DataController::sanitizeString($body['job_title']);
        }
        if (isset($body['department'])) {
            $updateData[] = 'department = :dept';
            $bindings['dept'] = DataController::sanitizeString($body['department']);
        }
        if (isset($body['status']) && DataController::validateEnum($body['status'], ['active', 'inactive', 'terminated'])) {
            $updateData[] = 'status = :status';
            $bindings['status'] = $body['status'];
        }
        if (isset($body['hire_date']) && DataController::isValidDate($body['hire_date'])) {
            $updateData[] = 'hire_date = :hire_date';
            $bindings['hire_date'] = $body['hire_date'];
        }
        
        if (empty($updateData)) {
            json_response(['error' => 'No valid fields to update'], 400);
            return;
        }
        
        $updateData[] = 'updated_at = NOW()';
        
        // Execute update
        $this->db->execute(
            'UPDATE employees SET ' . implode(', ', $updateData) . ' 
             WHERE id = :id AND company_id = :cid',
            $bindings
        );
        
        // Get new data for audit
        $newData = $this->db->fetchOne(
            'SELECT * FROM employees WHERE id = :id',
            ['id' => $id]
        );
        
        // Track changes
        $changes = DataController::getChanges($oldData, $newData);
        
        // Audit log
        audit(
            $this->db,
            (int) $user['company_id'],
            (int) $user['id'],
            'update',
            'employee',
            $id,
            $oldData,
            $changes
        );
        
        json_response([
            'success' => true,
            'message' => 'Employee updated successfully',
            'changes' => count($changes)
        ]);
    }

    /**
     * Export employees to CSV
     */
    public function employeesExport(array $req): void
    {
        $user = $this->user();
        if (!$user) return;
        if (!$this->enforceCompany($user, (int) $user['company_id'])) return;
        if (!$this->requirePermission((int) $user['id'], 'hrms.employees.read')) return;

        // Get all employees (no pagination for export)
        $employees = $this->db->fetchAll(
            'SELECT first_name, last_name, email, phone, job_title, department, status, hire_date, created_at
             FROM employees 
             WHERE company_id = :cid 
             ORDER BY created_at DESC',
            ['cid' => $user['company_id']]
        );
        
        // Generate CSV
        $csv = DataController::exportToCSV($employees, [
            'first_name', 'last_name', 'email', 'phone', 'job_title', 
            'department', 'status', 'hire_date', 'created_at'
        ]);
        
        // Set headers for download
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="employees_' . date('Y-m-d') . '.csv"');
        header('Pragma: no-cache');
        header('Expires: 0');
        
        echo $csv;
        exit;
    }

    /**
     * Get employee statistics dashboard
     */
    public function employeesStats(array $req): void
    {
        $user = $this->user();
        if (!$user) return;
        if (!$this->enforceCompany($user, (int) $user['company_id'])) return;
        if (!$this->requirePermission((int) $user['id'], 'hrms.employees.read')) return;

        $companyId = (int)$user['company_id'];
        
        // Get comprehensive stats
        $stats = [];
        
        // Total employees
        $total = $this->db->fetchOne(
            'SELECT COUNT(*) as count FROM employees WHERE company_id = :cid',
            ['cid' => $companyId]
        );
        $stats['total'] = (int)($total['count'] ?? 0);
        
        // By status
        $byStatus = $this->db->fetchAll(
            'SELECT status, COUNT(*) as count FROM employees WHERE company_id = :cid GROUP BY status',
            ['cid' => $companyId]
        );
        $stats['by_status'] = [];
        foreach ($byStatus as $row) {
            $stats['by_status'][$row['status']] = (int)$row['count'];
        }
        
        // By department
        $byDept = $this->db->fetchAll(
            'SELECT department, COUNT(*) as count FROM employees 
             WHERE company_id = :cid AND department IS NOT NULL 
             GROUP BY department 
             ORDER BY count DESC',
            ['cid' => $companyId]
        );
        $stats['by_department'] = [];
        foreach ($byDept as $row) {
            $stats['by_department'][$row['department']] = (int)$row['count'];
        }
        
        // Recent hires (last 30 days)
        $recentHires = $this->db->fetchOne(
            'SELECT COUNT(*) as count FROM employees 
             WHERE company_id = :cid AND hire_date >= DATE_SUB(NOW(), INTERVAL 30 DAY)',
            ['cid' => $companyId]
        );
        $stats['recent_hires_30_days'] = (int)($recentHires['count'] ?? 0);
        
        // Average tenure
        $avgTenure = $this->db->fetchOne(
            'SELECT AVG(DATEDIFF(NOW(), hire_date)) as avg_days 
             FROM employees 
             WHERE company_id = :cid AND hire_date IS NOT NULL',
            ['cid' => $companyId]
        );
        $stats['average_tenure_days'] = (int)($avgTenure['avg_days'] ?? 0);
        
        json_response([
            'success' => true,
            'stats' => $stats,
            'timestamp' => date('Y-m-d H:i:s')
        ]);
    }
}

