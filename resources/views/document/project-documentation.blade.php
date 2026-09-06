<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>VidyaSetu Project Documentation</title>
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
                <a class="active" href="{{ route('documentation.project') }}">Project Documentation</a>
                <a href="{{ route('documentation.user') }}">User Docs</a>
                <a class="login-pill" href="{{ route('welcome') }}">Website</a>
            </nav>
        </div>
    </header>

    <section class="hero client">
        <div class="hero-inner">
            <span class="eyebrow">Official Project Confirmation Document</span>
            <h1>Online Examination Management System</h1>
            <p>Project documentation and requirements for building a secure, scalable, multi-role online examination platform for institutions, coaching institutes, colleges, and assessment-driven organizations.</p>
        </div>
    </section>

    <main class="page layout">
        <aside class="sidebar">
            <p class="sidebar-title">Project Sections</p>
            <a href="#introduction">Introduction</a>
            <a href="#problem">Market Problem</a>
            <a href="#solution">VidyaSetu Solution</a>
            <a href="#modules">Feature Modules</a>
            <a href="#roles">User Roles</a>
            <a href="#demo-overview">Demo Overview</a>
            <a href="#demo-script">Demo Script</a>
            <a href="#screens">Screen Guide</a>
            <a href="#data-flow">Data Flow</a>
            <a href="#technology">Technology Stack</a>
            <a href="#timeline">Timeline</a>
            <a href="#deliverables">Deliverables</a>
            <a href="#roadmap">Roadmap</a>
            <a href="#confirmation">Confirmation</a>
        </aside>

        <div class="content">
            <section id="introduction" class="section">
                <span class="kicker">Detailed Project Introduction</span>
                <h2>Project Specifications</h2>
                <div class="grid two">
                    <div class="card blue">
                        <h3>Project Information</h3>
                        <ul class="list">
                            <li>Project Name: Online Examination Management System</li>
                            <li>Short Name: VidyaSetu</li>
                            <li>Project Type: Educational Assessment Platform</li>
                            <li>Industry: EdTech, Digital Exams, Institutional SaaS</li>
                            <li>Target Users: Super Admins, Institution Admins, Staff, Students</li>
                            <li>Deployment: Laravel web application, cloud or on-premise</li>
                        </ul>
                    </div>
                    <div class="card green">
                        <h3>Business Objectives</h3>
                        <ul class="list">
                            <li>Digitize examination workflows from question creation to results.</li>
                            <li>Reduce manual exam administration and paper-based evaluation.</li>
                            <li>Improve exam security with monitoring, scheduling, and violation tracking.</li>
                            <li>Provide real-time reporting for institutional decision-making.</li>
                            <li>Support multi-institution management through centralized Super Admin control.</li>
                        </ul>
                    </div>
                </div>
                <div class="grid two" style="margin-top:16px">
                    <div class="callout">
                        <h3>Vision</h3>
                        <p>To modernize institutional examinations by providing a secure, transparent, and scalable assessment platform that supports efficient administration and confident student participation.</p>
                    </div>
                    <div class="callout">
                        <h3>Mission</h3>
                        <p>To help institutions create, schedule, monitor, evaluate, and analyze examinations through a role-based system that is easy to operate and dependable during exam sessions.</p>
                    </div>
                </div>
            </section>

            <section id="problem" class="section soft-red">
                <span class="kicker">Market Analysis & Problem Statement</span>
                <h2>Challenges in Examination Management</h2>
                <div class="grid two">
                    <div class="card red">
                        <h3>Manual Question & Exam Setup</h3>
                        <p>Institutions often manage question papers, marks, schedules, and instructions manually, creating delays and duplication.</p>
                        <ul class="list">
                            <li>High administrative workload</li>
                            <li>Limited reusability of questions</li>
                            <li>Risk of calculation mistakes</li>
                        </ul>
                    </div>
                    <div class="card orange">
                        <h3>Exam Integrity Risks</h3>
                        <p>Online exams require visibility into attempts, suspicious behavior, and access rules to maintain trust.</p>
                        <ul class="list">
                            <li>No centralized violation record</li>
                            <li>Difficult live monitoring</li>
                            <li>Weak control over attempt windows</li>
                        </ul>
                    </div>
                    <div class="card purple">
                        <h3>Fragmented Reporting</h3>
                        <p>Results, attempts, schedules, and student records are frequently scattered across different files or tools.</p>
                        <ul class="list">
                            <li>Delayed performance insights</li>
                            <li>Hard to compare exam outcomes</li>
                            <li>Manual report preparation</li>
                        </ul>
                    </div>
                    <div class="card blue">
                        <h3>Multi-Institution Governance</h3>
                        <p>Institutions with multiple branches need centralized governance without exposing each institution data to others.</p>
                        <ul class="list">
                            <li>Complex institution-wise access</li>
                            <li>Role permission challenges</li>
                            <li>Audit and security requirements</li>
                        </ul>
                    </div>
                </div>
                <div class="grid four" style="margin-top:16px">
                    <div class="metric"><strong>80%</strong><span>Less Manual Exam Work</span></div>
                    <div class="metric"><strong>24x7</strong><span>Digital Access</span></div>
                    <div class="metric"><strong>100%</strong><span>Role-Based Control</span></div>
                    <div class="metric"><strong>Real-time</strong><span>Monitoring & Reports</span></div>
                </div>
            </section>

            <section id="solution" class="section soft-green">
                <span class="kicker">Our Solution</span>
                <h2>VidyaSetu as a Complete Digital Assessment Platform</h2>
                <div class="grid three">
                    <div class="card green">
                        <div class="icon">1</div>
                        <h3>Centralized Exam Operations</h3>
                        <p>Admins can manage students, exams, questions, schedules, notifications, and reports from one dashboard.</p>
                    </div>
                    <div class="card blue">
                        <div class="icon">2</div>
                        <h3>Secure Student Exam Flow</h3>
                        <p>Students access assigned exams, follow instructions, submit answers, and receive results based on configured rules.</p>
                    </div>
                    <div class="card purple">
                        <div class="icon">3</div>
                        <h3>Institution-Level Governance</h3>
                        <p>Super Admins manage institutions, admins, permissions, settings, system monitoring, and security logs.</p>
                    </div>
                </div>
            </section>

            <section id="modules" class="section">
                <span class="kicker">Comprehensive Feature Documentation</span>
                <h2>Core VidyaSetu Modules</h2>
                <div class="grid two">
                    <div class="card blue">
                        <div class="icon">S</div>
                        <h3>Institution & Admin Management</h3>
                        <ul class="list">
                            <li>Institution profile and subscription management</li>
                            <li>Admin creation, approval, and access assignment</li>
                            <li>Sub-super-admin support for delegated governance</li>
                            <li>Role and permission control</li>
                            <li>Institution-wise analytics and operational visibility</li>
                        </ul>
                    </div>
                    <div class="card green">
                        <div class="icon">U</div>
                        <h3>Student Management</h3>
                        <ul class="list">
                            <li>Student profile creation and listing</li>
                            <li>Class, subject, and institution association</li>
                            <li>Status management and student dashboards</li>
                            <li>Student login and exam access</li>
                            <li>Performance and attempt history</li>
                        </ul>
                    </div>
                    <div class="card purple">
                        <div class="icon">Q</div>
                        <h3>Question Bank</h3>
                        <ul class="list">
                            <li>Question creation with class, subject, marks, and difficulty</li>
                            <li>Objective answer options and correct answer storage</li>
                            <li>Passage-based question support</li>
                            <li>Question status management</li>
                            <li>Reusable repository for multiple exams</li>
                        </ul>
                    </div>
                    <div class="card orange">
                        <div class="icon">E</div>
                        <h3>Exam Management</h3>
                        <ul class="list">
                            <li>Exam title, class, subject, session, and type setup</li>
                            <li>Duration, pass marks, total marks, and instructions</li>
                            <li>Question selection with marks and serial numbers</li>
                            <li>Negative marking configuration</li>
                            <li>Question and option shuffle settings</li>
                        </ul>
                    </div>
                    <div class="card cyan">
                        <div class="icon">T</div>
                        <h3>Scheduling & Attempt Control</h3>
                        <ul class="list">
                            <li>Exam start and end window configuration</li>
                            <li>Attempt-level control and exam availability</li>
                            <li>Expired exam handling</li>
                            <li>Student attempt tracking</li>
                            <li>Institution-wise schedule visibility</li>
                        </ul>
                    </div>
                    <div class="card red">
                        <div class="icon">M</div>
                        <h3>Live Monitoring & Security</h3>
                        <ul class="list">
                            <li>Live monitor dashboard</li>
                            <li>Exam monitor blocks</li>
                            <li>Exam violation records</li>
                            <li>Admin and Super Admin security logs</li>
                            <li>OTP-based login support for protected access</li>
                        </ul>
                    </div>
                    <div class="card pink">
                        <div class="icon">R</div>
                        <h3>Reports & Results</h3>
                        <ul class="list">
                            <li>Exam reports and detailed exam views</li>
                            <li>Student attempt analytics</li>
                            <li>Result processing and answer storage</li>
                            <li>Institution-wide report dashboards</li>
                            <li>Export-ready administrative insights</li>
                        </ul>
                    </div>
                    <div class="card green">
                        <div class="icon">L</div>
                        <h3>E-Learning & Notifications</h3>
                        <ul class="list">
                            <li>E-learning resource creation and student access</li>
                            <li>Admin and student notification dashboards</li>
                            <li>Notification sound preferences</li>
                            <li>Demo request capture from public website</li>
                            <li>Institution communication support</li>
                        </ul>
                    </div>
                </div>
            </section>

            <section id="roles" class="section soft-purple">
                <span class="kicker">User Roles & Access Control</span>
                <h2>Role-Based Access Architecture</h2>
                <div class="grid two">
                    <div class="card purple">
                        <h3>Super Admin</h3>
                        <p>Global system controller for institutions, admins, permissions, security, reports, and platform configuration.</p>
                        <ul class="list">
                            <li>Manage institutions and admins</li>
                            <li>Approve admin/staff requests</li>
                            <li>View security logs and analytics</li>
                            <li>Configure roles and permissions</li>
                        </ul>
                    </div>
                    <div class="card blue">
                        <h3>Institution Admin</h3>
                        <p>Institution-level controller responsible for exam setup, question bank, students, staff, monitoring, and reports.</p>
                        <ul class="list">
                            <li>Manage students and staff</li>
                            <li>Create exams and schedules</li>
                            <li>Monitor live exams</li>
                            <li>Review reports and notifications</li>
                        </ul>
                    </div>
                    <div class="card green">
                        <h3>Staff / Teacher</h3>
                        <p>Operational academic user who supports question creation, exam assistance, and learning resource management based on assigned permissions.</p>
                        <ul class="list">
                            <li>Assist with question bank</li>
                            <li>Support e-learning content</li>
                            <li>Use permitted admin sections</li>
                            <li>Participate in exam workflows</li>
                        </ul>
                    </div>
                    <div class="card orange">
                        <h3>Student</h3>
                        <p>End user who logs into the student portal, views available exams, attempts assessments, receives notifications, and checks learning content.</p>
                        <ul class="list">
                            <li>Access assigned exams</li>
                            <li>Submit answers during exam window</li>
                            <li>View notifications and profile</li>
                            <li>Access e-learning resources</li>
                        </ul>
                    </div>
                </div>
            </section>

            <section id="demo-overview" class="section soft-blue">
                <span class="kicker">Complete Software Demo</span>
                <h2>How to Demonstrate VidyaSetu from This Document</h2>
                <p>This section is written like a live product walkthrough. A presenter can follow it in sequence to explain what the software does, who uses it, and how data moves from institution setup to final result reporting.</p>
                <div class="grid four">
                    <div class="metric"><strong>1</strong><span>Super Admin sets up institution</span></div>
                    <div class="metric"><strong>2</strong><span>Admin prepares students and exams</span></div>
                    <div class="metric"><strong>3</strong><span>Student attempts scheduled exam</span></div>
                    <div class="metric"><strong>4</strong><span>Monitoring, results, and reports close the loop</span></div>
                </div>
                <div class="grid two" style="margin-top:16px">
                    <div class="card blue">
                        <h3>Demo Entry Points</h3>
                        <ul class="list">
                            <li>Public Website: /</li>
                            <li>Documentation Home: /documentation</li>
                            <li>Project Documentation: /documentation/project</li>
                            <li>User Documentation: /documentation/user-docs</li>
                            <li>Super Admin Login: /superadmin/login</li>
                            <li>Admin Login: /admin/login</li>
                            <li>Student Login: /student/login</li>
                        </ul>
                    </div>
                    <div class="card green">
                        <h3>Demo Storyline</h3>
                        <ul class="list">
                                <li>First show the public website and explain that VidyaSetu is a multi-role digital exam platform.</li>
                            <li>Then show Super Admin as the platform owner who manages institutions, admins, rules, and reports.</li>
                            <li>Next show Institution Admin as the daily operator who manages students, questions, exams, and monitoring.</li>
                            <li>Finally show Student as the exam taker who logs in, reads instructions, attempts the exam, and checks results.</li>
                        </ul>
                    </div>
                </div>
            </section>

            <section id="demo-script" class="section">
                <span class="kicker">Presenter Script</span>
                <h2>End-to-End Demo Flow</h2>
                <div class="demo-flow">
                    <div class="demo-step">
                        <strong>Step 1</strong>
                        <div>
                            <h3>Start with Public Website</h3>
                            <p>Open the home page and explain the platform purpose: online exams, live monitoring, institution management, reporting, and secure student access. Use the demo request form as the lead capture example for institutions interested in onboarding.</p>
                            <ul class="list">
                                <li>Show website navigation sections like features, workflow, about, FAQ, and contact.</li>
                                <li>Explain that users do not share one login screen; each actor has a dedicated secure panel.</li>
                                <li>Open documentation pages to show that handover and training material is available inside the application.</li>
                            </ul>
                        </div>
                    </div>
                    <div class="demo-step">
                        <strong>Step 2</strong>
                        <div>
                            <h3>Super Admin Controls the Platform</h3>
                            <p>Login as Super Admin and present this as the central control room. The Super Admin manages institutions, admins, permissions, settings, security logs, analytics, and cross-institution reports.</p>
                            <ul class="list">
                                <li>Open Dashboard to show platform-level overview.</li>
                                <li>Open Institutions to create, edit, suspend, or review a institution.</li>
                                <li>Open Admins and Sub Super Admins to show account governance.</li>
                                <li>Open Roles & Permissions to explain controlled sidebar/module access.</li>
                                <li>Open Security Logs and Reports to show audit and operational visibility.</li>
                            </ul>
                        </div>
                    </div>
                    <div class="demo-step">
                        <strong>Step 3</strong>
                        <div>
                            <h3>Institution Admin Runs Daily Exam Operations</h3>
                            <p>Login as Institution Admin and explain that this panel is institution-specific. The admin can only operate on their own institution data, students, staff, questions, exams, schedules, live monitoring, reports, and settings.</p>
                            <ul class="list">
                                <li>Add or bulk import students from the Students section.</li>
                                <li>Create staff through the staff wizard or send approval requests.</li>
                                <li>Create question bank entries and passage-based questions.</li>
                                <li>Create an exam, attach selected questions, schedule it, and publish it.</li>
                                <li>Open monitor blocks to assign students to invigilators or monitoring groups.</li>
                            </ul>
                        </div>
                    </div>
                    <div class="demo-step">
                        <strong>Step 4</strong>
                        <div>
                            <h3>Student Attempts the Exam</h3>
                            <p>Login as Student and show the learner side. The student sees assigned activities, instructions, system check, live exams, mock exams, history, notifications, profile, and e-learning resources.</p>
                            <ul class="list">
                                <li>Open Instructions and explain institution-level and global exam rules.</li>
                                <li>Open System Check before the exam starts.</li>
                                <li>Open Exams and start a live exam within the scheduled window.</li>
                                <li>Submit answers and then open result or marksheet when available.</li>
                            </ul>
                        </div>
                    </div>
                    <div class="demo-step">
                        <strong>Step 5</strong>
                        <div>
                            <h3>Monitoring, Control, and Reporting</h3>
                            <p>Return to Admin or Super Admin monitoring screens during the active exam. Explain that attempts, monitoring blocks, streams, violations, attempt controls, approval status, and reports give the institution exam integrity and post-exam visibility.</p>
                            <ul class="list">
                                <li>Open Live Monitoring to view active attempts and student status.</li>
                                <li>Use request stream, terminate attempt, or extend time where permitted.</li>
                                <li>Review violations and security logs after the exam.</li>
                                <li>Open result review, exam report, analytics, and export pages for final closure.</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </section>

            <section id="screens" class="section soft-green">
                <span class="kicker">Screen-by-Screen Explanation</span>
                <h2>What Each Main Screen Demonstrates</h2>
                <div class="grid two">
                    <div class="card purple">
                        <h3>Super Admin Screens</h3>
                        <ul class="list">
                            <li>Dashboard: platform summary and quick visibility.</li>
                            <li>Institutions: institution creation, profile updates, analytics, and suspension control.</li>
                            <li>Admins: central admin account creation and updates.</li>
                            <li>Staff Requests: approval queue for institution-side staff onboarding.</li>
                            <li>Students: cross-institution student view, transfer, status, and reset operations.</li>
                            <li>Exams: platform-level exam oversight, monitor blocks, force close, and violation summary.</li>
                            <li>Settings: default exam rules, camera rules, anti-cheat, proctoring, and notification templates.</li>
                        </ul>
                    </div>
                    <div class="card blue">
                        <h3>Admin Screens</h3>
                        <ul class="list">
                            <li>Dashboard: institution-side summary for daily operations.</li>
                            <li>Students: create, edit, bulk upload, and batch assignment.</li>
                            <li>Questions: create question bank records, options, bulk upload, and passages.</li>
                            <li>Exams: create exam, attach questions, schedule, publish, close, and edit.</li>
                            <li>Live Exams: active monitoring, student blocks, streams, and attempt controls.</li>
                            <li>Results: pending approval, attempt detail, answer marking, and result list.</li>
                            <li>Reports: exam detail, violations, analytics, and exports.</li>
                        </ul>
                    </div>
                    <div class="card green">
                        <h3>Student Screens</h3>
                        <ul class="list">
                            <li>Dashboard: assigned exams, activities, and basic portal access.</li>
                            <li>Instructions: global and institution-specific exam rules.</li>
                            <li>System Check: readiness check before live assessment.</li>
                            <li>Exams: list of available scheduled exams.</li>
                            <li>Live Exam: question display, answer selection, timer, heartbeat, violations, and submission.</li>
                            <li>Results and History: submitted attempts, marksheet, and past exam records.</li>
                            <li>E-Learning: class-wise lessons and resources.</li>
                        </ul>
                    </div>
                    <div class="card orange">
                        <h3>Shared Operational Screens</h3>
                        <ul class="list">
                            <li>Notifications: unread counts, action redirects, read/unread status, and sound preference.</li>
                            <li>Profile: account information and password update flows.</li>
                            <li>Security Logs: audit trail for sensitive actions and authentication events.</li>
                            <li>Documentation: project and user guides for training, client demo, and handover.</li>
                        </ul>
                    </div>
                </div>
            </section>

            <section id="data-flow" class="section soft-cyan">
                <span class="kicker">Data Flow & Business Logic</span>
                <h2>How Data Moves Through VidyaSetu</h2>
                <div class="timeline">
                    <div class="timeline-item"><strong>Institution Setup</strong><div><h3>Institution and Admin Creation</h3><p>Super Admin creates a institution and assigns institution admins. Institution ID becomes the ownership boundary for students, admins, exams, settings, and reports.</p></div><span class="tag">Governance</span></div>
                    <div class="timeline-item"><strong>Academic Setup</strong><div><h3>Students, Staff, Questions, and Passages</h3><p>Admin creates students and builds the reusable question bank. Staff can participate based on permissions granted by the role matrix.</p></div><span class="tag">Preparation</span></div>
                    <div class="timeline-item"><strong>Exam Setup</strong><div><h3>Exam, Selected Questions, Rules, and Schedule</h3><p>Admin creates exam metadata, attaches questions, sets duration, marks, instructions, shuffle rules, negative marking, and schedule window.</p></div><span class="tag progress">Publishing</span></div>
                    <div class="timeline-item"><strong>Attempt</strong><div><h3>Student Answers and Monitoring Signals</h3><p>During the live exam, the system stores attempts, answers, heartbeat updates, stream records, and violation records.</p></div><span class="tag next">Live Exam</span></div>
                    <div class="timeline-item"><strong>Evaluation</strong><div><h3>Auto/Manual Review and Approval</h3><p>Objective answers can be evaluated automatically, while pending answers and attempts can be reviewed by admins before final result approval.</p></div><span class="tag">Review</span></div>
                    <div class="timeline-item"><strong>Closure</strong><div><h3>Results, Marksheet, Reports, and Audit</h3><p>Students view results and marksheets. Admins and Super Admins review analytics, violations, exports, and security logs for final exam closure.</p></div><span class="tag">Reports</span></div>
                </div>
                <div class="code" style="margin-top:16px">
Demo Data Chain: Institution -> Admin/Staff -> Students -> Questions/Passages -> Exam -> Schedule -> Published Exam -> Student Attempt -> Answers/Violations -> Result Approval -> Reports
                </div>
            </section>

            <section id="technology" class="section">
                <span class="kicker">Technology Stack</span>
                <h2>Development Architecture</h2>
                <div class="grid four">
                    <div class="card blue"><h3>Backend</h3><ul class="list"><li>Laravel PHP</li><li>MVC architecture</li><li>Blade views</li><li>Route middleware</li></ul></div>
                    <div class="card green"><h3>Database</h3><ul class="list"><li>Eloquent models</li><li>Relational schema</li><li>Institution-based records</li><li>Attempt/result tables</li></ul></div>
                    <div class="card purple"><h3>Frontend</h3><ul class="list"><li>Blade templates</li><li>Responsive CSS</li><li>Admin dashboards</li><li>Student portal UI</li></ul></div>
                    <div class="card orange"><h3>Security</h3><ul class="list"><li>Role-based guards</li><li>OTP support</li><li>Security logs</li><li>Throttled login routes</li></ul></div>
                </div>
                <div class="code" style="margin-top:16px">
Routes: /superadmin, /admin, /student<br>
Primary Models: Institution, Admin, Student, Exam, Question, ExamAttempt, ExamSchedule, ExamViolation, Notification<br>
Main Workflows: Question Bank -> Exam Setup -> Schedule -> Student Attempt -> Monitoring -> Result & Reports
                </div>
            </section>

            <section id="timeline" class="section soft-blue">
                <span class="kicker">Development Timeline</span>
                <h2>Suggested Delivery Plan</h2>
                <div class="timeline">
                    <div class="timeline-item"><strong>Phase 1</strong><div><h3>Foundation & Authentication</h3><p>Set up guards, login, OTP, institution/admin/student entities, dashboards, and base permissions.</p></div><span class="tag">Completed</span></div>
                    <div class="timeline-item"><strong>Phase 2</strong><div><h3>Exam & Question Bank</h3><p>Implement question management, exam setup, schedules, attempt rules, and student exam flow.</p></div><span class="tag">Completed</span></div>
                    <div class="timeline-item"><strong>Phase 3</strong><div><h3>Monitoring, Reports & E-Learning</h3><p>Add live monitoring, violation records, reports, notifications, and e-learning content access.</p></div><span class="tag progress">In Progress</span></div>
                    <div class="timeline-item"><strong>Phase 4</strong><div><h3>QA, Documentation & Handover</h3><p>Finalize documentation, run testing, optimize UX, prepare deployment notes, and hand over to client.</p></div><span class="tag next">Next</span></div>
                </div>
            </section>

            <section id="deliverables" class="section">
                <span class="kicker">Complete Module List</span>
                <h2>Expected Client Deliverables</h2>
                <div class="grid three">
                    <div class="card blue"><h3>Public Website</h3><p>Welcome page, e-learning landing page, demo request form, and login links.</p></div>
                    <div class="card purple"><h3>Super Admin Portal</h3><p>Institution governance, admin approvals, role permissions, security logs, and global reports.</p></div>
                    <div class="card green"><h3>Admin Portal</h3><p>Students, staff, exams, question bank, schedules, monitoring, reports, notifications, and settings.</p></div>
                    <div class="card orange"><h3>Student Portal</h3><p>Dashboard, exam attempts, profile, notifications, and e-learning resources.</p></div>
                    <div class="card red"><h3>Security Layer</h3><p>OTP flows, throttled authentication, guard-based access, security logs, and role restrictions.</p></div>
                    <div class="card cyan"><h3>Documentation</h3><p>Client project documentation and user operation guides for all major workflows.</p></div>
                </div>
            </section>

            <section id="roadmap" class="section soft-green">
                <span class="kicker">Development Roadmap</span>
                <h2>Future Enhancements</h2>
                <div class="grid two">
                    <div class="card green">
                        <h3>AI & Proctoring Expansion</h3>
                        <ul class="list">
                            <li>Face detection and identity verification</li>
                            <li>Browser tab-change tracking</li>
                            <li>Automated suspicious activity scoring</li>
                            <li>Detailed proctoring evidence timeline</li>
                        </ul>
                    </div>
                    <div class="card blue">
                        <h3>Institution Growth Features</h3>
                        <ul class="list">
                            <li>Bulk question import/export</li>
                            <li>Advanced analytics dashboards</li>
                            <li>Mobile app integration</li>
                            <li>Payment/subscription automation</li>
                        </ul>
                    </div>
                </div>
            </section>

            <section id="confirmation" class="footer-cta">
                <h2>Project Confirmed & Ready</h2>
                <p>This document confirms the planned VidyaSetu scope, modules, roles, deliverables, and documentation structure.</p>
                <div class="button-row">
                    <a class="button" href="{{ route('documentation.user') }}">Open User Docs</a>
                    <a class="button secondary" href="{{ route('documentation.index') }}">Back to Index</a>
                </div>
            </section>
        </div>
    </main>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const animatedItems = document.querySelectorAll('.section, .card, .metric, .timeline-item, .demo-step');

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
