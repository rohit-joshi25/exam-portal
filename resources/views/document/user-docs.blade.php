<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>VidyaSetu User Docs</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800;900&family=Fira+Code:wght@500&display=swap" rel="stylesheet">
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
                <a href="{{ route('documentation.index') }}">Home</a>
                <a href="{{ route('documentation.project') }}">Project Documentation</a>
                <a class="active" href="{{ route('documentation.user') }}">User Docs</a>
                <a class="login-pill" href="{{ route('welcome') }}">Website</a>
            </nav>
        </div>
    </header>

    <section class="hero">
        <div class="hero-inner">
            <span class="eyebrow">User Guide & Operating Manual</span>
            <h1>VidyaSetu User Documentation</h1>
            <p>Step-by-step operating guide for Super Admins, Institution Admins, Staff, and Students using the Online Examination Management System.</p>
        </div>
    </section>

    <main class="page layout">
        <aside class="sidebar">
            <p class="sidebar-title">User Docs</p>
            <a href="#overview">Overview</a>
            <a href="#login">Login & Security</a>
            <a href="#superadmin">Super Admin Guide</a>
            <a href="#admin">Admin Guide</a>
            <a href="#staff">Staff Guide</a>
            <a href="#student">Student Guide</a>
            <a href="#exam-flow">Exam Flow</a>
            <a href="#reports">Reports</a>
            <a href="#troubleshooting">Troubleshooting</a>
            <a href="#faq">FAQ</a>
        </aside>

        <div class="content">
            <section id="overview" class="section">
                <span class="kicker">Project Overview</span>
                <h2>How VidyaSetu Works</h2>
                <p>VidyaSetu is organized into separate portals. Each user logs in through their assigned route and only sees actions allowed by their role.</p>
                <div class="grid three">
                    <div class="card purple">
                        <div class="icon">SA</div>
                        <h3>Super Admin Portal</h3>
                        <p>Controls institutions, admins, permissions, system settings, security logs, and global reports.</p>
                    </div>
                    <div class="card blue">
                        <div class="icon">AD</div>
                        <h3>Admin Portal</h3>
                        <p>Manages institution-level students, staff, exams, question bank, schedules, monitoring, and reports.</p>
                    </div>
                    <div class="card green">
                        <div class="icon">ST</div>
                        <h3>Student Portal</h3>
                        <p>Lets students view exams, attempt assessments, check notifications, update profile, and access e-learning resources.</p>
                    </div>
                </div>
            </section>

            <section id="login" class="section soft-blue">
                <span class="kicker">Login & Security</span>
                <h2>Accessing the Platform</h2>
                <div class="grid two">
                    <div class="card blue">
                        <h3>Login URLs</h3>
                        <ul class="list">
                            <li>Public Website: /</li>
                            <li>Super Admin Login: /superadmin/login</li>
                            <li>Admin Login: /admin/login</li>
                            <li>Student Login: /student/login</li>
                        </ul>
                    </div>
                    <div class="card purple">
                        <h3>Security Rules</h3>
                        <ul class="list">
                            <li>Use assigned credentials only.</li>
                            <li>OTP screens may appear for protected admin access.</li>
                            <li>Repeated failed attempts may be throttled temporarily.</li>
                            <li>Always logout after completing work on shared systems.</li>
                        </ul>
                    </div>
                </div>
                <div class="callout" style="margin-top:16px">
                    <h3>Password & OTP Guidance</h3>
                    <p>If OTP is enabled, enter the code sent to the registered channel. If login fails, check credentials, account status, internet connection, and whether the correct portal URL is being used.</p>
                </div>
            </section>

            <section id="superadmin" class="section soft-purple">
                <span class="kicker">Super Admin</span>
                <h2>Super Admin Operating Guide</h2>
                <div class="grid two">
                    <div class="card purple">
                        <h3>Core Responsibilities</h3>
                        <ul class="list">
                            <li>Manage institutions and institution analytics.</li>
                            <li>Create, update, suspend, or review admins.</li>
                            <li>Approve or reject admin and staff requests.</li>
                            <li>Configure role permissions for controlled access.</li>
                            <li>Review security logs and export audit records.</li>
                        </ul>
                    </div>
                    <div class="card blue">
                        <h3>Recommended Workflow</h3>
                        <ul class="list">
                            <li>Login through /superadmin/login.</li>
                            <li>Open Dashboard to review system summary.</li>
                            <li>Create or verify institution profile.</li>
                            <li>Add assigned admins or approve admin requests.</li>
                            <li>Review permissions before handing account access.</li>
                            <li>Monitor institution reports and security logs weekly.</li>
                        </ul>
                    </div>
                </div>
                <div class="grid two" style="margin-top:16px">
                    <div class="card green">
                        <h3>Institution Management</h3>
                        <ul class="list">
                            <li>Open Institutions section.</li>
                            <li>Create or update institution details.</li>
                            <li>Review analytics and suspension status.</li>
                            <li>Attach admins to the correct institution.</li>
                        </ul>
                    </div>
                    <div class="card red">
                        <h3>Security Logs</h3>
                        <ul class="list">
                            <li>Open Security Logs section.</li>
                            <li>Filter suspicious activity by date or user.</li>
                            <li>Export logs when required for compliance.</li>
                            <li>Investigate repeated failed logins immediately.</li>
                        </ul>
                    </div>
                </div>
            </section>

            <section id="admin" class="section soft-green">
                <span class="kicker">Institution Admin</span>
                <h2>Admin Operating Guide</h2>
                <div class="grid two">
                    <div class="card green">
                        <h3>Daily Admin Tasks</h3>
                        <ul class="list">
                            <li>Review dashboard for exams, students, and notifications.</li>
                            <li>Maintain student records and status.</li>
                            <li>Create and organize question bank entries.</li>
                            <li>Build exams and assign selected questions.</li>
                            <li>Schedule exams and verify attempt controls.</li>
                            <li>Monitor live attempts and review reports.</li>
                        </ul>
                    </div>
                    <div class="card blue">
                        <h3>Student Management</h3>
                        <ul class="list">
                            <li>Open Students section from Admin panel.</li>
                            <li>Add new student with required profile fields.</li>
                            <li>Assign class, subject, and institution mapping.</li>
                            <li>Update student status if access must be restricted.</li>
                            <li>Review student detail page for history and profile information.</li>
                        </ul>
                    </div>
                </div>

                <div class="grid two" style="margin-top:16px">
                    <div class="card purple">
                        <h3>Question Bank Steps</h3>
                        <ul class="list">
                            <li>Go to Questions.</li>
                            <li>Select class, subject, type, marks, and difficulty.</li>
                            <li>Enter question text and answer options where applicable.</li>
                            <li>Select correct option for objective questions.</li>
                            <li>Attach passage when creating passage-based questions.</li>
                            <li>Save and verify status before using in an exam.</li>
                        </ul>
                    </div>
                    <div class="card orange">
                        <h3>Exam Creation Steps</h3>
                        <ul class="list">
                            <li>Open Exams and choose Create.</li>
                            <li>Enter title, class, subject, session, and exam type.</li>
                            <li>Set duration, pass marks, total marks, and instructions.</li>
                            <li>Enable negative marking or shuffle options if required.</li>
                            <li>Select questions and confirm marks/serial order.</li>
                            <li>Save exam and move to scheduling.</li>
                        </ul>
                    </div>
                </div>

                <div class="grid two" style="margin-top:16px">
                    <div class="card cyan">
                        <h3>Schedule & Attempt Control</h3>
                        <ul class="list">
                            <li>Open Exam Schedule.</li>
                            <li>Select exam and define start/end date and time.</li>
                            <li>Verify the exam is available to intended students.</li>
                            <li>Use Attempt Control for special attempt handling.</li>
                            <li>Check expired exams after the end window.</li>
                        </ul>
                    </div>
                    <div class="card red">
                        <h3>Live Monitoring</h3>
                        <ul class="list">
                            <li>Open Live Monitor during exam window.</li>
                            <li>Review active attempts and status indicators.</li>
                            <li>Record or inspect violations if suspicious behavior appears.</li>
                            <li>Use monitor block records for exam integrity review.</li>
                            <li>Escalate serious issues to Super Admin when needed.</li>
                        </ul>
                    </div>
                </div>
            </section>

            <section id="staff" class="section soft-orange">
                <span class="kicker">Staff / Teacher</span>
                <h2>Staff Operating Guide</h2>
                <div class="grid two">
                    <div class="card orange">
                        <h3>Common Staff Actions</h3>
                        <ul class="list">
                            <li>Login through the assigned admin/staff access route.</li>
                            <li>Use only sections granted by the Admin or Super Admin.</li>
                            <li>Create or review question bank items if permitted.</li>
                            <li>Support e-learning material uploads if assigned.</li>
                            <li>Assist in monitoring and reporting based on permissions.</li>
                        </ul>
                    </div>
                    <div class="card green">
                        <h3>Best Practices</h3>
                        <ul class="list">
                            <li>Keep question language clear and class-appropriate.</li>
                            <li>Double-check correct answers before publishing.</li>
                            <li>Do not share exam credentials or question screenshots.</li>
                            <li>Report student access issues to the institution admin.</li>
                        </ul>
                    </div>
                </div>
            </section>

            <section id="student" class="section soft-cyan">
                <span class="kicker">Student</span>
                <h2>Student Operating Guide</h2>
                <div class="grid two">
                    <div class="card cyan">
                        <h3>Student Dashboard</h3>
                        <ul class="list">
                            <li>Login through /student/login.</li>
                            <li>Open Dashboard to view assigned activities.</li>
                            <li>Check notifications before starting an exam.</li>
                            <li>Review profile information and report incorrect data.</li>
                            <li>Open E-Learning section for available resources.</li>
                        </ul>
                    </div>
                    <div class="card blue">
                        <h3>Before Starting Exam</h3>
                        <ul class="list">
                            <li>Use a stable internet connection.</li>
                            <li>Keep login credentials ready.</li>
                            <li>Read exam instructions carefully.</li>
                            <li>Start only within the scheduled exam window.</li>
                            <li>Do not refresh or close the browser unless instructed.</li>
                        </ul>
                    </div>
                </div>
            </section>

            <section id="exam-flow" class="section">
                <span class="kicker">Exam Flow</span>
                <h2>Complete Assessment Lifecycle</h2>
                <div class="timeline">
                    <div class="timeline-item"><strong>Step 1</strong><div><h3>Question Preparation</h3><p>Admin or permitted staff creates questions with marks, type, answer options, and difficulty.</p></div><span class="tag">Admin</span></div>
                    <div class="timeline-item"><strong>Step 2</strong><div><h3>Exam Setup</h3><p>Admin creates exam details, instructions, duration, pass marks, selected questions, and exam rules.</p></div><span class="tag">Admin</span></div>
                    <div class="timeline-item"><strong>Step 3</strong><div><h3>Scheduling</h3><p>Admin defines the exam time window and validates student access.</p></div><span class="tag">Admin</span></div>
                    <div class="timeline-item"><strong>Step 4</strong><div><h3>Student Attempt</h3><p>Student logs in, reads instructions, attempts questions, and submits answers.</p></div><span class="tag progress">Student</span></div>
                    <div class="timeline-item"><strong>Step 5</strong><div><h3>Monitoring & Violation Review</h3><p>Admin monitors attempts, reviews security signals, and records violations if required.</p></div><span class="tag next">Monitor</span></div>
                    <div class="timeline-item"><strong>Step 6</strong><div><h3>Result & Reports</h3><p>Admin reviews attempts, results, analytics, and exam-level reporting.</p></div><span class="tag">Reports</span></div>
                </div>
            </section>

            <section id="reports" class="section soft-green">
                <span class="kicker">Reports & Analytics</span>
                <h2>Using Reports for Decisions</h2>
                <div class="grid three">
                    <div class="card green">
                        <h3>Exam Reports</h3>
                        <ul class="list">
                            <li>Review exam-wise performance.</li>
                            <li>Open detailed exam report pages.</li>
                            <li>Compare total attempts and outcomes.</li>
                        </ul>
                    </div>
                    <div class="card blue">
                        <h3>Student Analytics</h3>
                        <ul class="list">
                            <li>Check attempt history.</li>
                            <li>Identify pass/fail trends.</li>
                            <li>Use reports for academic follow-up.</li>
                        </ul>
                    </div>
                    <div class="card purple">
                        <h3>Security Review</h3>
                        <ul class="list">
                            <li>Inspect violation records.</li>
                            <li>Check monitor blocks.</li>
                            <li>Export logs if required.</li>
                        </ul>
                    </div>
                </div>
            </section>

            <section id="troubleshooting" class="section soft-orange">
                <span class="kicker">Troubleshooting</span>
                <h2>Common Issues & Fixes</h2>
                <div class="grid two">
                    <div class="card orange">
                        <h3>Student Cannot See Exam</h3>
                        <ul class="list">
                            <li>Confirm exam is scheduled and not expired.</li>
                            <li>Check student class/subject mapping.</li>
                            <li>Verify student account status.</li>
                            <li>Confirm exam is assigned to correct institution.</li>
                        </ul>
                    </div>
                    <div class="card red">
                        <h3>Login Failed</h3>
                        <ul class="list">
                            <li>Check portal URL and credentials.</li>
                            <li>Wait if throttling is active after failed attempts.</li>
                            <li>Complete OTP verification if requested.</li>
                            <li>Ask Admin/Super Admin to verify account status.</li>
                        </ul>
                    </div>
                    <div class="card blue">
                        <h3>Question Not Appearing</h3>
                        <ul class="list">
                            <li>Confirm question status is active.</li>
                            <li>Check class and subject filters.</li>
                            <li>Verify it was selected in the exam question list.</li>
                            <li>Review passage relation if passage-based.</li>
                        </ul>
                    </div>
                    <div class="card green">
                        <h3>Report Looks Incomplete</h3>
                        <ul class="list">
                            <li>Confirm student submitted the attempt.</li>
                            <li>Check whether evaluation is pending.</li>
                            <li>Review answer records and result processing.</li>
                            <li>Refresh report after all attempts are closed.</li>
                        </ul>
                    </div>
                </div>
            </section>

            <section id="faq" class="section">
                <span class="kicker">Frequently Asked Questions</span>
                <h2>VidyaSetu FAQ</h2>
                <div class="grid two">
                    <div class="card">
                        <h3>Can one Super Admin manage multiple institutions?</h3>
                        <p>Yes. The Super Admin area is designed for centralized institution and admin governance.</p>
                    </div>
                    <div class="card">
                        <h3>Can admins reuse questions?</h3>
                        <p>Yes. Questions are stored in the question bank and can be selected for different exams.</p>
                    </div>
                    <div class="card">
                        <h3>Does VidyaSetu support exam scheduling?</h3>
                        <p>Yes. Exams can be configured with schedule windows and attempt controls.</p>
                    </div>
                    <div class="card">
                        <h3>Are student portals separate?</h3>
                        <p>Yes. Students use the student portal and cannot access admin-only sections.</p>
                    </div>
                    <div class="card">
                        <h3>Can violations be reviewed?</h3>
                        <p>Yes. VidyaSetu includes exam violation and live monitor related records for review.</p>
                    </div>
                    <div class="card">
                        <h3>Can this document be shared with users?</h3>
                        <p>Yes. This page is built as a user-facing operating guide and can be opened directly in a browser.</p>
                    </div>
                </div>
            </section>

            <section class="footer-cta">
                <h2>Ready for Training & Handover</h2>
                <p>Use this guide during onboarding sessions for admins, staff, and students.</p>
                <div class="button-row">
                    <a class="button" href="{{ route('documentation.project') }}">Open Project Docs</a>
                    <a class="button secondary" href="{{ route('documentation.index') }}">Back to Index</a>
                </div>
            </section>
        </div>
    </main>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const animatedItems = document.querySelectorAll('.section, .card, .metric, .timeline-item, .demo-step, .callout');

            animatedItems.forEach((item, index) => {
                item.classList.add('mouse-reveal', 'reveal-on-scroll');
                item.style.transitionDelay = `${Math.min(index % 8, 6) * 45}ms`;

                item.addEventListener('pointermove', (event) => {
                    const rect = item.getBoundingClientRect();
                    const x = ((event.clientX - rect.left) / rect.width) * 100;
                    const y = ((event.clientY - rect.top) / rect.height) * 100;

                    item.style.setProperty('--reveal-x', `${x}%`);
                    item.style.setProperty('--reveal-y', `${y}%`);
                });
            });

            if ('IntersectionObserver' in window) {
                const observer = new IntersectionObserver((entries) => {
                    entries.forEach((entry) => {
                        if (entry.isIntersecting) {
                            entry.target.classList.add('is-visible');
                            observer.unobserve(entry.target);
                        }
                    });
                }, { threshold: 0.12, rootMargin: '0px 0px -40px 0px' });

                animatedItems.forEach((item) => observer.observe(item));
            } else {
                animatedItems.forEach((item) => item.classList.add('is-visible'));
            }
        });
    </script>
</body>
</html>
