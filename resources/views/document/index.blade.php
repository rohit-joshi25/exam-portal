<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>OEMS Documentation</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('document/assets/documentation.css') }}">
</head>
<body>
    <header class="topbar">
        <div class="topbar-inner">
            <a class="brand" href="{{ route('documentation.index') }}"><span class="brand-mark">O</span> OEMS Documentation</a>
            <nav class="nav">
                <a class="active" href="{{ route('documentation.index') }}">Home</a>
                <a href="{{ route('documentation.project') }}">Project Documentation</a>
                <a href="{{ route('documentation.user') }}">User Docs</a>
            </nav>
        </div>
    </header>

    <section class="hero client">
        <div class="hero-inner">
            <span class="eyebrow">Official Documentation Pack</span>
            <h1>Online Examination Management System</h1>
            <p>Client-facing project documentation and user-facing operating guides for the OEMS platform.</p>
        </div>
    </section>

    <main class="page">
        <section class="section">
            <span class="kicker">Choose Document</span>
            <h2>OEMS Documentation Folder</h2>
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
                    <p>Step-by-step guides for Super Admin, Admin, Staff, and Students using the OEMS platform.</p>
                </a>
            </div>
        </section>
    </main>
</body>
</html>

