<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>OEMS Project Documentation</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800;900&family=Fira+Code:wght@500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('document/assets/documentation.css') }}">
</head>
<body>
    <header class="topbar">
        <div class="topbar-inner">
            <a class="brand" href="{{ route('documentation.index') }}"><span class="brand-mark">O</span> OEMS Documentation</a>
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
            <p>Project documentation and requirements for building a secure, scalable, multi-role online examination platform for schools, coaching institutes, colleges, and assessment-driven organizations.</p>
        </div>
    </section>

    <main class="page layout">
        <aside class="sidebar">
            <p class="sidebar-title">Project Sections</p>
            <a href="#introduction">Introduction</a>
            <a href="#problem">Market Problem</a>
            <a href="#solution">OEMS Solution</a>
            <a href="#modules">Feature Modules</a>
            <a href="#roles">User Roles</a>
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
                            <li>Short Name: OEMS</li>
                            <li>Project Type: Educational Assessment Platform</li>
                            <li>Industry: EdTech, Digital Exams, Institutional SaaS</li>
                            <li>Target Users: Super Admins, School Admins, Staff, Students</li>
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
                            <li>Support multi-school management through centralized Super Admin control.</li>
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
                        <h3>Multi-School Governance</h3>
                        <p>Institutions with multiple branches need centralized governance without exposing each school data to others.</p>
                        <ul class="list">
                            <li>Complex school-wise access</li>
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
                <h2>OEMS as a Complete Digital Assessment Platform</h2>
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
                        <p>Super Admins manage schools, admins, permissions, settings, system monitoring, and security logs.</p>
                    </div>
                </div>
            </section>

            <section id="modules" class="section">
                <span class="kicker">Comprehensive Feature Documentation</span>
                <h2>Core OEMS Modules</h2>
                <div class="grid two">
                    <div class="card blue">
                        <div class="icon">S</div>
                        <h3>School & Admin Management</h3>
                        <ul class="list">
                            <li>School profile and subscription management</li>
                            <li>Admin creation, approval, and access assignment</li>
                            <li>Sub-super-admin support for delegated governance</li>
                            <li>Role and permission control</li>
                            <li>School-wise analytics and operational visibility</li>
                        </ul>
                    </div>
                    <div class="card green">
                        <div class="icon">U</div>
                        <h3>Student Management</h3>
                        <ul class="list">
                            <li>Student profile creation and listing</li>
                            <li>Class, subject, and school association</li>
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
                            <li>School-wise schedule visibility</li>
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
                            <li>School-wide report dashboards</li>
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
                        <p>Global system controller for schools, admins, permissions, security, reports, and platform configuration.</p>
                        <ul class="list">
                            <li>Manage schools and admins</li>
                            <li>Approve admin/staff requests</li>
                            <li>View security logs and analytics</li>
                            <li>Configure roles and permissions</li>
                        </ul>
                    </div>
                    <div class="card blue">
                        <h3>School Admin</h3>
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

            <section id="technology" class="section">
                <span class="kicker">Technology Stack</span>
                <h2>Development Architecture</h2>
                <div class="grid four">
                    <div class="card blue"><h3>Backend</h3><ul class="list"><li>Laravel PHP</li><li>MVC architecture</li><li>Blade views</li><li>Route middleware</li></ul></div>
                    <div class="card green"><h3>Database</h3><ul class="list"><li>Eloquent models</li><li>Relational schema</li><li>School-based records</li><li>Attempt/result tables</li></ul></div>
                    <div class="card purple"><h3>Frontend</h3><ul class="list"><li>Blade templates</li><li>Responsive CSS</li><li>Admin dashboards</li><li>Student portal UI</li></ul></div>
                    <div class="card orange"><h3>Security</h3><ul class="list"><li>Role-based guards</li><li>OTP support</li><li>Security logs</li><li>Throttled login routes</li></ul></div>
                </div>
                <div class="code" style="margin-top:16px">
Routes: /superadmin, /admin, /student<br>
Primary Models: School, Admin, Student, Exam, Question, ExamAttempt, ExamSchedule, ExamViolation, Notification<br>
Main Workflows: Question Bank -> Exam Setup -> Schedule -> Student Attempt -> Monitoring -> Result & Reports
                </div>
            </section>

            <section id="timeline" class="section soft-blue">
                <span class="kicker">Development Timeline</span>
                <h2>Suggested Delivery Plan</h2>
                <div class="timeline">
                    <div class="timeline-item"><strong>Phase 1</strong><div><h3>Foundation & Authentication</h3><p>Set up guards, login, OTP, school/admin/student entities, dashboards, and base permissions.</p></div><span class="tag">Completed</span></div>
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
                    <div class="card purple"><h3>Super Admin Portal</h3><p>School governance, admin approvals, role permissions, security logs, and global reports.</p></div>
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
                <p>This document confirms the planned OEMS scope, modules, roles, deliverables, and documentation structure.</p>
                <div class="button-row">
                    <a class="button" href="{{ route('documentation.user') }}">Open User Docs</a>
                    <a class="button secondary" href="{{ route('documentation.index') }}">Back to Index</a>
                </div>
            </section>
        </div>
    </main>
</body>
</html>

