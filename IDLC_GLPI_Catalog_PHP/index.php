<?php
declare(strict_types=1);

ini_set('session.use_strict_mode', '1');

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if (!isset($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(24));
}

$catalogPath = __DIR__ . '/data/catalog.json';
$data = json_decode((string)file_get_contents($catalogPath), true);
$rows = $data['rows'] ?? [];
$api = (string)($_GET['api'] ?? '');

function respond(int $status, array $payload): never {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, max-age=0');
    header('X-Content-Type-Options: nosniff');

    echo json_encode(
        $payload,
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );
    exit;
}

if ($api !== '') {

    if ($_SERVER['REQUEST_METHOD'] === 'GET' && $api === 'health') {
        respond(200, [
            'ok' => true,
            'mode' => 'standalone-demo',
            'glpi_connected' => false
        ]);
    }

    if ($_SERVER['REQUEST_METHOD'] === 'GET' && $api === 'catalog') {
        respond(200, [
            'source' => $data['source'],
            'headers' => $data['headers'],
            'rows' => $rows
        ]);
    }

    if ($_SERVER['REQUEST_METHOD'] === 'GET' && $api === 'tickets') {
        respond(200, [
            'tickets' => array_values($_SESSION['demo_tickets'] ?? []),
            'mode' => 'session-only'
        ]);
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && $api === 'ticket') {

        if (!hash_equals(
            $_SESSION['csrf'],
            (string)($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '')
        )) {
            respond(403, [
                'error' => 'Invalid form token. Refresh the page.'
            ]);
        }

        $incoming = json_decode(
            (string)file_get_contents('php://input'),
            true
        );

        if (!is_array($incoming)) {
            respond(400, ['error' => 'Invalid JSON request.']);
        }

        $id = filter_var(
            $incoming['catalog_id'] ?? null,
            FILTER_VALIDATE_INT
        );

        $selected = null;

        foreach ($rows as $entry) {
            if ((int)$entry['id'] === $id) {
                $selected = $entry;
                break;
            }
        }

        if (!$selected) {
            respond(422, [
                'error' => 'Choose a valid catalog entry.'
            ]);
        }

        $name = trim((string)($incoming['requester'] ?? ''));
        $description = trim(
            (string)($incoming['description'] ?? '')
        );

        if (
            strlen($name) > 360 ||
            strlen($description) > 7200 ||
            strlen($description) < 10
        ) {
            respond(422, [
                'error' => 'Provide a description of at least 10 characters (max 1800) and a short requester name.'
            ]);
        }

        if (count($_SESSION['demo_tickets'] ?? []) >= 100) {
            respond(429, [
                'error' => 'Demo ticket limit reached for this session.'
            ]);
        }

        $ticket = [
            'ticket_no' => 'DEMO-' . date('ymd') . '-' .
                str_pad(
                    (string)(count($_SESSION['demo_tickets'] ?? []) + 1),
                    3,
                    '0',
                    STR_PAD_LEFT
                ),
            'created_at' => date('c'),
            'catalog_id' => (int)$selected['id'],
            'main_category' => $selected['Main Category'],
            'subcategory' => $selected['Sub-category'],
            'service_item' => $selected['Service Item'],
            'ticket_type' => $selected['Ticket Type'],
            'sla_priority' => $selected['SLA Tier / Priority'],
            'sla_profile' => $selected['GLPI SLA Profile'],
            'response_minutes' => $selected['Response / TTO (min)'],
            'resolution_hours' => $selected['Resolution / TTR (hrs)'],
            'requester' => $name,
            'description' => $description,
            'status' => 'Demo only — not submitted to GLPI'
        ];

        $_SESSION['demo_tickets'][] = $ticket;

        respond(201, [
            'ticket' => $ticket,
            'glpi_submitted' => false
        ]);
    }

    respond(404, ['error' => 'Unknown API endpoint.']);
}

$catalogJson = json_encode(
    $data,
    JSON_UNESCAPED_UNICODE |
    JSON_UNESCAPED_SLASHES |
    JSON_HEX_TAG |
    JSON_HEX_AMP |
    JSON_HEX_APOS |
    JSON_HEX_QUOT
);

$csrf = htmlspecialchars(
    $_SESSION['csrf'],
    ENT_QUOTES,
    'UTF-8'
);
?>

<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="color-scheme" content="light">

    <title>IDLC | IT Service Catalog & SLA</title>

    <link rel="stylesheet" href="assets/style.css">

    <!-- =========================================
         IDLC RED THEME
         ========================================= -->
    <style>

        /* Main sidebar */
        .sidebar {
            background: #80111D !important;
            background-color: #80111D !important;
            color: #FFFFFF !important;
        }

        /* Brand */
        .brand {
            background: transparent !important;
            color: #FFFFFF !important;
        }

        .brand-mark,
        .brand-sub {
            color: #FFFFFF !important;
        }

        /* Sidebar section headings */
        .nav-kicker {
            color: #FFD6D9 !important;
        }

        /* Sidebar navigation */
        .nav-link {
            color: #FFFFFF !important;
        }

        /* Active navigation */
        .nav-link.active {
            background: #A32532 !important;
            color: #FFFFFF !important;
            border-left-color: #F0B44C !important;
        }

        /* Hover navigation */
        .nav-link:hover {
            background: #992532 !important;
            color: #FFFFFF !important;
        }

        /* Sidebar icons */
        .nav-icon {
            color: #FFFFFF !important;
        }

        /* Navigation counts */
        .nav-count {
            color: #FFFFFF !important;
            border-color: rgba(255,255,255,0.35) !important;
        }

        /* Sidebar category directory */
        .side-categories,
        .side-categories button {
            color: #FFFFFF !important;
        }

        .side-categories button:hover {
            color: #FFE0E0 !important;
        }

        /* Bottom status */
        .sidebar-bottom {
            background: rgba(255,255,255,0.10) !important;
            color: #FFFFFF !important;
            border-color: rgba(255,255,255,0.15) !important;
        }

        .sidebar-bottom small {
            color: #FFD6D9 !important;
        }

        /* Main overview banner */
        .hero-banner {
            background: linear-gradient(
                120deg,
                #80111D 0%,
                #991827 55%,
                #A32532 100%
            ) !important;

            color: #FFFFFF !important;
        }

        /* Banner heading */
        .hero-banner h2 {
            color: #FFFFFF !important;
        }

        /* Banner description */
        .hero-banner p {
            color: #FFFFFF !important;
        }

        /* Banner label */
        .hero-tag {
            background: rgba(255,255,255,0.15) !important;
            color: #FFFFFF !important;
        }

        /* Decorative banner artwork */
        .hero-art .art-square {
            background: #FFFFFF !important;
            color: #80111D !important;
        }

        /* Main page background */
        body,
        .main-area,
        .content {
            background-color: #F3F6FA;
        }

        /* Keep dashboard cards white */
        .metrics > *,
        .category-grid > * {
            background-color: #FFFFFF;
        }

        /* Buttons */
        .btn-primary {
            background: #991827 !important;
            border-color: #991827 !important;
            color: #FFFFFF !important;
        }

        .btn-primary:hover {
            background: #80111D !important;
            border-color: #80111D !important;
        }

        /* Link accent */
        .text-button:hover {
            color: #991827 !important;
        }

    </style>

</head>

<body>

<div class="app-shell">

    <!-- SIDEBAR -->
    <aside class="sidebar" id="sidebar">

        <div class="brand">
            <div class="brand-mark">
                IDLC
                <span class="brand-line"></span>
            </div>
            <div class="brand-sub">
                IT SERVICE MANAGEMENT
            </div>
        </div>

        <div class="nav-kicker">WORKSPACE</div>

        <nav class="nav" aria-label="Main navigation">

            <button class="nav-link active" data-view="overview">
                <span class="nav-icon">▦</span>
                Overview
            </button>

            <button class="nav-link" data-view="catalog">
                <span class="nav-icon">▤</span>
                Service Catalog
                <span class="nav-count" id="navCount">80</span>
            </button>

            <button class="nav-link" data-view="tickets">
                <span class="nav-icon">▣</span>
                Demo Tickets
                <span class="nav-count" id="ticketCount">0</span>
            </button>

        </nav>

        <div class="nav-kicker catalog-kicker">
            CATEGORY DIRECTORY
        </div>

        <div id="sideCategories" class="side-categories"></div>

         <!-- <div class="sidebar-bottom">
            <span class="status-dot"></span>
            STANDALONE DEMO
            <small>GLPI API · Not connected</small>
        </div>
         -->

    </aside>

    <!-- MAIN AREA -->
    <div class="main-area">

        <header class="topbar">

            <button
                class="menu-btn"
                id="menuBtn"
                aria-label="Toggle menu"
            >☰</button>

            <div class="crumb">
                IT OPERATIONS
                <span>/</span>
                <strong id="breadcrumb">Overview</strong>
            </div>

            <div class="top-right">
                <span class="env-pill">
                    <span class="status-dot"></span>
                    DEMO ENVIRONMENT
                </span>

                <span class="user-avatar">IT</span>
            </div>

        </header>

        <main class="content">

            <!-- OVERVIEW -->
            <section id="overviewView" class="view">

                <div class="page-heading">

                    <div>
                        <div class="eyebrow">
                            HELPDESK SERVICE MANAGEMENT
                        </div>

                        <h1>
                            IT Service Catalog <span>& SLA</span>
                        </h1>

                        <p>
                            Explore approved catalog mappings, review response
                            commitments, and prepare helpdesk requests.
                        </p>
                    </div>

                    <button class="btn btn-primary" id="openCatalogBtn">
                        Explore catalog <span>→</span>
                    </button>

                </div>

                <!-- RED CATALOG OVERVIEW BANNER -->
                <div class="hero-banner">

                    <div>
                        <span class="hero-tag">
                            CATALOG OVERVIEW
                        </span>

                        <h2>
                            One place for service categories,<br>
                            priorities and support timelines.
                        </h2>

                        <p>
                            Structured directly from the uploaded
                            Catalog SLA worksheet.
                        </p>
                    </div>

                    <div class="hero-art" aria-hidden="true">
                        <div class="art-circle one"></div>
                        <div class="art-circle two"></div>

                        <div class="art-square">
                            IT<span>✓</span>
                        </div>
                    </div>

                </div>

                <!-- STATISTICS -->
                <div class="metrics" id="metrics"></div>

                <div class="section-title">
                    <div>
                        <h2>Explore by category</h2>
                        <p>
                            Select a service area to see relevant entries
                            and SLA details.
                        </p>
                    </div>

                    <button class="text-button" id="viewAllBtn">
                        View all catalog →
                    </button>
                </div>

                <div class="category-grid" id="categoryCards"></div>

                <div class="info-strip">
                    <div class="info-glyph">i</div>

                     <div>
                        <!-- <strong>About SLA assignments</strong> -->

                        <!-- <p>
                            Values are reproduced from the workbook.
                            Blank entries are kept unresolved, and the
                            final GLPI assignment should be verified
                            against impact, urgency, and internal
                            approval policy.
                        </p> -->
                    </div>
                </div>

            </section>

            <!-- SERVICE CATALOG -->
            <section id="catalogView" class="view hidden">

                <div class="page-heading compact">

                    <div>
                        <div class="eyebrow">
                            CATALOG SLA WORKSHEET
                        </div>

                        <h1>
                            Service <span>Catalog</span>
                        </h1>

                        <p>
                            Search, filter, and inspect the original
                            80 mapped catalog rows.
                        </p>
                    </div>

                    <button class="btn btn-outline" id="exportCsv">
                        ↓ Export filtered CSV
                    </button>

                </div>

                <!-- FILTERS -->
                <div class="filter-panel">

                    <label class="search-field">
                        <span>⌕</span>

                        <input
                            type="search"
                            id="searchInput"
                            placeholder="Search services, categories, SLA, remarks..."
                            autocomplete="off"
                            aria-label="Search catalog"
                        >
                    </label>

                    <div class="filter-row">

                        <label>
                            Category
                            <select id="categoryFilter">
                                <option value="">All categories</option>
                            </select>
                        </label>

                        <label>
                            Ticket type
                            <select id="typeFilter">
                                <option value="">All types</option>
                            </select>
                        </label>

                        <label>
                            SLA priority
                            <select id="priorityFilter">
                                <option value="">All priorities</option>
                            </select>
                        </label>

                        <label>
                            Mapping
                            <select id="mappingFilter">
                                <option value="">All entries</option>
                                <option value="mapped">Mapped only</option>
                                <option value="review">Needs confirmation</option>
                            </select>
                        </label>

                        <button class="reset-btn" id="clearFilters">
                            Clear filters
                        </button>

                    </div>

                </div>

                <!-- CATALOG TABLE -->
                <div class="table-card">

                    <div class="table-meta">
                        <div>
                            <strong id="resultCount">80 services</strong>
                            <span>
                                Click any row for complete SLA details
                            </span>
                        </div>

                        <div class="table-legend">
                            <span class="legend-dot navy"></span>
                            Mapped

                            <span class="legend-dot amber"></span>
                            Needs confirmation
                        </div>
                    </div>

                    <div class="table-scroll">

                        <table id="catalogTable">

                            <thead>
                                <tr>
                                    <th>Service item</th>
                                    <th>Main category / Sub-category</th>
                                    <th>Ticket type</th>
                                    <th>Criticality</th>
                                    <th>Priority</th>
                                    <th>Response</th>
                                    <th>Resolution</th>
                                    <th>Support</th>
                                    <th></th>
                                </tr>
                            </thead>

                            <tbody id="catalogBody"></tbody>

                        </table>

                    </div>

                    <div id="emptyState" class="empty-state hidden">
                        No catalog services match those filters.
                    </div>

                </div>

                <div class="foot-note">
                    The source workbook does not contain an
                    “Affected System” column. System names are
                    not inferred from Remarks.
                </div>

            </section>

            <!-- DEMO TICKETS -->
            <section id="ticketsView" class="view hidden">

                <div class="page-heading compact">

                    <div>
                        <div class="eyebrow">
                            SIMULATED WORKFLOW
                        </div>

                        <h1>Demo <span>Tickets</span></h1>

                        <p>
                            Test the future helpdesk ticket flow
                            without sending anything to GLPI.
                        </p>
                    </div>

                    <span class="demo-label">SESSION ONLY</span>

                </div>

                <div class="info-strip demo-warning">

                    <div class="info-glyph">!</div>

                    <div>
                        <strong>Not a live GLPI connection</strong>

                        <p>
                            Tickets are saved only in this browser's
                            PHP server session. They are not submitted,
                            assigned, escalated, or synchronized with
                            the production helpdesk.
                        </p>
                    </div>

                </div>

                <div class="table-card">

                    <div class="table-meta">
                        <strong id="ticketsResult">
                            0 demo tickets
                        </strong>

                        <button
                            class="btn btn-primary btn-sm"
                            id="newTicketBtn"
                        >
                            + New demo ticket
                        </button>
                    </div>

                    <div id="ticketsList" class="demo-tickets"></div>

                </div>

            </section>

        </main>

        <footer class="footer">
            IDLC · IT Service Management
            <span>
                Standalone PHP prototype · Catalog SLA source
            </span>
        </footer>

    </div>

</div>

<!-- DRAWER OVERLAY -->
<div class="overlay hidden" id="drawerOverlay"></div>

<!-- SERVICE DETAIL DRAWER -->
<aside
    class="detail-drawer hidden"
    id="detailDrawer"
    aria-label="Service details"
    aria-modal="true"
    role="dialog"
>

    <div class="drawer-top">
        <span>
            SERVICE DETAILS
            <span class="detail-id" id="detailId"></span>
        </span>

        <button
            class="close-btn"
            id="closeDrawer"
            aria-label="Close details"
        >×</button>
    </div>

    <div id="detailContent"></div>

</aside>

<!-- CREATE TICKET MODAL -->
<div class="modal-overlay hidden" id="ticketModal">

    <section
        class="modal"
        role="dialog"
        aria-modal="true"
        aria-label="Create demo ticket"
    >

        <div class="modal-header">

            <div>
                <div class="eyebrow">TEST WORKFLOW</div>
                <h2>Create a demo ticket</h2>
            </div>

            <button
                class="close-btn"
                id="closeTicketModal"
                aria-label="Close"
            >×</button>

        </div>

        <form id="ticketForm">

            <label>
                Catalog service
                <span class="required">*</span>

                <select id="ticketService" required></select>
            </label>

            <label>
                Requester (optional)

                <input
                    id="ticketRequester"
                    maxlength="90"
                    placeholder="e.g. Employee / Department"
                >
            </label>

            <label>
                Issue description
                <span class="required">*</span>

                <textarea
                    id="ticketDescription"
                    rows="4"
                    maxlength="1800"
                    minlength="10"
                    required
                    placeholder="Describe the issue. Do not enter passwords, customer data or other confidential information."
                ></textarea>
            </label>

            <div class="selected-sla" id="selectedSla"></div>

            <div id="formError" class="form-error hidden"></div>

            <div class="modal-actions">

                <button
                    type="button"
                    class="btn btn-outline"
                    id="cancelTicket"
                >
                    Cancel
                </button>

                <button
                    type="submit"
                    class="btn btn-primary"
                    id="submitTicket"
                >
                    Create demo ticket
                </button>

            </div>

            <p class="modal-foot">
                This creates a local simulation only.
                No GLPI API call is made.
            </p>

        </form>

    </section>

</div>

<!-- TOAST MESSAGE -->
<div id="toast" class="toast hidden" role="status"></div>

<!-- EXISTING JAVASCRIPT DATA -->
<script>
    window.CATALOG_DATA = <?= $catalogJson ?>;
    window.CSRF_TOKEN = "<?= $csrf ?>";
</script>

<!-- EXISTING APPLICATION JAVASCRIPT -->
<script src="assets/app.js" defer></script>

</body>
</html>
