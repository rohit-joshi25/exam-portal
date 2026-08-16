<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>VidyaSetu Documentation</title>
    @include('partials.favicon', ['useVidyasetuDefault' => true])
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('document/assets/documentation.css') }}">
    <style>
        /* Mobile Responsive Styles */
        @media (max-width: 850px) {
            .page.layout { display: flex; flex-direction: column; }
            .sidebar { width: 100%; position: static; height: auto; border-right: none; border-bottom: 1px solid #e2e8f0; padding: 20px 5%; display: flex; flex-wrap: wrap; gap: 10px; align-items: center; justify-content: center; }
            .sidebar a { margin: 0; padding: 8px 12px; font-size: 13px; border-radius: 6px; border-left: none !important; background: #f1f5f9; }
            .sidebar p.sidebar-title { width: 100%; text-align: center; margin-bottom: 10px; }
            .content { padding: 30px 5%; width: 100%; box-sizing: border-box; }
            .grid.two, .grid.three, .grid.four { grid-template-columns: 1fr !important; }
            .hero-inner h1 { font-size: 32px; line-height: 1.3; }
            .hero-inner p { font-size: 16px; }
            .topbar-inner { flex-direction: column; gap: 15px; padding: 15px 5% !important; height: auto !important; }
            .nav { justify-content: center; flex-wrap: wrap; gap: 10px; height: auto !important; }
            .demo-step { flex-direction: column; gap: 15px; text-align: left; }
            .demo-step strong { margin-bottom: 5px; }
            .timeline-item { flex-direction: column; align-items: flex-start; gap: 10px; padding-left: 30px; }
            .timeline-item .tag { position: relative; right: auto; top: auto; transform: none; display: inline-block; margin-top: 10px; }
            .callout, .code { overflow-x: auto; }
        }
    </style>
</head>
<body>
    <header class="topbar">
        <div class="topbar-inner">
            <a class="brand" href="{{ route('documentation.index') }}"><span class="brand-mark">V</span> VidyaSetu Documentation</a>
            <nav class="nav">
                <a class="active" href="{{ route('documentation.index') }}">Home</a>
                <a href="{{ route('documentation.project') }}">Project Documentation</a>
                <a href="{{ route('documentation.user') }}">User Docs</a>
                <a class="login-pill" href="{{ route('welcome') }}">Website</a>
            </nav>
        </div>
    </header>

    <section class="hero client">
        <div class="hero-inner">
            <span class="eyebrow">Official Documentation Pack</span>
            <h1>Online Examination Management System</h1>
            <p>Client-facing project documentation and user-facing operating guides for the VidyaSetu platform.</p>
        </div>
    </section>

    <main class="page">
        <section class="section">
            <span class="kicker">Choose Document</span>
            <h2>VidyaSetu Documentation Folder</h2>
            <p>Use these pages for client review, onboarding, and internal training.</p>
            <div class="grid two">
                <a class="card blue" href="{{ route('documentation.project') }}">
                    <div class="icon">P</div>
                    <h3>Project Documentation</h3>
                    <p>Business overview, scope, modules, roles, technology stack, timeline, deliverables, and roadmap.</p>
                </a>
                <a class="card purple" href="{{ route('documentation.user') }}">
                    <div class="icon">U</div>
                    <h3>User Docs</h3>
                    <p>Step-by-step guides for Super Admin, Admin, Staff, and Students using the VidyaSetu platform.</p>
                </a>
            </div>
        </section>
    </main>
</body>
</html>
