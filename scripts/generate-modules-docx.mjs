import fs from 'fs';
import path from 'path';
import { fileURLToPath } from 'url';
import {
  Document,
  Packer,
  Paragraph,
  TextRun,
  Table,
  TableRow,
  TableCell,
  WidthType,
  HeadingLevel,
  AlignmentType,
} from 'docx';

const __dirname = path.dirname(fileURLToPath(import.meta.url));
const outPath = path.join(__dirname, '..', 'docs', 'OEMS_Module_List_For_Server_Planning.docx');

const modules = [
  ['Super Admin', 'Authentication', 'Login (Email/Password)', 'Implemented', 'Low'],
  ['Super Admin', 'Authentication', 'Login with OTP', 'Implemented', 'Low'],
  ['Super Admin', 'Authentication', 'Mobile OTP Verification', 'Implemented', 'Low'],
  ['Super Admin', 'Authentication', 'Logout', 'Implemented', 'Low'],
  ['Super Admin', 'Dashboard', 'Dashboard Overview', 'Implemented', 'Medium'],
  ['Super Admin', 'School Management', 'All Schools (List)', 'Implemented', 'Medium'],
  ['Super Admin', 'School Management', 'Add School', 'Implemented', 'Low'],
  ['Super Admin', 'School Management', 'Edit School', 'Implemented', 'Low'],
  ['Super Admin', 'School Management', 'Suspension Control', 'Implemented', 'Medium'],
  ['Super Admin', 'School Management', 'School Analytics', 'Implemented', 'High'],
  ['Super Admin', 'School Management', 'Create School Admin', 'Implemented', 'Low'],
  ['Super Admin', 'School Management', 'Edit School Admin', 'Implemented', 'Low'],
  ['Super Admin', 'School Management', 'Payment Credentials', 'Implemented', 'High'],
  ['Super Admin', 'Admin & Staff', 'All Admins & Staff', 'Implemented', 'Medium'],
  ['Super Admin', 'Admin & Staff', 'Create Admin/Staff', 'Implemented', 'Low'],
  ['Super Admin', 'Admin & Staff', 'Edit Admin/Staff', 'Implemented', 'Low'],
  ['Super Admin', 'Admin & Staff', 'Staff Approval Queue', 'Implemented', 'Medium'],
  ['Super Admin', 'Admin & Staff', 'Block & Unblock Account', 'Implemented', 'Medium'],
  ['Super Admin', 'Sub Super Admins', 'All Sub Super Admins', 'Implemented', 'Low'],
  ['Super Admin', 'Sub Super Admins', 'Add Sub Super Admin', 'Implemented', 'Low'],
  ['Super Admin', 'Sub Super Admins', 'Edit Sub Super Admin', 'Implemented', 'Low'],
  ['Super Admin', 'Roles & Permissions', 'Permission Matrix', 'Implemented', 'Medium'],
  ['Super Admin', 'Student Control', 'View Students', 'Implemented', 'High'],
  ['Super Admin', 'Student Control', 'Student Detail View', 'Implemented', 'Medium'],
  ['Super Admin', 'Student Control', 'Toggle Student Status', 'Implemented', 'Medium'],
  ['Super Admin', 'Student Control', 'Transfer Student', 'Implemented', 'Medium'],
  ['Super Admin', 'Student Control', 'Reset Exam Attempt', 'Implemented', 'High'],
  ['Super Admin', 'Student Control', 'Bulk Student Actions', 'Implemented', 'High'],
  ['Super Admin', 'Student Control', 'Batch Assignment', 'Coming Soon', 'Medium'],
  ['Super Admin', 'Exam Control', 'View All Exams', 'Implemented', 'High'],
  ['Super Admin', 'Exam Control', 'Exam Detail View', 'Implemented', 'High'],
  ['Super Admin', 'Exam Control', 'Exam Violation Summary', 'Implemented', 'Critical'],
  ['Super Admin', 'Exam Control', 'Force Close Exam', 'Implemented', 'Critical'],
  ['Super Admin', 'Exam Control', 'Monitor Blocks Management', 'Implemented', 'Critical'],
  ['Super Admin', 'Live Monitoring', 'Live Exam Monitor', 'Implemented', 'Critical'],
  ['Super Admin', 'Live Monitoring', 'Real-time Monitor Data', 'Implemented', 'Critical'],
  ['Super Admin', 'Live Monitoring', 'Student Camera Stream (WebRTC)', 'Implemented', 'Critical'],
  ['Super Admin', 'Live Monitoring', 'Terminate Attempt', 'Implemented', 'Critical'],
  ['Super Admin', 'Live Monitoring', 'Extend Exam Time', 'Implemented', 'Critical'],
  ['Super Admin', 'Live Monitoring', 'Ongoing Exam Status', 'Placeholder', 'Critical'],
  ['Super Admin', 'Live Monitoring', 'Violation Alerts', 'Placeholder', 'Critical'],
  ['Super Admin', 'Live Monitoring', 'Issue Warning', 'Placeholder', 'High'],
  ['Super Admin', 'Live Monitoring', 'Remove Student', 'Placeholder', 'Critical'],
  ['Super Admin', 'Reports & Analytics', 'Reports Overview', 'Implemented', 'High'],
  ['Super Admin', 'Reports & Analytics', 'Exam Reports', 'Implemented', 'High'],
  ['Super Admin', 'Reports & Analytics', 'Performance Analytics', 'Implemented', 'High'],
  ['Super Admin', 'Reports & Analytics', 'Violation Reports', 'Implemented', 'Critical'],
  ['Super Admin', 'Reports & Analytics', 'School-wise Reports', 'Implemented', 'High'],
  ['Super Admin', 'Logs & Security', 'Login History', 'Implemented', 'Medium'],
  ['Super Admin', 'Logs & Security', 'Export Security Logs', 'Implemented', 'Medium'],
  ['Super Admin', 'System Configuration', 'Exam Rules Engine', 'Implemented', 'Critical'],
  ['Super Admin', 'System Configuration', 'Proctoring Settings', 'Implemented', 'Critical'],
  ['Super Admin', 'System Configuration', 'Camera Rules', 'Implemented', 'Critical'],
  ['Super Admin', 'System Configuration', 'Anti-Cheat Settings', 'Implemented', 'Critical'],
  ['Super Admin', 'System Configuration', 'Notification Templates', 'Implemented', 'High'],
  ['Super Admin', 'System Configuration', 'Welcome Portal Links', 'Implemented', 'Low'],
  ['Super Admin', 'System Configuration', 'General Settings', 'Implemented', 'Medium'],
  ['Super Admin', 'System Configuration', 'Test Mail', 'Implemented', 'Low'],
  ['Super Admin', 'Profile & Access', 'My Profile', 'Implemented', 'Low'],
  ['Super Admin', 'Profile & Access', 'Change Password', 'Implemented', 'Low'],
  ['Super Admin', 'Profile & Access', 'Notifications', 'Implemented', 'High'],
  ['Super Admin', 'Profile & Access', 'Notification Sound Preferences', 'Implemented', 'Low'],
  ['Super Admin', 'AI & Advanced', 'AI Proctoring Settings', 'Coming Soon', 'Critical'],
  ['Super Admin', 'AI & Advanced', 'Face Recognition Rules', 'Coming Soon', 'Critical'],
  ['Super Admin', 'AI & Advanced', 'Behavior Detection', 'Coming Soon', 'Critical'],
  ['Super Admin', 'AI & Advanced', 'AI Analytics', 'Coming Soon', 'High'],
  ['Super Admin', 'AI & Advanced', 'Make Batch', 'Coming Soon', 'Medium'],

  ['School Admin', 'Authentication', 'Login (Email/Password)', 'Implemented', 'Low'],
  ['School Admin', 'Authentication', 'OTP Login', 'Implemented', 'Low'],
  ['School Admin', 'Authentication', 'Mobile OTP Verification', 'Implemented', 'Low'],
  ['School Admin', 'Authentication', 'Logout', 'Implemented', 'Low'],
  ['School Admin', 'Dashboard', 'Dashboard', 'Implemented', 'Medium'],
  ['School Admin', 'Admissions', 'New Admission (Add Student)', 'Implemented', 'Medium'],
  ['School Admin', 'Admissions', 'Bulk Upload Students', 'Implemented', 'High'],
  ['School Admin', 'Admissions', 'Batch Assignment', 'Implemented', 'High'],
  ['School Admin', 'Staff Management', 'Manage Staff', 'Implemented', 'Medium'],
  ['School Admin', 'Staff Management', 'Add Staff - Step 1 Basic Info', 'Implemented', 'Low'],
  ['School Admin', 'Staff Management', 'Add Staff - Step 2 Professional', 'Implemented', 'Low'],
  ['School Admin', 'Staff Management', 'Add Staff - Step 3 Role & Access', 'Implemented', 'Low'],
  ['School Admin', 'Staff Management', 'Add Staff - Step 4 Review & Submit', 'Implemented', 'Low'],
  ['School Admin', 'Staff Management', 'Request Reset / Block Staff', 'Implemented', 'Medium'],
  ['School Admin', 'Student Management', 'View Students', 'Implemented', 'High'],
  ['School Admin', 'Student Management', 'Edit Student', 'Implemented', 'Medium'],
  ['School Admin', 'Student Management', 'Reset Attempt', 'Placeholder', 'High'],
  ['School Admin', 'Student Management', 'Request Block Student', 'Placeholder', 'Medium'],
  ['School Admin', 'Question Bank', 'All Questions (MCQ List)', 'Implemented', 'High'],
  ['School Admin', 'Question Bank', 'Add New Question', 'Implemented', 'High'],
  ['School Admin', 'Question Bank', 'Edit Question', 'Implemented', 'High'],
  ['School Admin', 'Question Bank', 'Bulk Upload Questions', 'Implemented', 'High'],
  ['School Admin', 'Question Bank', 'Passages Management', 'Implemented', 'Medium'],
  ['School Admin', 'Question Bank', 'Add Passage', 'Implemented', 'Medium'],
  ['School Admin', 'Exams', 'Create Exam', 'Implemented', 'High'],
  ['School Admin', 'Exams', 'Manage Exams', 'Implemented', 'High'],
  ['School Admin', 'Exams', 'Exam Setup', 'Implemented', 'High'],
  ['School Admin', 'Exams', 'Attach Questions', 'Implemented', 'High'],
  ['School Admin', 'Exams', 'Exam Schedule', 'Implemented', 'Critical'],
  ['School Admin', 'Exams', 'Publish / Close Exam', 'Implemented', 'Critical'],
  ['School Admin', 'Exams', 'Exam Detail View', 'Implemented', 'High'],
  ['School Admin', 'Exams', 'Edit Exam', 'Implemented', 'High'],
  ['School Admin', 'Exams', 'Exam Registrations', 'Implemented', 'Critical'],
  ['School Admin', 'Exams', 'Registration Bulk Upload', 'Implemented', 'Critical'],
  ['School Admin', 'Exams', 'Exam Slots Management', 'Implemented', 'Critical'],
  ['School Admin', 'Exams', 'Registration Payment/Refund', 'Implemented', 'Critical'],
  ['School Admin', 'Exams', 'Monitor Blocks', 'Implemented', 'Critical'],
  ['School Admin', 'Live Exams', 'Live Exam Monitor', 'Implemented', 'Critical'],
  ['School Admin', 'Live Exams', 'Real-time Monitor Data', 'Implemented', 'Critical'],
  ['School Admin', 'Live Exams', 'Student Camera Stream (WebRTC)', 'Implemented', 'Critical'],
  ['School Admin', 'Live Exams', 'Terminate Attempt', 'Implemented', 'Critical'],
  ['School Admin', 'Live Exams', 'Extend Exam Time', 'Implemented', 'Critical'],
  ['School Admin', 'Practice / Demo', 'Practice Exam', 'Implemented', 'High'],
  ['School Admin', 'Practice / Demo', 'Solution View', 'Implemented', 'Medium'],
  ['School Admin', 'Practice / Demo', 'Practice Solutions List', 'Implemented', 'Medium'],
  ['School Admin', 'E-Learning', 'E-Learning Materials List', 'Implemented', 'Medium'],
  ['School Admin', 'E-Learning', 'Add E-Learning Content', 'Implemented', 'Medium'],
  ['School Admin', 'E-Learning', 'Edit E-Learning Content', 'Implemented', 'Medium'],
  ['School Admin', 'Evaluation & Results', 'Auto Evaluation (Pending Approvals)', 'Implemented', 'Critical'],
  ['School Admin', 'Evaluation & Results', 'Approve / Reject Results', 'Implemented', 'Critical'],
  ['School Admin', 'Evaluation & Results', 'Manual Checking', 'Implemented', 'Critical'],
  ['School Admin', 'Evaluation & Results', 'Mark Answer Correct/Wrong', 'Implemented', 'Critical'],
  ['School Admin', 'Evaluation & Results', 'Results List', 'Implemented', 'High'],
  ['School Admin', 'Reports', 'Reports Overview', 'Implemented', 'High'],
  ['School Admin', 'Reports', 'Exam Reports', 'Implemented', 'High'],
  ['School Admin', 'Reports', 'Exam Detail Report', 'Implemented', 'High'],
  ['School Admin', 'Reports', 'Export Exam Report', 'Implemented', 'High'],
  ['School Admin', 'Reports', 'Exam Violations Report', 'Implemented', 'Critical'],
  ['School Admin', 'Reports', 'Violation Snapshots', 'Implemented', 'Critical'],
  ['School Admin', 'Reports', 'Violation Terminations', 'Implemented', 'Critical'],
  ['School Admin', 'Reports', 'Violation Evidence Download', 'Implemented', 'Critical'],
  ['School Admin', 'Reports', 'Performance Analytics', 'Implemented', 'High'],
  ['School Admin', 'Settings', 'School Profile', 'Implemented', 'Medium'],
  ['School Admin', 'Settings', 'Exam Rules', 'Implemented', 'Critical'],
  ['School Admin', 'Settings', 'Notification Settings', 'Implemented', 'High'],
  ['School Admin', 'Logs', 'Login History', 'Implemented', 'Medium'],
  ['School Admin', 'Logs', 'Activity Logs', 'Placeholder', 'Medium'],
  ['School Admin', 'Logs', 'Violation Logs', 'Placeholder', 'High'],
  ['School Admin', 'Profile & Common', 'My Profile', 'Implemented', 'Low'],
  ['School Admin', 'Profile & Common', 'Change Password', 'Implemented', 'Low'],
  ['School Admin', 'Profile & Common', 'Notifications', 'Implemented', 'High'],
  ['School Admin', 'Profile & Common', 'Security Logs Export', 'Implemented', 'Medium'],

  ['Student', 'Authentication', 'Login (Email/Password)', 'Implemented', 'Low'],
  ['Student', 'Authentication', 'OTP Login', 'Implemented', 'Low'],
  ['Student', 'Authentication', 'Force Password Change', 'Implemented', 'Low'],
  ['Student', 'Authentication', 'Logout', 'Implemented', 'Low'],
  ['Student', 'Overview', 'Dashboard', 'Implemented', 'Medium'],
  ['Student', 'Learning', 'Study Materials (E-Learning)', 'Implemented', 'Medium'],
  ['Student', 'Learning', 'Class-wise Lessons', 'Implemented', 'Medium'],
  ['Student', 'Assessments', 'My Exams', 'Implemented', 'Critical'],
  ['Student', 'Assessments', 'Mock Exams', 'Implemented', 'High'],
  ['Student', 'Assessments', 'Exam History', 'Implemented', 'Medium'],
  ['Student', 'Assessments', 'Live Exam Attempt', 'Implemented', 'Critical'],
  ['Student', 'Assessments', 'Submit Exam', 'Implemented', 'Critical'],
  ['Student', 'Assessments', 'Exam Violation Logging', 'Implemented', 'Critical'],
  ['Student', 'Assessments', 'Results / Score List', 'Implemented', 'High'],
  ['Student', 'Assessments', 'Individual Result View', 'Implemented', 'High'],
  ['Student', 'Assessments', 'Download Marksheet', 'Implemented', 'Medium'],
  ['Student', 'Before Exam', 'System Check', 'Implemented', 'Critical'],
  ['Student', 'Before Exam', 'Exam Instructions', 'Implemented', 'High'],
  ['Student', 'Account', 'Notifications', 'Implemented', 'High'],
  ['Student', 'Account', 'Profile', 'Implemented', 'Low'],
  ['Student', 'Account', 'Change Password', 'Implemented', 'Low'],
  ['Student', 'Account', 'Notification Sound Settings', 'Implemented', 'Low'],
  ['Student', 'Exam Runtime', 'Exam Heartbeat', 'Implemented', 'Critical'],
  ['Student', 'Exam Runtime', 'WebRTC Signaling (Proctoring)', 'Implemented', 'Critical'],
  ['Student', 'Exam Runtime', 'Tab Switch / Anti-cheat Detection', 'Implemented', 'Critical'],

  ['Public', 'Welcome Portal', 'Home / Landing Page', 'Implemented', 'Medium'],
  ['Public', 'Welcome Portal', 'Features', 'Implemented', 'Low'],
  ['Public', 'Welcome Portal', 'About', 'Implemented', 'Low'],
  ['Public', 'Welcome Portal', 'FAQ', 'Implemented', 'Low'],
  ['Public', 'Welcome Portal', 'Contact', 'Implemented', 'Low'],
  ['Public', 'Welcome Portal', 'Request Demo', 'Implemented', 'Low'],
  ['Public', 'Documentation', 'Documentation Index', 'Implemented', 'Low'],
  ['Public', 'Documentation', 'Project Documentation', 'Implemented', 'Low'],
  ['Public', 'Documentation', 'User Documentation', 'Implemented', 'Low'],
  ['Public', 'Olympiad Registration', 'Public Registration Flow', 'Implemented', 'Critical'],
  ['Public', 'Olympiad Registration', 'Payment (Cashfree/PayPal)', 'Implemented', 'Critical'],
  ['Public', 'Olympiad Registration', 'Registration Status Check', 'Implemented', 'High'],
];

function cell(text, bold = false) {
  return new TableCell({
    width: { size: 20, type: WidthType.PERCENTAGE },
    children: [
      new Paragraph({
        children: [new TextRun({ text: String(text), bold, size: 20 })],
      }),
    ],
  });
}

function headerCell(text) {
  return new TableCell({
    width: { size: 20, type: WidthType.PERCENTAGE },
    shading: { fill: '1E3A5F' },
    children: [
      new Paragraph({
        children: [new TextRun({ text, bold: true, color: 'FFFFFF', size: 20 })],
      }),
    ],
  });
}

const tableRows = [
  new TableRow({
    children: [
      headerCell('S.No.'),
      headerCell('Portal'),
      headerCell('Module Category'),
      headerCell('Module Name'),
      headerCell('Status'),
      headerCell('Server Load Priority'),
    ],
  }),
  ...modules.map((row, index) =>
    new TableRow({
      children: [
        cell(index + 1),
        cell(row[0]),
        cell(row[1]),
        cell(row[2]),
        cell(row[3]),
        cell(row[4]),
      ],
    })
  ),
];

const superCount = modules.filter((m) => m[0] === 'Super Admin').length;
const adminCount = modules.filter((m) => m[0] === 'School Admin').length;
const studentCount = modules.filter((m) => m[0] === 'Student').length;
const publicCount = modules.filter((m) => m[0] === 'Public').length;
const criticalCount = modules.filter((m) => m[4] === 'Critical').length;

const doc = new Document({
  sections: [
    {
      properties: {},
      children: [
        new Paragraph({
          heading: HeadingLevel.TITLE,
          alignment: AlignmentType.CENTER,
          children: [new TextRun({ text: 'OEMS - Online Exam Management System', bold: true, size: 36 })],
        }),
        new Paragraph({
          alignment: AlignmentType.CENTER,
          spacing: { after: 200 },
          children: [new TextRun({ text: 'Complete Module List for Server & Infrastructure Planning', bold: true, size: 28 })],
        }),
        new Paragraph({
          spacing: { after: 120 },
          children: [new TextRun({ text: `Document Date: ${new Date().toLocaleDateString('en-IN', { day: '2-digit', month: 'long', year: 'numeric' })}`, size: 22 })],
        }),
        new Paragraph({
          heading: HeadingLevel.HEADING_1,
          children: [new TextRun({ text: '1. Purpose', bold: true })],
        }),
        new Paragraph({
          spacing: { after: 200 },
          children: [
            new TextRun({
              text: 'This document lists all functional modules across Super Admin, School Admin, Student, and Public portals of the OEMS platform. It is prepared for server sizing, load balancing, and infrastructure planning to support approximately 1,00,000 (1 Lakh) concurrent students during live examinations.',
              size: 22,
            }),
          ],
        }),
        new Paragraph({
          heading: HeadingLevel.HEADING_1,
          children: [new TextRun({ text: '2. Executive Summary', bold: true })],
        }),
        new Paragraph({ children: [new TextRun({ text: `Total Modules Listed: ${modules.length}`, size: 22 })] }),
        new Paragraph({ children: [new TextRun({ text: `Super Admin Modules: ${superCount}`, size: 22 })] }),
        new Paragraph({ children: [new TextRun({ text: `School Admin Modules: ${adminCount}`, size: 22 })] }),
        new Paragraph({ children: [new TextRun({ text: `Student Modules: ${studentCount}`, size: 22 })] }),
        new Paragraph({ children: [new TextRun({ text: `Public Portal Modules: ${publicCount}`, size: 22 })] }),
        new Paragraph({
          spacing: { after: 200 },
          children: [new TextRun({ text: `Critical Load Modules (High concurrency): ${criticalCount}`, bold: true, size: 22 })],
        }),
        new Paragraph({
          heading: HeadingLevel.HEADING_1,
          children: [new TextRun({ text: '3. High-Load Modules (1 Lakh Concurrent Users)', bold: true })],
        }),
        new Paragraph({
          spacing: { after: 120 },
          children: [
            new TextRun({
              text: 'The following module groups require the highest server capacity, caching, queue workers, WebSocket/WebRTC infrastructure, and database optimization:',
              size: 22,
            }),
          ],
        }),
        new Paragraph({ children: [new TextRun({ text: '• Live Exam Attempt (Student) - exam delivery, answer saving, timer', size: 22 })] }),
        new Paragraph({ children: [new TextRun({ text: '• Exam Heartbeat & Anti-cheat - continuous polling / violation logging', size: 22 })] }),
        new Paragraph({ children: [new TextRun({ text: '• WebRTC Proctoring Stream - camera/video signaling at scale', size: 22 })] }),
        new Paragraph({ children: [new TextRun({ text: '• Live Exam Monitor (Admin/Super Admin) - real-time dashboards', size: 22 })] }),
        new Paragraph({ children: [new TextRun({ text: '• Exam Registrations & Slots - peak login/registration traffic', size: 22 })] }),
        new Paragraph({ children: [new TextRun({ text: '• Auto Evaluation & Result Processing - post-submit load', size: 22 })] }),
        new Paragraph({ children: [new TextRun({ text: '• Redis / Queue / Session store - mandatory for horizontal scaling', size: 22 })] }),
        new Paragraph({
          spacing: { after: 300 },
          children: [new TextRun({ text: '• CDN + Load Balancer recommended for static assets and API distribution', size: 22 })],
        }),
        new Paragraph({
          heading: HeadingLevel.HEADING_1,
          children: [new TextRun({ text: '4. Complete Module Inventory', bold: true })],
        }),
        new Paragraph({
          spacing: { after: 200 },
          children: [new TextRun({ text: 'Server Load Priority: Critical = highest infrastructure impact during peak exam load.', size: 20, italics: true })],
        }),
        new Table({
          width: { size: 100, type: WidthType.PERCENTAGE },
          rows: tableRows,
        }),
        new Paragraph({ spacing: { before: 400 }, children: [new TextRun({ text: '' })] }),
        new Paragraph({
          heading: HeadingLevel.HEADING_1,
          children: [new TextRun({ text: '5. Recommended Server Components', bold: true })],
        }),
        new Paragraph({ children: [new TextRun({ text: '• Application Servers (Laravel/PHP) - horizontal auto-scaling', size: 22 })] }),
        new Paragraph({ children: [new TextRun({ text: '• MySQL/PostgreSQL - primary database with read replicas', size: 22 })] }),
        new Paragraph({ children: [new TextRun({ text: '• Redis - sessions, cache, queues, live exam state', size: 22 })] }),
        new Paragraph({ children: [new TextRun({ text: '• Queue Workers - evaluation, notifications, logging', size: 22 })] }),
        new Paragraph({ children: [new TextRun({ text: '• Object Storage (S3/compatible) - photos, snapshots, evidence files', size: 22 })] }),
        new Paragraph({ children: [new TextRun({ text: '• WebRTC TURN/STUN servers - proctoring video streams', size: 22 })] }),
        new Paragraph({ children: [new TextRun({ text: '• Load Balancer (Nginx/HAProxy/AWS ALB)', size: 22 })] }),
        new Paragraph({ children: [new TextRun({ text: '• Monitoring (CPU, RAM, DB connections, queue lag, WebRTC failures)', size: 22 })] }),
      ],
    },
  ],
});

fs.mkdirSync(path.dirname(outPath), { recursive: true });
const buffer = await Packer.toBuffer(doc);
fs.writeFileSync(outPath, buffer);
console.log(`Created: ${outPath}`);
