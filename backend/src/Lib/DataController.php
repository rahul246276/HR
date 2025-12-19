<?php
declare(strict_types=1);

namespace Lib;

/**
 * Enhanced Data Controller
 * Provides advanced data filtering, pagination, sorting, and export functionality
 */
class DataController
{
    /**
     * Parse query parameters for filtering, pagination, sorting
     */
    public static function parseQueryParams(array $query): array
    {
        return [
            // Pagination
            'page' => (int)($query['page'] ?? 1),
            'per_page' => min((int)($query['per_page'] ?? 50), 100), // Max 100
            
            // Sorting
            'sort_by' => $query['sort_by'] ?? 'id',
            'sort_order' => strtoupper($query['sort_order'] ?? 'DESC'),
            
            // Filtering
            'search' => $query['search'] ?? null,
            'status' => $query['status'] ?? null,
            'date_from' => $query['date_from'] ?? null,
            'date_to' => $query['date_to'] ?? null,
            
            // Department/Category filters
            'department' => $query['department'] ?? null,
            'type' => $query['type'] ?? null,
        ];
    }

    /**
     * Build WHERE clause with filters
     */
    public static function buildFilters(array $params, array $allowedColumns = []): array
    {
        $conditions = [];
        $bindings = [];

        // Search across multiple columns
        if (!empty($params['search']) && !empty($allowedColumns)) {
            $searchConditions = [];
            foreach ($allowedColumns as $column) {
                $searchConditions[] = "$column LIKE :search";
            }
            if ($searchConditions) {
                $conditions[] = '(' . implode(' OR ', $searchConditions) . ')';
                $bindings['search'] = '%' . $params['search'] . '%';
            }
        }

        // Status filter
        if (!empty($params['status'])) {
            $conditions[] = 'status = :status';
            $bindings['status'] = $params['status'];
        }

        // Department filter
        if (!empty($params['department'])) {
            $conditions[] = 'department = :department';
            $bindings['department'] = $params['department'];
        }

        // Type filter
        if (!empty($params['type'])) {
            $conditions[] = 'type = :type';
            $bindings['type'] = $params['type'];
        }

        // Date range filter
        if (!empty($params['date_from'])) {
            $conditions[] = 'created_at >= :date_from';
            $bindings['date_from'] = $params['date_from'];
        }
        if (!empty($params['date_to'])) {
            $conditions[] = 'created_at <= :date_to';
            $bindings['date_to'] = $params['date_to'] . ' 23:59:59';
        }

        return [
            'where' => $conditions ? ' AND ' . implode(' AND ', $conditions) : '',
            'bindings' => $bindings
        ];
    }

    /**
     * Build ORDER BY clause
     */
    public static function buildSort(string $sortBy, string $sortOrder, array $allowedColumns): string
    {
        // Validate sort order
        $sortOrder = in_array($sortOrder, ['ASC', 'DESC']) ? $sortOrder : 'DESC';
        
        // Validate sort column
        $sortBy = in_array($sortBy, $allowedColumns) ? $sortBy : $allowedColumns[0] ?? 'id';
        
        return " ORDER BY $sortBy $sortOrder";
    }

    /**
     * Build LIMIT and OFFSET for pagination
     */
    public static function buildPagination(int $page, int $perPage): array
    {
        $offset = ($page - 1) * $perPage;
        return [
            'limit' => " LIMIT $perPage OFFSET $offset",
            'offset' => $offset,
            'per_page' => $perPage
        ];
    }

    /**
     * Get pagination metadata
     */
    public static function getPaginationMeta(int $total, int $page, int $perPage): array
    {
        $totalPages = (int)ceil($total / $perPage);
        
        return [
            'current_page' => $page,
            'per_page' => $perPage,
            'total' => $total,
            'total_pages' => $totalPages,
            'has_more' => $page < $totalPages,
            'from' => $total > 0 ? (($page - 1) * $perPage) + 1 : 0,
            'to' => min($page * $perPage, $total)
        ];
    }

    /**
     * Sanitize data for output
     */
    public static function sanitizeOutput(array $data, array $fieldsToRemove = ['password_hash']): array
    {
        foreach ($fieldsToRemove as $field) {
            unset($data[$field]);
        }
        return $data;
    }

    /**
     * Validate required fields
     */
    public static function validateRequired(array $data, array $requiredFields): array
    {
        $missing = [];
        foreach ($requiredFields as $field) {
            if (!isset($data[$field]) || (is_string($data[$field]) && trim($data[$field]) === '')) {
                $missing[] = $field;
            }
        }
        return $missing;
    }

    /**
     * Export data to CSV format
     */
    public static function exportToCSV(array $data, array $headers = []): string
    {
        if (empty($data)) {
            return '';
        }

        $output = fopen('php://temp', 'r+');
        
        // Write headers
        if (empty($headers)) {
            $headers = array_keys($data[0]);
        }
        fputcsv($output, $headers);
        
        // Write data
        foreach ($data as $row) {
            $values = [];
            foreach ($headers as $header) {
                $values[] = $row[$header] ?? '';
            }
            fputcsv($output, $values);
        }
        
        rewind($output);
        $csv = stream_get_contents($output);
        fclose($output);
        
        return $csv;
    }

    /**
     * Get statistics/aggregations
     */
    public static function getStats(Db $db, string $table, int $companyId, array $groupBy = []): array
    {
        $stats = [];
        
        // Total count
        $total = $db->fetchOne(
            "SELECT COUNT(*) as count FROM $table WHERE company_id = :cid",
            ['cid' => $companyId]
        );
        $stats['total'] = (int)($total['count'] ?? 0);
        
        // Count by status if status column exists
        $statusCounts = $db->fetchAll(
            "SELECT status, COUNT(*) as count FROM $table WHERE company_id = :cid GROUP BY status",
            ['cid' => $companyId]
        );
        $stats['by_status'] = [];
        foreach ($statusCounts as $row) {
            $stats['by_status'][$row['status']] = (int)$row['count'];
        }
        
        return $stats;
    }

    /**
     * Enhanced response with data, metadata, and stats
     */
    public static function enhancedResponse(array $data, array $meta = [], array $stats = []): array
    {
        $response = ['data' => $data];
        
        if (!empty($meta)) {
            $response['meta'] = $meta;
        }
        
        if (!empty($stats)) {
            $response['stats'] = $stats;
        }
        
        $response['success'] = true;
        $response['timestamp'] = date('Y-m-d H:i:s');
        
        return $response;
    }

    /**
     * Validate email format
     */
    public static function isValidEmail(?string $email): bool
    {
        if (empty($email)) {
            return false;
        }
        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }

    /**
     * Validate date format
     */
    public static function isValidDate(?string $date): bool
    {
        if (empty($date)) {
            return false;
        }
        $d = \DateTime::createFromFormat('Y-m-d', $date);
        return $d && $d->format('Y-m-d') === $date;
    }

    /**
     * Sanitize string input
     */
    public static function sanitizeString(?string $input): string
    {
        if ($input === null) {
            return '';
        }
        return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
    }

    /**
     * Validate enum value
     */
    public static function validateEnum(?string $value, array $allowed): bool
    {
        return in_array($value, $allowed, true);
    }

    /**
     * Get data changes for audit
     */
    public static function getChanges(array $old, array $new): array
    {
        $changes = [];
        foreach ($new as $key => $value) {
            if (!isset($old[$key]) || $old[$key] !== $value) {
                $changes[$key] = [
                    'old' => $old[$key] ?? null,
                    'new' => $value
                ];
            }
        }
        return $changes;
    }
}

