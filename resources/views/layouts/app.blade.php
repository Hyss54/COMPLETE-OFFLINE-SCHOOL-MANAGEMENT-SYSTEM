<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="sms-health-url" content="{{ route('api.health') }}">
    <title>@yield('title', 'Dashboard') — {{ $smsSchool->short_name ?? 'SMS' }} Offline School Management</title>
    <link rel="stylesheet" href="{{ asset('assets/css/fonts.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/bootstrap-icons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/app.css') }}">
    @stack('styles')
</head>
<body>
<div class="sms-shell">
    <!-- Left Enterprise Sidebar -->
    <aside class="sms-sidebar no-print" id="smsSidebar">
        <div class="sms-sidebar-brand d-flex align-items-center gap-2">
            @if(!empty($smsSchool?->logo_path) && file_exists(public_path($smsSchool->logo_path)))
                <img src="{{ asset($smsSchool->logo_path) }}" alt="Logo" class="rounded bg-white p-1" style="width:38px;height:38px;object-fit:contain;">
            @else
                <div class="rounded bg-white text-primary d-flex align-items-center justify-content-center fw-bold" style="width:38px;height:38px;color:var(--sms-navy-900)!important;">
                    <i class="bi bi-mortarboard-fill fs-5"></i>
                </div>
            @endif
            <div class="overflow-hidden">
                <div class="fw-bold text-white text-truncate" style="font-size:0.95rem;">{{ $smsSchool->short_name ?? 'EduCore' }} SMS</div>
                <div class="text-white-50 text-truncate" style="font-size:0.72rem;">Offline LAN Edition</div>
            </div>
        </div>

        <nav class="nav flex-column pb-4">
            <div class="sms-nav-section">Core Workspace</div>
            @can('dashboard.view')
                <a class="nav-link {{ request()->routeIs('dashboard', 'home') ? 'active' : '' }}" href="{{ route('dashboard') }}">
                    <i class="bi bi-speedometer2"></i> <span>Dashboard</span>
                </a>
            @endcan

            @can('academic_structure.view')
                <div class="sms-nav-section">School Structure</div>
                <a class="nav-link {{ request()->routeIs('academic.structure.*') ? 'active' : '' }}" href="{{ route('academic.structure.index', ['tab' => 'years']) }}">
                    <i class="bi bi-calendar3"></i> <span>Years &amp; Terms</span>
                </a>
                <a class="nav-link {{ request()->input('tab') === 'levels' ? 'active' : '' }}" href="{{ route('academic.structure.index', ['tab' => 'levels']) }}">
                    <i class="bi bi-diagram-3"></i> <span>Levels, Classes &amp; Arms</span>
                </a>
                <a class="nav-link {{ request()->input('tab') === 'programmes' ? 'active' : '' }}" href="{{ route('academic.structure.index', ['tab' => 'programmes']) }}">
                    <i class="bi bi-journals"></i> <span>Programmes &amp; Subjects</span>
                </a>
                <a class="nav-link {{ request()->input('tab') === 'rules' ? 'active' : '' }}" href="{{ route('academic.structure.index', ['tab' => 'rules']) }}">
                    <i class="bi bi-award"></i> <span>Promotion &amp; Graduation</span>
                </a>
            @endcan

            @if(auth()->user()->can('users.view') || auth()->user()->can('roles.view') || auth()->user()->can('settings.view') || auth()->user()->can('audit.view'))
                <div class="sms-nav-section">Administration &amp; Security</div>
                @can('users.view')
                    <a class="nav-link {{ request()->routeIs('admin.users.*') ? 'active' : '' }}" href="{{ route('admin.users.index') }}">
                        <i class="bi bi-people-fill"></i> <span>User Accounts</span>
                    </a>
                @endcan
                @can('roles.view')
                    <a class="nav-link {{ request()->routeIs('admin.roles.*') ? 'active' : '' }}" href="{{ route('admin.roles.index') }}">
                        <i class="bi bi-shield-lock-fill"></i> <span>Roles &amp; Permissions</span>
                    </a>
                @endcan
                @can('settings.view')
                    <a class="nav-link {{ request()->routeIs('admin.settings.*') ? 'active' : '' }}" href="{{ route('admin.settings.index') }}">
                        <i class="bi bi-sliders"></i> <span>School Settings</span>
                    </a>
                @endcan
                @can('audit.view')
                    <a class="nav-link {{ request()->routeIs('admin.audit.*') ? 'active' : '' }}" href="{{ route('admin.audit.index') }}">
                        <i class="bi bi-journal-check"></i> <span>Audit &amp; Login Logs</span>
                    </a>
                @endcan
                @can('backups.manage')
                    <a class="nav-link {{ request()->routeIs('admin.backups.*') ? 'active' : '' }}" href="{{ route('admin.backups.index') }}">
                        <i class="bi bi-hdd-stack-fill"></i> <span>Backups &amp; Restore</span>
                    </a>
                @endcan
            @endif

            <div class="sms-nav-section">Student Administration</div>
            @can('admissions.view')
                <a class="nav-link {{ request()->routeIs('admissions.*') ? 'active' : '' }}" href="{{ route('admissions.index') }}">
                    <i class="bi bi-person-plus"></i> <span>Admissions</span>
                </a>
            @endcan
            @can('students.view')
                <a class="nav-link {{ request()->routeIs('students.index', 'students.create', 'students.show', 'students.id-card', 'students.qr-lookup') ? 'active' : '' }}" href="{{ route('students.index') }}">
                    <i class="bi bi-person-badge"></i> <span>Students Directory</span>
                </a>
            @endcan
            @can('students.view_own_children')
                <a class="nav-link {{ request()->routeIs('students.my-children') ? 'active' : '' }}" href="{{ route('students.my-children') }}">
                    <i class="bi bi-people"></i> <span>My Children</span>
                </a>
            @endcan
            @can('students.view_self')
                <a class="nav-link {{ request()->routeIs('students.my-profile') ? 'active' : '' }}" href="{{ route('students.my-profile') }}">
                    <i class="bi bi-person-vcard"></i> <span>My Student Profile</span>
                </a>
            @endcan

            <div class="sms-nav-section">Academic Operations</div>
            @can('academics.view')
                <a class="nav-link {{ request()->routeIs('academics.operations.*') ? 'active' : '' }}" href="{{ route('academics.operations.index') }}">
                    <i class="bi bi-book"></i> <span>Classes &amp; Teaching</span>
                </a>
                <a class="nav-link {{ request()->routeIs('academics.timetables.*') ? 'active' : '' }}" href="{{ route('academics.timetables.index') }}">
                    <i class="bi bi-grid-3x3-gap"></i> <span>Timetables</span>
                </a>
            @endcan
            @can('attendance.view')
                <a class="nav-link {{ request()->routeIs('academics.attendance.index') ? 'active' : '' }}" href="{{ route('academics.attendance.index') }}">
                    <i class="bi bi-check2-square"></i> <span>Student Attendance</span>
                </a>
            @endcan
            @can('exams.view')
                <a class="nav-link {{ request()->routeIs('academics.exams.*') ? 'active' : '' }}" href="{{ route('academics.exams.index') }}">
                    <i class="bi bi-clipboard-data"></i> <span>Examinations &amp; Results</span>
                </a>
            @endcan
            @if(auth()->user()->can('exams.manage') || auth()->user()->can('students.manage'))
                <a class="nav-link {{ request()->routeIs('academics.promotions.*') ? 'active' : '' }}" href="{{ route('academics.promotions.index') }}">
                    <i class="bi bi-arrow-up-right-square"></i> <span>Promotions</span>
                </a>
            @endif
            @if(auth()->user()->can('students.view_own_children') || auth()->user()->can('students.view_self'))
                <a class="nav-link {{ request()->routeIs('academics.exams.my-results') ? 'active' : '' }}" href="{{ route('academics.exams.my-results') }}">
                    <i class="bi bi-file-earmark-check"></i> <span>Published Results</span>
                </a>
            @endif

            <div class="sms-nav-section">Finance &amp; Accounts</div>
            @can('finance.view')
                <a class="nav-link {{ request()->routeIs('finance.index', 'finance.invoices.*', 'finance.receipt*', 'finance.statement*') ? 'active' : '' }}" href="{{ route('finance.index') }}">
                    <i class="bi bi-cash-coin"></i> <span>Fee Billing &amp; Receipts</span>
                </a>
                <a class="nav-link {{ request()->routeIs('finance.structures') ? 'active' : '' }}" href="{{ route('finance.structures') }}">
                    <i class="bi bi-list-columns-reverse"></i> <span>Fee Structures</span>
                </a>
                <a class="nav-link {{ request()->routeIs('finance.discounts') ? 'active' : '' }}" href="{{ route('finance.discounts') }}">
                    <i class="bi bi-percent"></i> <span>Scholarships &amp; Discounts</span>
                </a>
                <a class="nav-link {{ request()->routeIs('finance.adjustments') ? 'active' : '' }}" href="{{ route('finance.adjustments') }}">
                    <i class="bi bi-arrow-counterclockwise"></i> <span>Adjustments &amp; Reversals</span>
                </a>
                <a class="nav-link {{ request()->routeIs('finance.expenses') ? 'active' : '' }}" href="{{ route('finance.expenses') }}">
                    <i class="bi bi-receipt"></i> <span>Expenses &amp; Vouchers</span>
                </a>
                <a class="nav-link {{ request()->routeIs('finance.reports') ? 'active' : '' }}" href="{{ route('finance.reports') }}">
                    <i class="bi bi-journal-text"></i> <span>Cashbook &amp; Reports</span>
                </a>
            @endcan
            @if(auth()->user()->can('students.view_own_children') || auth()->user()->can('students.view_self'))
                <a class="nav-link {{ request()->routeIs('finance.my-fees') ? 'active' : '' }}" href="{{ route('finance.my-fees') }}">
                    <i class="bi bi-wallet2"></i> <span>Fee Statement &amp; Receipts</span>
                </a>
            @endif

            <div class="sms-nav-section">Institutional Operations</div>
            @can('hr.view')
                <a class="nav-link {{ request()->routeIs('hr.*') ? 'active' : '' }}" href="{{ route('hr.index') }}">
                    <i class="bi bi-person-workspace"></i> <span>Staff &amp; HR</span>
                </a>
            @endcan
            @can('library.view')
                <a class="nav-link {{ request()->routeIs('library.*') ? 'active' : '' }}" href="{{ route('library.index') }}">
                    <i class="bi bi-bookshelf"></i> <span>Library</span>
                </a>
            @endcan
            @can('students.view_self')
                <a class="nav-link {{ request()->routeIs('library.my-borrowings') ? 'active' : '' }}" href="{{ route('library.my-borrowings') }}">
                    <i class="bi bi-book-half"></i> <span>My Library Books</span>
                </a>
            @endcan
            @can('inventory.view')
                <a class="nav-link {{ request()->routeIs('inventory.*') ? 'active' : '' }}" href="{{ route('inventory.index') }}">
                    <i class="bi bi-box-seam"></i> <span>Inventory &amp; Assets</span>
                </a>
            @endcan
            @if(($smsSchool->transport_enabled ?? true) && auth()->user()->can('transport.view'))
                <a class="nav-link {{ request()->routeIs('transport.*') ? 'active' : '' }}" href="{{ route('transport.index') }}">
                    <i class="bi bi-bus-front"></i> <span>Transport</span>
                </a>
            @endif
            @if(($smsSchool->boarding_enabled ?? true) && auth()->user()->can('boarding.view'))
                <a class="nav-link {{ request()->routeIs('boarding.*') ? 'active' : '' }}" href="{{ route('boarding.index') }}">
                    <i class="bi bi-building"></i> <span>Boarding</span>
                </a>
            @endif
            @can('discipline.view')
                <a class="nav-link {{ request()->routeIs('welfare.discipline.*') ? 'active' : '' }}" href="{{ route('welfare.discipline.index') }}">
                    <i class="bi bi-shield-exclamation"></i> <span>Discipline &amp; Welfare</span>
                </a>
            @endcan
            @can('medical.view')
                <a class="nav-link {{ request()->routeIs('welfare.medical.*') ? 'active' : '' }}" href="{{ route('welfare.medical.index') }}">
                    <i class="bi bi-heart-pulse"></i> <span>Sickbay &amp; Medical</span>
                </a>
            @endcan

            <div class="sms-nav-section">Reports &amp; Communication</div>
            @can('reports.view')
                <a class="nav-link {{ request()->routeIs('reports.*') ? 'active' : '' }}" href="{{ route('reports.index') }}">
                    <i class="bi bi-file-earmark-bar-graph"></i> <span>Reports Center</span>
                </a>
            @endcan
            @can('communications.view')
                <a class="nav-link {{ request()->routeIs('communications.*') ? 'active' : '' }}" href="{{ route('communications.index') }}">
                    <i class="bi bi-megaphone"></i> <span>Communications</span>
                </a>
            @endcan
        </nav>
    </aside>

    <!-- Main Workspace -->
    <div class="sms-main">
        <!-- Top Navigation -->
        <header class="sms-topbar no-print d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="d-flex align-items-center gap-2">
                <button class="btn btn-sm btn-outline-secondary d-lg-none" type="button" id="smsSidebarToggle">
                    <i class="bi bi-list"></i>
                </button>
                <div>
                    <span class="fw-semibold text-dark">{{ $smsSchool->name ?? 'School Management System' }}</span>
                    <span class="badge bg-light text-secondary border ms-2">{{ strtoupper(str_replace('_', ' ', $smsSchool->curriculum_type ?? 'ghana_nacca')) }}</span>
                </div>
            </div>

            <div class="d-flex flex-wrap align-items-center gap-2">
                <!-- Academic Year & Term Selector -->
                @if($smsYears->isNotEmpty())
                    <form action="{{ route('context.switch') }}" method="POST" class="d-flex align-items-center gap-1">
                        @csrf
                        <select name="academic_year_id" class="form-select form-select-sm" style="width:auto;" onchange="this.form.submit()" aria-label="Academic Year">
                            @foreach($smsYears as $yr)
                                <option value="{{ $yr->id }}" {{ ($activeAcademicYear?->id === $yr->id) ? 'selected' : '' }}>
                                    {{ $yr->name }}
                                </option>
                            @endforeach
                        </select>
                        @if($smsTerms->isNotEmpty())
                            <select name="term_id" class="form-select form-select-sm" style="width:auto;" onchange="this.form.submit()" aria-label="Term">
                                @foreach($smsTerms as $tm)
                                    <option value="{{ $tm->id }}" {{ ($activeTerm?->id === $tm->id) ? 'selected' : '' }}>
                                        {{ $tm->name }}
                                    </option>
                                @endforeach
                            </select>
                        @endif
                    </form>
                @endif

                <!-- Live LAN & DB Status -->
                <span id="lan-server-status" class="sms-status-pill online">
                    <i class="bi bi-hdd-network-fill"></i> LAN Server &amp; DB Online
                </span>

                <!-- Internal Notifications Bell -->
                <a href="{{ route('profile.show') }}" class="btn btn-sm btn-light border position-relative" title="Notifications">
                    <i class="bi bi-bell-fill text-secondary"></i>
                    @if(($smsUnreadNotifications ?? 0) > 0)
                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">{{ $smsUnreadNotifications }}</span>
                    @endif
                </a>

                <!-- User Profile Menu -->
                <div class="dropdown">
                    <button class="btn btn-sm btn-light border dropdown-toggle d-flex align-items-center gap-2" type="button" data-bs-toggle="dropdown">
                        <i class="bi bi-person-circle text-primary"></i>
                        <span class="fw-medium">{{ auth()->user()->full_name }}</span>
                        <span class="badge bg-primary-subtle text-primary-emphasis">{{ auth()->user()->primaryRole()?->name ?? 'User' }}</span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                        <li><a class="dropdown-item" href="{{ route('profile.show') }}"><i class="bi bi-person me-2"></i>My Profile &amp; Password</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <form action="{{ route('logout') }}" method="POST">
                                @csrf
                                <button type="submit" class="dropdown-item text-danger"><i class="bi bi-box-arrow-right me-2"></i>Sign Out</button>
                            </form>
                        </li>
                    </ul>
                </div>
            </div>
        </header>

        <!-- Network Disconnect Banner -->
        <div id="lan-offline-banner" class="alert alert-danger rounded-0 mb-0 d-none py-2 px-4 no-print">
            <i class="bi bi-exclamation-octagon-fill me-2"></i>
            <strong>Connection Warning:</strong> Cannot reach the local school server or MariaDB database. Unsaved inputs are preserved locally in your browser until the LAN connection recovers.
        </div>

        <!-- Main Content -->
        <main class="sms-content">
            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif
            @if(session('status'))
                <div class="alert alert-info alert-dismissible fade show" role="alert">
                    <i class="bi bi-info-circle-fill me-2"></i>{{ session('status') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif
            @if($errors->any())
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <strong><i class="bi bi-exclamation-triangle-fill me-1"></i>Please check the following:</strong>
                    <ul class="mb-0 mt-1">
                        @foreach($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</div>

<script src="{{ asset('assets/js/bootstrap.bundle.min.js') }}"></script>
<script src="{{ asset('assets/js/chart.umd.js') }}"></script>
<script src="{{ asset('assets/js/app.js') }}"></script>
@stack('scripts')
</body>
</html>
