<?php
class ReportController {
    public static function summary(): void {
        $user = Middleware::requireAuth();
        Middleware::requireSuperAdmin($user);
        $db   = Database::getInstance();

        $result = [];

        $stmt = $db->query("SELECT COUNT(*) FROM franchises WHERE status='active'");
        $result['active_franchises'] = (int)$stmt->fetchColumn();

        $stmt = $db->query("SELECT COUNT(*) FROM clients");
        $result['total_clients'] = (int)$stmt->fetchColumn();

        $stmt = $db->query("SELECT COALESCE(SUM(total_amount),0) FROM invoices WHERE payment_status='paid'");
        $result['total_revenue'] = (float)$stmt->fetchColumn();

        $stmt = $db->query("SELECT COALESCE(SUM(total_amount),0) FROM invoices WHERE MONTH(created_at)=MONTH(CURDATE()) AND YEAR(created_at)=YEAR(CURDATE()) AND payment_status='paid'");
        $result['this_month_revenue'] = (float)$stmt->fetchColumn();

        $stmt = $db->query("SELECT COUNT(*) FROM invoices WHERE payment_status='unpaid'");
        $result['unpaid_invoices'] = (int)$stmt->fetchColumn();

        $stmt = $db->query("SELECT COUNT(*) FROM quotations WHERE status='draft'");
        $result['pending_quotations'] = (int)$stmt->fetchColumn();

        $stmt = $db->query("SELECT COALESCE(SUM(total_amount),0) FROM invoices WHERE payment_status='unpaid'");
        $result['outstanding_amount'] = (float)$stmt->fetchColumn();

        Response::success($result);
    }

    public static function franchiseDashboard(): void {
        $user     = Middleware::requireAuth();
        $franchId = Middleware::scopedFranchiseId($user);
        if (!$franchId) Response::error('franchise_id required', 422);

        $db = Database::getInstance();
        $result = [];

        $stmt = $db->prepare("SELECT COUNT(*) FROM clients WHERE franchise_id=?");
        $stmt->execute([$franchId]);
        $result['total_clients'] = (int)$stmt->fetchColumn();

        $stmt = $db->prepare("SELECT COALESCE(SUM(total_amount),0) FROM invoices WHERE franchise_id=? AND payment_status='paid' AND MONTH(created_at)=MONTH(CURDATE()) AND YEAR(created_at)=YEAR(CURDATE())");
        $stmt->execute([$franchId]);
        $result['this_month_revenue'] = (float)$stmt->fetchColumn();

        $stmt = $db->prepare("SELECT COUNT(*) FROM quotations WHERE franchise_id=? AND status IN ('draft','sent')");
        $stmt->execute([$franchId]);
        $result['pending_quotations'] = (int)$stmt->fetchColumn();

        $stmt = $db->prepare("SELECT COUNT(*) FROM invoices WHERE franchise_id=? AND payment_status='unpaid'");
        $stmt->execute([$franchId]);
        $result['unpaid_invoices'] = (int)$stmt->fetchColumn();

        $stmt = $db->prepare("SELECT COALESCE(SUM(total_amount),0) FROM invoices WHERE franchise_id=? AND payment_status='unpaid'");
        $stmt->execute([$franchId]);
        $result['outstanding_amount'] = (float)$stmt->fetchColumn();

        // Recent invoices
        $stmt = $db->prepare("SELECT i.id, i.invoice_no, i.total_amount, i.payment_status, i.created_at, c.name AS client_name
            FROM invoices i JOIN clients c ON c.id=i.client_id
            WHERE i.franchise_id=? ORDER BY i.created_at DESC LIMIT 5");
        $stmt->execute([$franchId]);
        $result['recent_invoices'] = $stmt->fetchAll();

        Response::success($result);
    }

    public static function revenueByFranchise(): void {
        $user = Middleware::requireAuth();
        Middleware::requireSuperAdmin($user);
        $db   = Database::getInstance();

        $from = Request::query('from', date('Y-01-01'));
        $to   = Request::query('to', date('Y-12-31'));

        $stmt = $db->prepare("SELECT f.id, f.co_name, f.alpha_code,
            COALESCE(SUM(CASE WHEN i.payment_status='paid' THEN i.total_amount ELSE 0 END), 0) AS paid_revenue,
            COALESCE(SUM(CASE WHEN i.payment_status='unpaid' THEN i.total_amount ELSE 0 END), 0) AS outstanding,
            COUNT(DISTINCT i.id) AS invoice_count,
            COUNT(DISTINCT c.id) AS client_count
            FROM franchises f
            LEFT JOIN invoices i ON i.franchise_id = f.id AND i.created_at BETWEEN ? AND ?
            LEFT JOIN clients c ON c.franchise_id = f.id
            WHERE f.status = 'active'
            GROUP BY f.id ORDER BY paid_revenue DESC");
        $stmt->execute([$from . ' 00:00:00', $to . ' 23:59:59']);

        Response::success($stmt->fetchAll());
    }

    public static function monthlyRevenue(): void {
        $user     = Middleware::requireAuth();
        $db       = Database::getInstance();
        $year     = Request::query('year', date('Y'));
        $franchId = Middleware::scopedFranchiseId($user);

        $where  = ['YEAR(created_at) = ?', "payment_status = 'paid'"];
        $params = [$year];
        if ($franchId) { $where[] = 'franchise_id = ?'; $params[] = $franchId; }
        $ws = implode(' AND ', $where);

        $stmt = $db->prepare("SELECT MONTH(created_at) AS month, MONTHNAME(created_at) AS month_name,
            COALESCE(SUM(total_amount),0) AS revenue, COUNT(*) AS invoice_count
            FROM invoices WHERE $ws
            GROUP BY MONTH(created_at) ORDER BY MONTH(created_at)");
        $stmt->execute($params);

        Response::success($stmt->fetchAll());
    }

    public static function serviceBreakdown(): void {
        $user     = Middleware::requireAuth();
        $franchId = Middleware::scopedFranchiseId($user);
        $db       = Database::getInstance();

        $where  = ["payment_status = 'paid'"];
        $params = [];
        if ($franchId) { $where[] = 'franchise_id = ?'; $params[] = $franchId; }
        $ws = implode(' AND ', $where);

        $stmt = $db->prepare("SELECT service_type, COUNT(*) AS count, COALESCE(SUM(total_amount),0) AS revenue
            FROM invoices WHERE $ws AND service_type IS NOT NULL
            GROUP BY service_type ORDER BY revenue DESC LIMIT 20");
        $stmt->execute($params);

        Response::success($stmt->fetchAll());
    }

    public static function topClients(): void {
        $user     = Middleware::requireAuth();
        $franchId = Middleware::scopedFranchiseId($user);
        $db       = Database::getInstance();

        $where  = ["i.payment_status = 'paid'"];
        $params = [];
        if ($franchId) { $where[] = 'i.franchise_id = ?'; $params[] = $franchId; }
        $ws = implode(' AND ', $where);

        $stmt = $db->prepare("SELECT c.id, c.name, c.client_ref_no, f.co_name AS franchise_name,
            COUNT(DISTINCT i.id) AS invoice_count,
            COALESCE(SUM(i.total_amount),0) AS total_spent
            FROM invoices i
            JOIN clients c ON c.id = i.client_id
            JOIN franchises f ON f.id = i.franchise_id
            WHERE $ws GROUP BY c.id ORDER BY total_spent DESC LIMIT 10");
        $stmt->execute($params);

        Response::success($stmt->fetchAll());
    }

    /** Lists the report types available to the current user. */
    public static function catalog(): void {
        Middleware::requireAuth();
        $types = [];
        foreach (ReportBuilder::TYPES as $slug => $label) {
            $types[] = ['type' => $slug, 'label' => $label];
        }
        Response::success(['types' => $types, 'formats' => ReportExporter::FORMATS]);
    }

    /** Returns one report as JSON for on-screen display. */
    public static function run(string $type): void {
        $user = Middleware::requireAuth();
        if (!ReportBuilder::isType($type)) Response::error('Unknown report type', 404);

        $filters = ReportBuilder::filters($user);
        self::assertScope($user, $filters);

        $report = ReportBuilder::build($type, $filters);
        Response::success([
            'type'    => $type,
            'title'   => $report['title'],
            'columns' => $report['columns'],
            'rows'    => $report['rows'],
            'summary' => $report['summary'],
            'filters' => $filters,
        ]);
    }

    /** Downloads one report as CSV, Excel or PDF. */
    public static function export(string $type, string $format): void {
        $user = Middleware::requireAuth();
        if (!ReportBuilder::isType($type))       Response::error('Unknown report type', 404);
        if (!ReportExporter::isFormat($format))  Response::error('Unsupported export format', 422);

        $filters = ReportBuilder::filters($user);
        self::assertScope($user, $filters);

        $report = ReportBuilder::build($type, $filters);
        ReportExporter::send(
            $format,
            $report['title'],
            $report['columns'],
            $report['rows'],
            ReportBuilder::metaFor($filters)
        );
    }

    /**
     * A franchise user may only ever report on their own franchise.
     * scopedFranchiseId already forces this, so this guards the super-admin
     * path where franchise_id arrives from the query string.
     */
    private static function assertScope(array $user, array $filters): void {
        if ($user['role'] === 'super_admin') return;
        if ((int)($filters['franchise_id'] ?? 0) !== (int)$user['franchise_id']) {
            Response::error('Forbidden — not your franchise', 403);
        }
    }

    public static function servicesIndex(): void {
        Middleware::requireAuth();
        $db       = Database::getInstance();
        $category = Request::query('category', '');
        $where    = ['is_active = 1'];
        $params   = [];
        if ($category) { $where[] = 'category = ?'; $params[] = $category; }
        $stmt = $db->prepare('SELECT * FROM services_catalog WHERE ' . implode(' AND ', $where) . ' ORDER BY category, service_name');
        $stmt->execute($params);
        Response::success($stmt->fetchAll());
    }

    public static function servicesCategories(): void {
        Middleware::requireAuth();
        $db   = Database::getInstance();
        $stmt = $db->query("SELECT DISTINCT category FROM services_catalog WHERE is_active=1 ORDER BY category");
        Response::success($stmt->fetchAll(PDO::FETCH_COLUMN));
    }
}
