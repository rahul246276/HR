<?php
declare(strict_types=1);

// Allow direct access for debugging by bootstrapping if not already loaded.
if (!class_exists(\Lib\Router::class) || !isset($db, $auth, $rbac)) {
    require_once __DIR__ . '/bootstrap.php';
}

use Lib\Auth;
use Lib\Db;
use Lib\Middleware;
use Lib\Rbac;
use Lib\Router;

/** @var Db $db */
/** @var Auth $auth */
/** @var Rbac $rbac */
/** @var array $config */

$router = new Router();

// MVC controllers
$authController = new \App\Controllers\AuthController($db, $auth, $rbac);
$companyController = new \App\Controllers\CompanyController($db, $auth, $rbac);
$userController = new \App\Controllers\UserController($db, $auth, $rbac);
$hrController = new \App\Controllers\HrController($db, $auth, $rbac);
$recruitmentController = new \App\Controllers\RecruitmentController($db, $auth, $rbac);
$consultancyController = new \App\Controllers\ConsultancyController($db, $auth, $rbac);
$payrollController = new \App\Controllers\PayrollController($db, $auth, $rbac);
$rbacController = new \App\Controllers\RbacController($db, $auth, $rbac);
$announcementController = new \App\Controllers\AnnouncementController($db, $auth, $rbac);
$reportController = new \App\Controllers\ReportController($db, $auth, $rbac);
$auditController = new \App\Controllers\AuditController($db, $auth, $rbac);
$workflowController = new \App\Controllers\WorkflowController($db, $auth, $rbac);

// Auth
$router->register('POST', '/auth/login', [$authController, 'login']);
$router->register('POST', '/auth/refresh', [$authController, 'refresh']);
$router->register('POST', '/auth/logout', [$authController, 'logout']);

// Companies
$router->register('POST', '/companies', [$companyController, 'store']);

// Users Management
$router->register('GET', '/users', [$userController, 'index']);
$router->register('POST', '/users', [$userController, 'store']);
$router->register('PUT', '/users/{id}', [$userController, 'update']);
$router->register('DELETE', '/users/{id}', [$userController, 'destroy']);

// HRMS
$router->register('GET', '/employees', [$hrController, 'employeesIndex']);
$router->register('POST', '/employees', [$hrController, 'employeesStore']);
$router->register('GET', '/attendance', [$hrController, 'attendanceIndex']);
$router->register('POST', '/attendance', [$hrController, 'attendanceStore']);
$router->register('GET', '/leaves', [$hrController, 'leavesIndex']);
$router->register('POST', '/leaves', [$hrController, 'leavesStore']);
$router->register('GET', '/org-chart', [$hrController, 'orgChart']);
$router->register('GET', '/announcements', [$announcementController, 'index']);
$router->register('POST', '/announcements', [$announcementController, 'store']);

// Recruitment
$router->register('GET', '/jobs', [$recruitmentController, 'jobsIndex']);
$router->register('POST', '/jobs', [$recruitmentController, 'jobsStore']);
$router->register('GET', '/candidates', [$recruitmentController, 'candidatesIndex']);
$router->register('POST', '/candidates', [$recruitmentController, 'candidatesStore']);
$router->register('GET', '/applications', [$recruitmentController, 'applicationsIndex']);
$router->register('POST', '/applications', [$recruitmentController, 'applicationsStore']);
$router->register('GET', '/interviews', [$recruitmentController, 'interviewsIndex']);
$router->register('POST', '/interviews', [$recruitmentController, 'interviewsStore']);
$router->register('GET', '/offers', [$recruitmentController, 'offersIndex']);
$router->register('POST', '/offers', [$recruitmentController, 'offersStore']);

// Consultancy
$router->register('GET', '/projects', [$consultancyController, 'projectsIndex']);
$router->register('POST', '/projects', [$consultancyController, 'projectsStore']);
$router->register('GET', '/milestones', [$consultancyController, 'milestonesIndex']);
$router->register('POST', '/milestones', [$consultancyController, 'milestonesStore']);
$router->register('GET', '/timesheets', [$consultancyController, 'timesheetsIndex']);
$router->register('POST', '/timesheets', [$consultancyController, 'timesheetsStore']);
$router->register('GET', '/invoices', [$consultancyController, 'invoicesIndex']);
$router->register('POST', '/invoices', [$consultancyController, 'invoicesStore']);
$router->register('GET', '/payments', [$consultancyController, 'paymentsIndex']);
$router->register('POST', '/payments', [$consultancyController, 'paymentsStore']);

// Payroll
$router->register('GET', '/payroll-runs', [$payrollController, 'runsIndex']);
$router->register('POST', '/payroll-runs', [$payrollController, 'runsStore']);
$router->register('GET', '/payroll-items', [$payrollController, 'itemsIndex']);
$router->register('POST', '/payroll-items', [$payrollController, 'itemsStore']);

// RBAC
$router->register('GET', '/permissions', [$rbacController, 'permissionsIndex']);
$router->register('GET', '/roles', [$rbacController, 'rolesIndex']);
$router->register('POST', '/roles', [$rbacController, 'rolesStore']);
$router->register('POST', '/roles/{id}/permissions', [$rbacController, 'rolesPermissionsUpdate']);
$router->register('GET', '/user-roles', [$rbacController, 'userRolesIndex']);
$router->register('POST', '/user-roles', [$rbacController, 'userRolesStore']);
$router->register('GET', '/me/permissions', [$rbacController, 'mePermissions']);

// Reports & audits
$router->register('GET', '/reports/summary', [$reportController, 'summary']);
$router->register('GET', '/audits', [$auditController, 'index']);

// Workflow
$router->register('GET', '/rules', [$workflowController, 'rulesIndex']);
$router->register('POST', '/rules', [$workflowController, 'rulesStore']);

// Short-circuit: we return after MVC registrations to avoid legacy route definitions below.
return $router;

// Auth
$router->register('POST', '/auth/login', function (array $req) use ($auth) {
    $body = $req['body'] ?? [];
    $result = $auth->login($body['email'] ?? '', $body['password'] ?? '');
    if (!$result) {
        json_response(['error' => 'Invalid credentials'], 401);
        return;
    }
    json_response($result);
});

$router->register('POST', '/auth/refresh', function (array $req) use ($auth) {
    $body = $req['body'] ?? [];
    $result = $auth->refresh($body['refresh_token'] ?? '');
    if (!$result) {
        json_response(['error' => 'Invalid refresh token'], 401);
        return;
    }
    json_response($result);
});

$router->register('POST', '/auth/logout', function (array $req) use ($auth) {
    $body = $req['body'] ?? [];
    if (!empty($body['refresh_token'])) {
        $auth->revoke($body['refresh_token']);
    }
    json_response(['status' => 'ok']);
});

// Companies
$router->register('POST', '/companies', function (array $req) use ($db, $rbac) {
    $user = Middleware::requireAuth($GLOBALS['auth'], $db);
    if (!$user) {
        return;
    }
    if (!Middleware::requirePermission($rbac, (int) $user['id'], 'platform.companies.create')) {
        return;
    }
    $body = $req['body'] ?? [];
    $id = $db->insert(
        'INSERT INTO companies (name, business_type, modules_enabled, status) VALUES (:name, :type, :modules, "active")',
        [
            'name' => $body['name'] ?? 'New Company',
            'type' => $body['business_type'] ?? 'mixed',
            'modules' => json_encode($body['modules_enabled'] ?? ['hrms']),
        ]
    );
    audit(
        $db,
        (int) $user['company_id'],
        (int) $user['id'],
        'create',
        'company',
        $id,
        null,
        [
            'name' => $body['name'] ?? 'New Company',
            'business_type' => $body['business_type'] ?? 'mixed',
            'modules_enabled' => $body['modules_enabled'] ?? ['hrms'],
        ]
    );
    json_response(['id' => $id], 201);
});

// HRMS: Employees
$router->register('GET', '/employees', function (array $req) use ($db) {
    $user = Middleware::requireAuth($GLOBALS['auth'], $db);
    if (!$user) {
        return;
    }
    if (!Middleware::enforceCompany($user, (int) $user['company_id'])) {
        return;
    }
    $employees = $db->fetchAll(
        'SELECT id, first_name, last_name, email, job_title, department, status FROM employees WHERE company_id = :cid ORDER BY id DESC LIMIT 200',
        ['cid' => $user['company_id']]
    );
    json_response(['data' => $employees]);
});

$router->register('POST', '/employees', function (array $req) use ($db) {
    $user = Middleware::requireAuth($GLOBALS['auth'], $db);
    if (!$user) {
        return;
    }
    if (!Middleware::enforceCompany($user, (int) $user['company_id'])) {
        return;
    }
    $body = $req['body'] ?? [];
    $id = $db->insert(
        'INSERT INTO employees (company_id, first_name, last_name, email, job_title, department, status, hire_date) 
         VALUES (:cid, :first, :last, :email, :job, :dept, :status, :hire_date)',
        [
            'cid' => $user['company_id'],
            'first' => $body['first_name'] ?? '',
            'last' => $body['last_name'] ?? '',
            'email' => $body['email'] ?? '',
            'job' => $body['job_title'] ?? '',
            'dept' => $body['department'] ?? '',
            'status' => $body['status'] ?? 'active',
            'hire_date' => $body['hire_date'] ?? null,
        ]
    );
    audit(
        $db,
        (int) $user['company_id'],
        (int) $user['id'],
        'create',
        'employee',
        $id,
        null,
        [
            'first_name' => $body['first_name'] ?? '',
            'last_name' => $body['last_name'] ?? '',
            'email' => $body['email'] ?? '',
            'job_title' => $body['job_title'] ?? '',
            'department' => $body['department'] ?? '',
            'status' => $body['status'] ?? 'active',
            'hire_date' => $body['hire_date'] ?? null,
        ]
    );
    json_response(['id' => $id], 201);
});

// HRMS: Attendance
$router->register('GET', '/attendance', function (array $req) use ($db) {
    $user = Middleware::requireAuth($GLOBALS['auth'], $db);
    if (!$user) {
        return;
    }
    if (!Middleware::enforceCompany($user, (int) $user['company_id'])) {
        return;
    }
    $rows = $db->fetchAll(
        'SELECT id, employee_id, date, check_in_at, check_out_at, method, notes FROM attendance WHERE company_id = :cid ORDER BY date DESC, id DESC LIMIT 200',
        ['cid' => $user['company_id']]
    );
    json_response(['data' => $rows]);
});

$router->register('POST', '/attendance', function (array $req) use ($db) {
    $user = Middleware::requireAuth($GLOBALS['auth'], $db);
    if (!$user) {
        return;
    }
    if (!Middleware::enforceCompany($user, (int) $user['company_id'])) {
        return;
    }
    $body = $req['body'] ?? [];
    $id = $db->insert(
        'INSERT INTO attendance (company_id, employee_id, date, check_in_at, check_out_at, method, notes)
         VALUES (:cid, :emp, :date, :check_in, :check_out, :method, :notes)',
        [
            'cid' => $user['company_id'],
            'emp' => $body['employee_id'] ?? null,
            'date' => $body['date'] ?? date('Y-m-d'),
            'check_in' => $body['check_in_at'] ?? null,
            'check_out' => $body['check_out_at'] ?? null,
            'method' => $body['method'] ?? null,
            'notes' => $body['notes'] ?? null,
        ]
    );
    audit(
        $db,
        (int) $user['company_id'],
        (int) $user['id'],
        'create',
        'attendance',
        $id,
        null,
        [
            'employee_id' => $body['employee_id'] ?? null,
            'date' => $body['date'] ?? date('Y-m-d'),
            'check_in_at' => $body['check_in_at'] ?? null,
            'check_out_at' => $body['check_out_at'] ?? null,
            'method' => $body['method'] ?? null,
            'notes' => $body['notes'] ?? null,
        ]
    );
    json_response(['id' => $id], 201);
});

// HRMS: Leaves
$router->register('GET', '/leaves', function (array $req) use ($db) {
    $user = Middleware::requireAuth($GLOBALS['auth'], $db);
    if (!$user) {
        return;
    }
    if (!Middleware::enforceCompany($user, (int) $user['company_id'])) {
        return;
    }
    $rows = $db->fetchAll(
        'SELECT id, employee_id, type, start_date, end_date, days, status FROM leaves WHERE company_id = :cid ORDER BY start_date DESC, id DESC LIMIT 200',
        ['cid' => $user['company_id']]
    );
    json_response(['data' => $rows]);
});

$router->register('POST', '/leaves', function (array $req) use ($db) {
    $user = Middleware::requireAuth($GLOBALS['auth'], $db);
    if (!$user) {
        return;
    }
    if (!Middleware::enforceCompany($user, (int) $user['company_id'])) {
        return;
    }
    $body = $req['body'] ?? [];
    $id = $db->insert(
        'INSERT INTO leaves (company_id, employee_id, type, start_date, end_date, days, status)
         VALUES (:cid, :emp, :type, :start_date, :end_date, :days, :status)',
        [
            'cid' => $user['company_id'],
            'emp' => $body['employee_id'] ?? null,
            'type' => $body['type'] ?? 'annual',
            'start_date' => $body['start_date'] ?? null,
            'end_date' => $body['end_date'] ?? null,
            'days' => $body['days'] ?? null,
            'status' => $body['status'] ?? 'pending',
        ]
    );
    audit(
        $db,
        (int) $user['company_id'],
        (int) $user['id'],
        'create',
        'leave',
        $id,
        null,
        [
            'employee_id' => $body['employee_id'] ?? null,
            'type' => $body['type'] ?? 'annual',
            'start_date' => $body['start_date'] ?? null,
            'end_date' => $body['end_date'] ?? null,
            'days' => $body['days'] ?? null,
            'status' => $body['status'] ?? 'pending',
        ]
    );
    json_response(['id' => $id], 201);
});

// HRMS: Org chart
$router->register('GET', '/org-chart', function (array $req) use ($db) {
    $user = Middleware::requireAuth($GLOBALS['auth'], $db);
    if (!$user) {
        return;
    }
    if (!Middleware::enforceCompany($user, (int) $user['company_id'])) {
        return;
    }
    $rows = $db->fetchAll(
        'SELECT id, first_name, last_name, job_title, department, manager_id FROM employees WHERE company_id = :cid',
        ['cid' => $user['company_id']]
    );
    $byId = [];
    foreach ($rows as &$row) {
        $row['reports'] = [];
        $byId[(int) $row['id']] = &$row;
    }
    $roots = [];
    foreach ($rows as &$row) {
        $mgr = $row['manager_id'] ?? null;
        if ($mgr && isset($byId[(int) $mgr])) {
            $byId[(int) $mgr]['reports'][] = &$row;
        } else {
            $roots[] = &$row;
        }
    }
    unset($row);
    json_response(['data' => array_values($roots)]);
});

// HRMS: Announcements
$router->register('GET', '/announcements', function (array $req) use ($db) {
    $user = Middleware::requireAuth($GLOBALS['auth'], $db);
    if (!$user) {
        return;
    }
    if (!Middleware::enforceCompany($user, (int) $user['company_id'])) {
        return;
    }
    $rows = $db->fetchAll(
        'SELECT id, title, audience, start_date, end_date, created_at FROM announcements 
         WHERE company_id = :cid 
         AND (start_date IS NULL OR start_date <= CURDATE())
         AND (end_date IS NULL OR end_date >= CURDATE())
         ORDER BY start_date DESC, id DESC
         LIMIT 200',
        ['cid' => $user['company_id']]
    );
    json_response(['data' => $rows]);
});

$router->register('POST', '/announcements', function (array $req) use ($db) {
    $user = Middleware::requireAuth($GLOBALS['auth'], $db);
    if (!$user) {
        return;
    }
    if (!Middleware::enforceCompany($user, (int) $user['company_id'])) {
        return;
    }
    $body = $req['body'] ?? [];
    $id = $db->insert(
        'INSERT INTO announcements (company_id, title, body, audience, start_date, end_date, created_by) 
         VALUES (:cid, :title, :body, :audience, :start_date, :end_date, :created_by)',
        [
            'cid' => $user['company_id'],
            'title' => $body['title'] ?? 'Announcement',
            'body' => $body['body'] ?? '',
            'audience' => $body['audience'] ?? 'all',
            'start_date' => $body['start_date'] ?? date('Y-m-d'),
            'end_date' => $body['end_date'] ?? null,
            'created_by' => $user['id'],
        ]
    );
    audit(
        $db,
        (int) $user['company_id'],
        (int) $user['id'],
        'create',
        'announcement',
        $id,
        null,
        [
            'title' => $body['title'] ?? 'Announcement',
            'audience' => $body['audience'] ?? 'all',
            'start_date' => $body['start_date'] ?? date('Y-m-d'),
            'end_date' => $body['end_date'] ?? null,
        ]
    );
    json_response(['id' => $id], 201);
});

// Recruitment: Jobs
$router->register('GET', '/jobs', function (array $req) use ($db) {
    $user = Middleware::requireAuth($GLOBALS['auth'], $db);
    if (!$user) {
        return;
    }
    if (!Middleware::enforceCompany($user, (int) $user['company_id'])) {
        return;
    }
    if (!modulesEnabled($db, (int) $user['company_id'], 'recruitment')) {
        return;
    }
    $jobs = $db->fetchAll(
        'SELECT id, title, status, client_id, location FROM job_openings WHERE company_id = :cid LIMIT 200',
        ['cid' => $user['company_id']]
    );
    json_response(['data' => $jobs]);
});

$router->register('POST', '/jobs', function (array $req) use ($db) {
    $user = Middleware::requireAuth($GLOBALS['auth'], $db);
    if (!$user) {
        return;
    }
    if (!Middleware::enforceCompany($user, (int) $user['company_id'])) {
        return;
    }
    if (!modulesEnabled($db, (int) $user['company_id'], 'recruitment')) {
        return;
    }
    $body = $req['body'] ?? [];
    $id = $db->insert(
        'INSERT INTO job_openings (company_id, client_id, title, location, status) VALUES (:cid, :client_id, :title, :location, "open")',
        [
            'cid' => $user['company_id'],
            'client_id' => $body['client_id'] ?? null,
            'title' => $body['title'] ?? '',
            'location' => $body['location'] ?? '',
        ]
    );
    audit(
        $db,
        (int) $user['company_id'],
        (int) $user['id'],
        'create',
        'job_opening',
        $id,
        null,
        [
            'client_id' => $body['client_id'] ?? null,
            'title' => $body['title'] ?? '',
            'location' => $body['location'] ?? '',
        ]
    );
    json_response(['id' => $id], 201);
});

// Recruitment: Candidates
$router->register('GET', '/candidates', function (array $req) use ($db) {
    $user = Middleware::requireAuth($GLOBALS['auth'], $db);
    if (!$user) {
        return;
    }
    if (!Middleware::enforceCompany($user, (int) $user['company_id'])) {
        return;
    }
    if (!modulesEnabled($db, (int) $user['company_id'], 'recruitment')) {
        return;
    }
    $rows = $db->fetchAll(
        'SELECT id, name, email, phone, source, status FROM candidates WHERE company_id = :cid ORDER BY id DESC LIMIT 200',
        ['cid' => $user['company_id']]
    );
    json_response(['data' => $rows]);
});

$router->register('POST', '/candidates', function (array $req) use ($db) {
    $user = Middleware::requireAuth($GLOBALS['auth'], $db);
    if (!$user) {
        return;
    }
    if (!Middleware::enforceCompany($user, (int) $user['company_id'])) {
        return;
    }
    if (!modulesEnabled($db, (int) $user['company_id'], 'recruitment')) {
        return;
    }
    $body = $req['body'] ?? [];
    $id = $db->insert(
        'INSERT INTO candidates (company_id, name, email, phone, source, tags) VALUES (:cid, :name, :email, :phone, :source, :tags)',
        [
            'cid' => $user['company_id'],
            'name' => $body['name'] ?? '',
            'email' => $body['email'] ?? '',
            'phone' => $body['phone'] ?? '',
            'source' => $body['source'] ?? '',
            'tags' => json_encode($body['tags'] ?? []),
        ]
    );
    audit(
        $db,
        (int) $user['company_id'],
        (int) $user['id'],
        'create',
        'candidate',
        $id,
        null,
        [
            'name' => $body['name'] ?? '',
            'email' => $body['email'] ?? '',
            'phone' => $body['phone'] ?? '',
            'source' => $body['source'] ?? '',
            'tags' => $body['tags'] ?? [],
        ]
    );
    json_response(['id' => $id], 201);
});

// Recruitment: Applications
$router->register('GET', '/applications', function (array $req) use ($db) {
    $user = Middleware::requireAuth($GLOBALS['auth'], $db);
    if (!$user) {
        return;
    }
    if (!Middleware::enforceCompany($user, (int) $user['company_id'])) {
        return;
    }
    if (!modulesEnabled($db, (int) $user['company_id'], 'recruitment')) {
        return;
    }
    $rows = $db->fetchAll(
        'SELECT id, job_opening_id, candidate_id, stage, status FROM applications WHERE company_id = :cid ORDER BY id DESC LIMIT 200',
        ['cid' => $user['company_id']]
    );
    json_response(['data' => $rows]);
});

$router->register('POST', '/applications', function (array $req) use ($db) {
    $user = Middleware::requireAuth($GLOBALS['auth'], $db);
    if (!$user) {
        return;
    }
    if (!Middleware::enforceCompany($user, (int) $user['company_id'])) {
        return;
    }
    if (!modulesEnabled($db, (int) $user['company_id'], 'recruitment')) {
        return;
    }
    $body = $req['body'] ?? [];
    $id = $db->insert(
        'INSERT INTO applications (company_id, job_opening_id, candidate_id, stage, status) 
         VALUES (:cid, :job, :candidate, :stage, :status)',
        [
            'cid' => $user['company_id'],
            'job' => $body['job_opening_id'] ?? null,
            'candidate' => $body['candidate_id'] ?? null,
            'stage' => $body['stage'] ?? 'applied',
            'status' => $body['status'] ?? 'active',
        ]
    );
    audit(
        $db,
        (int) $user['company_id'],
        (int) $user['id'],
        'create',
        'application',
        $id,
        null,
        [
            'job_opening_id' => $body['job_opening_id'] ?? null,
            'candidate_id' => $body['candidate_id'] ?? null,
            'stage' => $body['stage'] ?? 'applied',
            'status' => $body['status'] ?? 'active',
        ]
    );
    json_response(['id' => $id], 201);
});

// Recruitment: Interviews
$router->register('GET', '/interviews', function (array $req) use ($db) {
    $user = Middleware::requireAuth($GLOBALS['auth'], $db);
    if (!$user) {
        return;
    }
    if (!Middleware::enforceCompany($user, (int) $user['company_id'])) {
        return;
    }
    if (!modulesEnabled($db, (int) $user['company_id'], 'recruitment')) {
        return;
    }
    $rows = $db->fetchAll(
        'SELECT id, application_id, scheduled_at, mode, outcome FROM interviews WHERE company_id = :cid ORDER BY scheduled_at DESC, id DESC LIMIT 200',
        ['cid' => $user['company_id']]
    );
    json_response(['data' => $rows]);
});

$router->register('POST', '/interviews', function (array $req) use ($db) {
    $user = Middleware::requireAuth($GLOBALS['auth'], $db);
    if (!$user) {
        return;
    }
    if (!Middleware::enforceCompany($user, (int) $user['company_id'])) {
        return;
    }
    if (!modulesEnabled($db, (int) $user['company_id'], 'recruitment')) {
        return;
    }
    $body = $req['body'] ?? [];
    $id = $db->insert(
        'INSERT INTO interviews (company_id, application_id, scheduled_at, mode, outcome) 
         VALUES (:cid, :application, :scheduled_at, :mode, :outcome)',
        [
            'cid' => $user['company_id'],
            'application' => $body['application_id'] ?? null,
            'scheduled_at' => $body['scheduled_at'] ?? null,
            'mode' => $body['mode'] ?? '',
            'outcome' => $body['outcome'] ?? '',
        ]
    );
    audit(
        $db,
        (int) $user['company_id'],
        (int) $user['id'],
        'create',
        'interview',
        $id,
        null,
        [
            'application_id' => $body['application_id'] ?? null,
            'scheduled_at' => $body['scheduled_at'] ?? null,
            'mode' => $body['mode'] ?? '',
            'outcome' => $body['outcome'] ?? '',
        ]
    );
    json_response(['id' => $id], 201);
});

// Recruitment: Offers
$router->register('GET', '/offers', function (array $req) use ($db) {
    $user = Middleware::requireAuth($GLOBALS['auth'], $db);
    if (!$user) {
        return;
    }
    if (!Middleware::enforceCompany($user, (int) $user['company_id'])) {
        return;
    }
    if (!modulesEnabled($db, (int) $user['company_id'], 'recruitment')) {
        return;
    }
    $rows = $db->fetchAll(
        'SELECT id, application_id, amount, currency, start_date, status FROM offers WHERE company_id = :cid ORDER BY id DESC LIMIT 200',
        ['cid' => $user['company_id']]
    );
    json_response(['data' => $rows]);
});

$router->register('POST', '/offers', function (array $req) use ($db) {
    $user = Middleware::requireAuth($GLOBALS['auth'], $db);
    if (!$user) {
        return;
    }
    if (!Middleware::enforceCompany($user, (int) $user['company_id'])) {
        return;
    }
    if (!modulesEnabled($db, (int) $user['company_id'], 'recruitment')) {
        return;
    }
    $body = $req['body'] ?? [];
    $id = $db->insert(
        'INSERT INTO offers (company_id, application_id, amount, currency, start_date, status) 
         VALUES (:cid, :application, :amount, :currency, :start_date, :status)',
        [
            'cid' => $user['company_id'],
            'application' => $body['application_id'] ?? null,
            'amount' => $body['amount'] ?? null,
            'currency' => $body['currency'] ?? 'USD',
            'start_date' => $body['start_date'] ?? null,
            'status' => $body['status'] ?? 'draft',
        ]
    );
    audit(
        $db,
        (int) $user['company_id'],
        (int) $user['id'],
        'create',
        'offer',
        $id,
        null,
        [
            'application_id' => $body['application_id'] ?? null,
            'amount' => $body['amount'] ?? null,
            'currency' => $body['currency'] ?? 'USD',
            'start_date' => $body['start_date'] ?? null,
            'status' => $body['status'] ?? 'draft',
        ]
    );
    json_response(['id' => $id], 201);
});

// Consultancy: Projects
$router->register('GET', '/projects', function (array $req) use ($db) {
    $user = Middleware::requireAuth($GLOBALS['auth'], $db);
    if (!$user) {
        return;
    }
    if (!Middleware::enforceCompany($user, (int) $user['company_id'])) {
        return;
    }
    if (!modulesEnabled($db, (int) $user['company_id'], 'consultancy')) {
        return;
    }
    $projects = $db->fetchAll(
        'SELECT id, name, status, model, budget FROM projects WHERE company_id = :cid LIMIT 200',
        ['cid' => $user['company_id']]
    );
    json_response(['data' => $projects]);
});

$router->register('POST', '/projects', function (array $req) use ($db) {
    $user = Middleware::requireAuth($GLOBALS['auth'], $db);
    if (!$user) {
        return;
    }
    if (!Middleware::enforceCompany($user, (int) $user['company_id'])) {
        return;
    }
    if (!modulesEnabled($db, (int) $user['company_id'], 'consultancy')) {
        return;
    }
    $body = $req['body'] ?? [];
    $id = $db->insert(
        'INSERT INTO projects (company_id, name, client_name, model, budget, status) VALUES (:cid, :name, :client, :model, :budget, :status)',
        [
            'cid' => $user['company_id'],
            'name' => $body['name'] ?? '',
            'client' => $body['client_name'] ?? '',
            'model' => $body['model'] ?? 'hourly',
            'budget' => $body['budget'] ?? 0,
            'status' => $body['status'] ?? 'draft',
        ]
    );
    audit(
        $db,
        (int) $user['company_id'],
        (int) $user['id'],
        'create',
        'project',
        $id,
        null,
        [
            'name' => $body['name'] ?? '',
            'client_name' => $body['client_name'] ?? '',
            'model' => $body['model'] ?? 'hourly',
            'budget' => $body['budget'] ?? 0,
            'status' => $body['status'] ?? 'draft',
        ]
    );
    json_response(['id' => $id], 201);
});

// Projects: Milestones
$router->register('GET', '/milestones', function (array $req) use ($db) {
    $user = Middleware::requireAuth($GLOBALS['auth'], $db);
    if (!$user) {
        return;
    }
    if (!Middleware::enforceCompany($user, (int) $user['company_id'])) {
        return;
    }
    if (!modulesEnabled($db, (int) $user['company_id'], 'consultancy')) {
        return;
    }
    $rows = $db->fetchAll(
        'SELECT id, project_id, name, due_date, amount, status FROM milestones WHERE company_id = :cid ORDER BY due_date DESC, id DESC LIMIT 200',
        ['cid' => $user['company_id']]
    );
    json_response(['data' => $rows]);
});

$router->register('POST', '/milestones', function (array $req) use ($db) {
    $user = Middleware::requireAuth($GLOBALS['auth'], $db);
    if (!$user) {
        return;
    }
    if (!Middleware::enforceCompany($user, (int) $user['company_id'])) {
        return;
    }
    if (!modulesEnabled($db, (int) $user['company_id'], 'consultancy')) {
        return;
    }
    $body = $req['body'] ?? [];
    $id = $db->insert(
        'INSERT INTO milestones (company_id, project_id, name, due_date, amount, status) 
         VALUES (:cid, :project_id, :name, :due_date, :amount, :status)',
        [
            'cid' => $user['company_id'],
            'project_id' => $body['project_id'] ?? null,
            'name' => $body['name'] ?? '',
            'due_date' => $body['due_date'] ?? null,
            'amount' => $body['amount'] ?? null,
            'status' => $body['status'] ?? '',
        ]
    );
    audit(
        $db,
        (int) $user['company_id'],
        (int) $user['id'],
        'create',
        'milestone',
        $id,
        null,
        [
            'project_id' => $body['project_id'] ?? null,
            'name' => $body['name'] ?? '',
            'due_date' => $body['due_date'] ?? null,
            'amount' => $body['amount'] ?? null,
            'status' => $body['status'] ?? '',
        ]
    );
    json_response(['id' => $id], 201);
});

// Projects: Timesheets
$router->register('GET', '/timesheets', function (array $req) use ($db) {
    $user = Middleware::requireAuth($GLOBALS['auth'], $db);
    if (!$user) {
        return;
    }
    if (!Middleware::enforceCompany($user, (int) $user['company_id'])) {
        return;
    }
    if (!modulesEnabled($db, (int) $user['company_id'], 'consultancy')) {
        return;
    }
    $rows = $db->fetchAll(
        'SELECT id, project_id, user_id, date, hours, status, notes FROM timesheets WHERE company_id = :cid ORDER BY date DESC, id DESC LIMIT 200',
        ['cid' => $user['company_id']]
    );
    json_response(['data' => $rows]);
});

$router->register('POST', '/timesheets', function (array $req) use ($db) {
    $user = Middleware::requireAuth($GLOBALS['auth'], $db);
    if (!$user) {
        return;
    }
    if (!Middleware::enforceCompany($user, (int) $user['company_id'])) {
        return;
    }
    if (!modulesEnabled($db, (int) $user['company_id'], 'consultancy')) {
        return;
    }
    $body = $req['body'] ?? [];
    $id = $db->insert(
        'INSERT INTO timesheets (company_id, project_id, user_id, date, hours, notes, status)
         VALUES (:cid, :project_id, :user_id, :date, :hours, :notes, :status)',
        [
            'cid' => $user['company_id'],
            'project_id' => $body['project_id'] ?? null,
            'user_id' => $user['id'],
            'date' => $body['date'] ?? date('Y-m-d'),
            'hours' => $body['hours'] ?? 0,
            'notes' => $body['notes'] ?? '',
            'status' => $body['status'] ?? 'submitted',
        ]
    );
    audit(
        $db,
        (int) $user['company_id'],
        (int) $user['id'],
        'create',
        'timesheet',
        $id,
        null,
        [
            'project_id' => $body['project_id'] ?? null,
            'date' => $body['date'] ?? date('Y-m-d'),
            'hours' => $body['hours'] ?? 0,
            'status' => $body['status'] ?? 'submitted',
        ]
    );
    json_response(['id' => $id], 201);
});

// Projects: Invoices
$router->register('GET', '/invoices', function (array $req) use ($db) {
    $user = Middleware::requireAuth($GLOBALS['auth'], $db);
    if (!$user) {
        return;
    }
    if (!Middleware::enforceCompany($user, (int) $user['company_id'])) {
        return;
    }
    if (!modulesEnabled($db, (int) $user['company_id'], 'consultancy')) {
        return;
    }
    $rows = $db->fetchAll(
        'SELECT id, number, project_id, amount, status, issue_date, due_date FROM invoices WHERE company_id = :cid ORDER BY issue_date DESC, id DESC LIMIT 200',
        ['cid' => $user['company_id']]
    );
    json_response(['data' => $rows]);
});

$router->register('POST', '/invoices', function (array $req) use ($db) {
    $user = Middleware::requireAuth($GLOBALS['auth'], $db);
    if (!$user) {
        return;
    }
    if (!Middleware::enforceCompany($user, (int) $user['company_id'])) {
        return;
    }
    if (!modulesEnabled($db, (int) $user['company_id'], 'consultancy')) {
        return;
    }
    $body = $req['body'] ?? [];
    $id = $db->insert(
        'INSERT INTO invoices (company_id, project_id, placement_id, number, issue_date, due_date, amount, tax, status) 
         VALUES (:cid, :project_id, :placement_id, :number, :issue_date, :due_date, :amount, :tax, :status)',
        [
            'cid' => $user['company_id'],
            'project_id' => $body['project_id'] ?? null,
            'placement_id' => $body['placement_id'] ?? null,
            'number' => $body['number'] ?? uniqid('INV-'),
            'issue_date' => $body['issue_date'] ?? date('Y-m-d'),
            'due_date' => $body['due_date'] ?? null,
            'amount' => $body['amount'] ?? 0,
            'tax' => json_encode($body['tax'] ?? []),
            'status' => $body['status'] ?? 'draft',
        ]
    );
    audit(
        $db,
        (int) $user['company_id'],
        (int) $user['id'],
        'create',
        'invoice',
        $id,
        null,
        [
            'project_id' => $body['project_id'] ?? null,
            'placement_id' => $body['placement_id'] ?? null,
            'number' => $body['number'] ?? null,
            'amount' => $body['amount'] ?? 0,
            'status' => $body['status'] ?? 'draft',
        ]
    );
    json_response(['id' => $id], 201);
});

// Projects: Payments
$router->register('GET', '/payments', function (array $req) use ($db) {
    $user = Middleware::requireAuth($GLOBALS['auth'], $db);
    if (!$user) {
        return;
    }
    if (!Middleware::enforceCompany($user, (int) $user['company_id'])) {
        return;
    }
    if (!modulesEnabled($db, (int) $user['company_id'], 'consultancy')) {
        return;
    }
    $rows = $db->fetchAll(
        'SELECT id, invoice_id, amount, method, paid_at, status FROM payments WHERE company_id = :cid ORDER BY paid_at DESC, id DESC LIMIT 200',
        ['cid' => $user['company_id']]
    );
    json_response(['data' => $rows]);
});

$router->register('POST', '/payments', function (array $req) use ($db) {
    $user = Middleware::requireAuth($GLOBALS['auth'], $db);
    if (!$user) {
        return;
    }
    if (!Middleware::enforceCompany($user, (int) $user['company_id'])) {
        return;
    }
    if (!modulesEnabled($db, (int) $user['company_id'], 'consultancy')) {
        return;
    }
    $body = $req['body'] ?? [];
    $id = $db->insert(
        'INSERT INTO payments (company_id, invoice_id, amount, method, paid_at, reference, status) 
         VALUES (:cid, :invoice_id, :amount, :method, :paid_at, :reference, :status)',
        [
            'cid' => $user['company_id'],
            'invoice_id' => $body['invoice_id'] ?? null,
            'amount' => $body['amount'] ?? 0,
            'method' => $body['method'] ?? '',
            'paid_at' => $body['paid_at'] ?? null,
            'reference' => $body['reference'] ?? '',
            'status' => $body['status'] ?? 'recorded',
        ]
    );
    audit(
        $db,
        (int) $user['company_id'],
        (int) $user['id'],
        'create',
        'payment',
        $id,
        null,
        [
            'invoice_id' => $body['invoice_id'] ?? null,
            'amount' => $body['amount'] ?? 0,
            'method' => $body['method'] ?? '',
            'status' => $body['status'] ?? 'recorded',
        ]
    );
    json_response(['id' => $id], 201);
});

// Payroll
$router->register('GET', '/payroll-runs', function (array $req) use ($db) {
    $user = Middleware::requireAuth($GLOBALS['auth'], $db);
    if (!$user) {
        return;
    }
    if (!Middleware::enforceCompany($user, (int) $user['company_id'])) {
        return;
    }
    $rows = $db->fetchAll(
        'SELECT id, period_start, period_end, status, processed_at FROM payroll_runs WHERE company_id = :cid ORDER BY id DESC LIMIT 100',
        ['cid' => $user['company_id']]
    );
    json_response(['data' => $rows]);
});

$router->register('POST', '/payroll-runs', function (array $req) use ($db) {
    $user = Middleware::requireAuth($GLOBALS['auth'], $db);
    if (!$user) {
        return;
    }
    if (!Middleware::enforceCompany($user, (int) $user['company_id'])) {
        return;
    }
    $body = $req['body'] ?? [];
    $id = $db->insert(
        'INSERT INTO payroll_runs (company_id, period_start, period_end, status) VALUES (:cid, :start, :end, :status)',
        [
            'cid' => $user['company_id'],
            'start' => $body['period_start'] ?? null,
            'end' => $body['period_end'] ?? null,
            'status' => $body['status'] ?? 'draft',
        ]
    );
    audit(
        $db,
        (int) $user['company_id'],
        (int) $user['id'],
        'create',
        'payroll_run',
        $id,
        null,
        [
            'period_start' => $body['period_start'] ?? null,
            'period_end' => $body['period_end'] ?? null,
            'status' => $body['status'] ?? 'draft',
        ]
    );
    json_response(['id' => $id], 201);
});

$router->register('GET', '/payroll-items', function (array $req) use ($db) {
    $user = Middleware::requireAuth($GLOBALS['auth'], $db);
    if (!$user) {
        return;
    }
    if (!Middleware::enforceCompany($user, (int) $user['company_id'])) {
        return;
    }
    $rows = $db->fetchAll(
        'SELECT id, payroll_run_id, employee_id, net_amount FROM payroll_items WHERE company_id = :cid ORDER BY id DESC LIMIT 200',
        ['cid' => $user['company_id']]
    );
    json_response(['data' => $rows]);
});

$router->register('POST', '/payroll-items', function (array $req) use ($db) {
    $user = Middleware::requireAuth($GLOBALS['auth'], $db);
    if (!$user) {
        return;
    }
    if (!Middleware::enforceCompany($user, (int) $user['company_id'])) {
        return;
    }
    $body = $req['body'] ?? [];
    $id = $db->insert(
        'INSERT INTO payroll_items (company_id, payroll_run_id, employee_id, earnings, deductions, net_amount) 
         VALUES (:cid, :run_id, :emp_id, :earnings, :deductions, :net)',
        [
            'cid' => $user['company_id'],
            'run_id' => $body['payroll_run_id'] ?? null,
            'emp_id' => $body['employee_id'] ?? null,
            'earnings' => json_encode($body['earnings'] ?? []),
            'deductions' => json_encode($body['deductions'] ?? []),
            'net' => $body['net_amount'] ?? 0,
        ]
    );
    audit(
        $db,
        (int) $user['company_id'],
        (int) $user['id'],
        'create',
        'payroll_item',
        $id,
        null,
        [
            'payroll_run_id' => $body['payroll_run_id'] ?? null,
            'employee_id' => $body['employee_id'] ?? null,
            'net_amount' => $body['net_amount'] ?? 0,
        ]
    );
    json_response(['id' => $id], 201);
});

// RBAC
$router->register('GET', '/permissions', function (array $req) use ($db) {
    $user = Middleware::requireAuth($GLOBALS['auth'], $db);
    if (!$user) {
        return;
    }
    if (!Middleware::enforceCompany($user, (int) $user['company_id'])) {
        return;
    }
    ensurePermissions($db);
    $rows = $db->fetchAll('SELECT permission_key, description FROM permissions ORDER BY permission_key');
    json_response(['data' => $rows]);
});

$router->register('GET', '/roles', function (array $req) use ($db) {
    $user = Middleware::requireAuth($GLOBALS['auth'], $db);
    if (!$user) {
        return;
    }
    if (!Middleware::enforceCompany($user, (int) $user['company_id'])) {
        return;
    }
    $roles = $db->fetchAll(
        'SELECT id, name, description FROM roles WHERE company_id = :cid ORDER BY name ASC',
        ['cid' => $user['company_id']]
    );
    foreach ($roles as &$role) {
        $perms = $db->fetchAll(
            'SELECT permission_key FROM role_permissions WHERE role_id = :rid',
            ['rid' => $role['id']]
        );
        $role['permissions'] = array_column($perms, 'permission_key');
    }
    unset($role);
    json_response(['data' => $roles]);
});

$router->register('POST', '/roles', function (array $req) use ($db) {
    $user = Middleware::requireAuth($GLOBALS['auth'], $db);
    if (!$user) {
        return;
    }
    if (!Middleware::enforceCompany($user, (int) $user['company_id'])) {
        return;
    }
    $body = $req['body'] ?? [];
    $id = $db->insert(
        'INSERT INTO roles (company_id, name, description) VALUES (:cid, :name, :description)',
        [
            'cid' => $user['company_id'],
            'name' => $body['name'] ?? 'Role',
            'description' => $body['description'] ?? '',
        ]
    );
    audit(
        $db,
        (int) $user['company_id'],
        (int) $user['id'],
        'create',
        'role',
        $id,
        null,
        [
            'name' => $body['name'] ?? 'Role',
            'description' => $body['description'] ?? '',
        ]
    );
    json_response(['id' => $id], 201);
});

$router->register('POST', '/roles/{id}/permissions', function (array $req) use ($db) {
    $user = Middleware::requireAuth($GLOBALS['auth'], $db);
    if (!$user) {
        return;
    }
    if (!Middleware::enforceCompany($user, (int) $user['company_id'])) {
        return;
    }
    $roleId = (int) ($req['params']['id'] ?? 0);
    $role = $db->fetchOne('SELECT id, company_id FROM roles WHERE id = :id', ['id' => $roleId]);
    if (!$role || (int) $role['company_id'] !== (int) $user['company_id']) {
        json_response(['error' => 'Role not found'], 404);
        return;
    }
    $body = $req['body'] ?? [];
    $permissions = $body['permissions'] ?? [];
    if (!is_array($permissions) || empty($permissions)) {
        json_response(['error' => 'permissions array required'], 422);
        return;
    }
    ensurePermissions($db);
    if (!empty($body['replace'])) {
        $db->execute('DELETE FROM role_permissions WHERE role_id = :role_id', ['role_id' => $roleId]);
    }
    foreach ($permissions as $perm) {
        $db->execute(
            'INSERT IGNORE INTO role_permissions (role_id, permission_key) VALUES (:role_id, :perm)',
            ['role_id' => $roleId, 'perm' => $perm]
        );
    }
    audit(
        $db,
        (int) $user['company_id'],
        (int) $user['id'],
        'update',
        'role_permissions',
        $roleId,
        null,
        ['permissions' => $permissions]
    );
    json_response(['status' => 'ok']);
});

$router->register('GET', '/user-roles', function (array $req) use ($db) {
    $user = Middleware::requireAuth($GLOBALS['auth'], $db);
    if (!$user) {
        return;
    }
    if (!Middleware::enforceCompany($user, (int) $user['company_id'])) {
        return;
    }
    $rows = $db->fetchAll(
        'SELECT ur.user_id, ur.role_id, r.name FROM user_roles ur 
         JOIN roles r ON r.id = ur.role_id
         WHERE r.company_id = :cid',
        ['cid' => $user['company_id']]
    );
    json_response(['data' => $rows]);
});

$router->register('POST', '/user-roles', function (array $req) use ($db) {
    $user = Middleware::requireAuth($GLOBALS['auth'], $db);
    if (!$user) {
        return;
    }
    if (!Middleware::enforceCompany($user, (int) $user['company_id'])) {
        return;
    }
    $body = $req['body'] ?? [];
    $roleId = (int) ($body['role_id'] ?? 0);
    $targetUserId = (int) ($body['user_id'] ?? 0);
    $role = $db->fetchOne('SELECT id, company_id FROM roles WHERE id = :id', ['id' => $roleId]);
    $targetUser = $db->fetchOne('SELECT id, company_id FROM users WHERE id = :id', ['id' => $targetUserId]);
    if (!$role || (int) $role['company_id'] !== (int) $user['company_id']) {
        json_response(['error' => 'Role not found'], 404);
        return;
    }
    if (!$targetUser || (int) $targetUser['company_id'] !== (int) $user['company_id']) {
        json_response(['error' => 'User not found'], 404);
        return;
    }
    $db->execute(
        'INSERT IGNORE INTO user_roles (user_id, role_id) VALUES (:user_id, :role_id)',
        ['user_id' => $targetUserId, 'role_id' => $roleId]
    );
    audit(
        $db,
        (int) $user['company_id'],
        (int) $user['id'],
        'create',
        'user_role',
        $targetUserId,
        null,
        ['role_id' => $roleId]
    );
    json_response(['status' => 'ok']);
});

// Reports
$router->register('GET', '/reports/summary', function (array $req) use ($db) {
    $user = Middleware::requireAuth($GLOBALS['auth'], $db);
    if (!$user) {
        return;
    }
    if (!Middleware::enforceCompany($user, (int) $user['company_id'])) {
        return;
    }
    $cid = (int) $user['company_id'];
    $summary = [
        'employees' => (int) ($db->fetchOne('SELECT COUNT(*) c FROM employees WHERE company_id = :cid', ['cid' => $cid])['c'] ?? 0),
        'jobs' => (int) ($db->fetchOne('SELECT COUNT(*) c FROM job_openings WHERE company_id = :cid', ['cid' => $cid])['c'] ?? 0),
        'candidates' => (int) ($db->fetchOne('SELECT COUNT(*) c FROM candidates WHERE company_id = :cid', ['cid' => $cid])['c'] ?? 0),
        'projects' => (int) ($db->fetchOne('SELECT COUNT(*) c FROM projects WHERE company_id = :cid', ['cid' => $cid])['c'] ?? 0),
        'invoices_due' => (float) ($db->fetchOne('SELECT SUM(amount) total FROM invoices WHERE company_id = :cid AND status IN ("sent","overdue")', ['cid' => $cid])['total'] ?? 0),
        'timesheet_hours' => (float) ($db->fetchOne('SELECT SUM(hours) total FROM timesheets WHERE company_id = :cid AND date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)', ['cid' => $cid])['total'] ?? 0),
    ];
    json_response(['data' => $summary]);
});

$router->register('GET', '/audits', function (array $req) use ($db) {
    $user = Middleware::requireAuth($GLOBALS['auth'], $db);
    if (!$user) {
        return;
    }
    if (!Middleware::enforceCompany($user, (int) $user['company_id'])) {
        return;
    }
    $rows = $db->fetchAll(
        'SELECT id, action, entity, entity_id, user_id, ip, created_at FROM audits WHERE company_id = :cid ORDER BY id DESC LIMIT 200',
        ['cid' => $user['company_id']]
    );
    json_response(['data' => $rows]);
});

// Workflow rules
$router->register('GET', '/rules', function (array $req) use ($db) {
    $user = Middleware::requireAuth($GLOBALS['auth'], $db);
    if (!$user) {
        return;
    }
    if (!Middleware::enforceCompany($user, (int) $user['company_id'])) {
        return;
    }
    $rules = $db->fetchAll(
        'SELECT id, name, trigger_key, active, priority FROM rules WHERE company_id = :cid ORDER BY priority ASC',
        ['cid' => $user['company_id']]
    );
    json_response(['data' => $rules]);
});

$router->register('POST', '/rules', function (array $req) use ($db) {
    $user = Middleware::requireAuth($GLOBALS['auth'], $db);
    if (!$user) {
        return;
    }
    if (!Middleware::enforceCompany($user, (int) $user['company_id'])) {
        return;
    }
    $body = $req['body'] ?? [];
    $id = $db->insert(
        'INSERT INTO rules (company_id, name, trigger_key, conditions, actions, priority, active) 
         VALUES (:cid, :name, :trigger_key, :conditions, :actions, :priority, :active)',
        [
            'cid' => $user['company_id'],
            'name' => $body['name'] ?? 'Rule',
            'trigger_key' => $body['trigger_key'] ?? 'custom.event',
            'conditions' => json_encode($body['conditions'] ?? []),
            'actions' => json_encode($body['actions'] ?? []),
            'priority' => $body['priority'] ?? 100,
            'active' => !empty($body['active']) ? 1 : 0,
        ]
    );
    audit(
        $db,
        (int) $user['company_id'],
        (int) $user['id'],
        'create',
        'rule',
        $id,
        null,
        [
            'name' => $body['name'] ?? 'Rule',
            'trigger_key' => $body['trigger_key'] ?? 'custom.event',
            'priority' => $body['priority'] ?? 100,
            'active' => !empty($body['active']) ? 1 : 0,
        ]
    );
    json_response(['id' => $id], 201);
});

function defaultPermissionSet(): array
{
    return [
        'hrms.employees.read' => 'View employees',
        'hrms.employees.write' => 'Manage employees',
        'hrms.attendance.write' => 'Add attendance',
        'hrms.leaves.manage' => 'Manage leaves',
        'hrms.announcements.manage' => 'Manage announcements',
        'rbac.roles.manage' => 'Manage roles and permissions',
        'rbac.assignments.manage' => 'Assign roles to users',
        'reports.view' => 'View reports',
        'recruitment.jobs.manage' => 'Manage jobs and candidates',
        'consultancy.projects.manage' => 'Manage projects and billing',
        'payroll.manage' => 'Manage payroll runs and items',
        'workflow.manage' => 'Manage workflow rules',
    ];
}

function ensurePermissions(Db $db): array
{
    $perms = defaultPermissionSet();
    foreach ($perms as $key => $description) {
        $db->execute(
            'INSERT IGNORE INTO permissions (permission_key, description) VALUES (:key, :description)',
            ['key' => $key, 'description' => $description]
        );
    }
    return $perms;
}

function modulesEnabled(Db $db, int $companyId, string $module): bool
{
    $row = $db->fetchOne('SELECT modules_enabled FROM companies WHERE id = :id', ['id' => $companyId]);
    $modules = $row && !empty($row['modules_enabled']) ? json_decode($row['modules_enabled'], true) : [];
    if (!in_array($module, $modules ?? [], true)) {
        json_response(['error' => 'Module disabled'], 403);
        return false;
    }
    return true;
}

return $router;

