<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="OEMS is a secure online examination and assessment platform for institutions.">
    <title>{{ config('app.name', 'OEMS') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Libre+Baskerville:wght@700&display=swap" rel="stylesheet">
    <style>
        :root {
            --ink: #161b1c;
            --muted: #687078;
            --navy: #082276;
            --blue: #2f6df6;
            --red: #e63746;
            --cyan: #dff7ff;
            --soft: #f2f9fb;
            --line: #d9e2ea;
            --green: #20b977;
        }

        * {
            box-sizing: border-box;
        }

        html {
            scroll-behavior: smooth;
        }

        body {
            margin: 0;
            color: var(--ink);
            background: #fff;
            font-family: Inter, Arial, sans-serif;
            font-size: 15px;
        }

        img {
            max-width: 100%;
        }

        a {
            color: inherit;
            text-decoration: none;
        }

        button {
            font: inherit;
        }

        .container {
            width: min(1296px, calc(100% - 48px));
            margin: 0 auto;
        }

        .serif {
            font-family: "Libre Baskerville", Georgia, serif;
            letter-spacing: 0;
        }

        .section {
            padding: 96px 0;
        }

        .section-heading {
            max-width: 780px;
            margin: 0 auto 48px;
            text-align: center;
        }

        .section-heading h2 {
            margin: 0 0 16px;
            font-size: clamp(32px, 4vw, 52px);
            line-height: 1.2;
        }

        .section-heading p {
            margin: 0;
            color: var(--muted);
            font-size: 17px;
            line-height: 1.75;
        }

        .btn {
            min-height: 52px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 9px;
            padding: 0 24px;
            border: 0;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 700;
            transition: transform .2s ease, box-shadow .2s ease;
        }

        .btn:hover {
            transform: translateY(-2px);
        }

        .btn-red {
            color: #fff;
            background: var(--red);
            box-shadow: 0 12px 26px rgba(230, 55, 70, .22);
        }

        .btn-navy {
            color: #fff;
            background: #1e3662;
            box-shadow: 0 12px 26px rgba(8, 34, 118, .18);
        }

        .site-header {
            position: sticky;
            top: 0;
            z-index: 50;
            border-bottom: 1px solid #e6edf2;
            background: rgba(255, 255, 255, .96);
            backdrop-filter: blur(12px);
        }

        .nav {
            min-height: 76px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 24px;
        }

        .brand {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            font-weight: 800;
            font-size: 18px;
        }

        .brand-mark {
            width: 36px;
            height: 36px;
            display: grid;
            place-items: center;
            border-radius: 50%;
            color: #fff;
            background: var(--red);
            font-size: 20px;
        }

        .nav-links {
            display: flex;
            align-items: center;
            gap: 32px;
            font-size: 13px;
            font-weight: 600;
        }

        .nav-links a:hover {
            color: var(--red);
        }

        .nav-actions {
            display: flex;
            align-items: center;
            gap: 14px;
            font-size: 13px;
            font-weight: 700;
        }

        .nav-admin {
            padding: 13px 18px;
            color: #fff;
            border-radius: 5px;
            background: #1e3662;
        }

        .hero {
            position: relative;
            min-height: 690px;
            overflow: hidden;
            background:
                linear-gradient(rgba(47, 109, 246, .04) 1px, transparent 1px),
                linear-gradient(90deg, rgba(47, 109, 246, .04) 1px, transparent 1px),
                linear-gradient(110deg, #f7fdff 0%, #dff7ff 55%, #effbff 100%);
            background-size: 42px 42px, 42px 42px, auto;
        }

        .hero-inner {
            min-height: 690px;
            display: grid;
            grid-template-columns: .92fr 1.08fr;
            align-items: center;
            gap: 60px;
            padding-top: 72px;
            padding-bottom: 72px;
        }

        .eyebrow {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 8px 14px;
            border: 1px solid #9bdaf2;
            border-radius: 999px;
            color: #214877;
            background: rgba(255, 255, 255, .72);
            font-size: 12px;
            font-weight: 700;
        }

        .eyebrow::before {
            content: "";
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: var(--red);
        }

        .hero h1 {
            max-width: 650px;
            margin: 24px 0 18px;
            font-size: clamp(43px, 5.4vw, 72px);
            line-height: 1.12;
        }

        .highlight {
            padding: 0 8px 5px;
            color: #fff;
            background: var(--red);
        }

        .hero-copy {
            max-width: 620px;
            margin: 0 0 30px;
            color: #5e6872;
            font-size: 17px;
            line-height: 1.75;
        }

        .hero-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 14px;
        }

        .hero-visual {
            position: relative;
            min-height: 480px;
        }

        .hero-dashboard {
            position: absolute;
            right: 0;
            bottom: 12px;
            width: 72%;
            border: 7px solid #fff;
            border-radius: 12px;
            box-shadow: 0 28px 60px rgba(31, 72, 118, .24);
        }

        .hero-person {
            position: absolute;
            left: 2%;
            top: 12px;
            width: 42%;
            aspect-ratio: 1.38;
            object-fit: cover;
            border: 7px solid #fff;
            border-radius: 16px;
            box-shadow: 0 22px 46px rgba(31, 72, 118, .18);
        }

        .floating-card {
            position: absolute;
            padding: 16px;
            border-radius: 12px;
            background: #fff;
            box-shadow: 0 18px 40px rgba(31, 72, 118, .16);
        }

        .security-card {
            top: 50px;
            right: 4%;
            width: 150px;
        }

        .security-card strong,
        .schedule-card strong {
            display: block;
            margin-bottom: 8px;
            font-size: 13px;
        }

        .security-status {
            display: flex;
            align-items: center;
            gap: 7px;
            color: var(--green);
            font-size: 12px;
            font-weight: 700;
        }

        .schedule-card {
            left: 10%;
            bottom: 40px;
            width: 164px;
        }

        .schedule-dots {
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            gap: 7px;
        }

        .schedule-dots span {
            aspect-ratio: 1;
            border-radius: 50%;
            background: #dae8f1;
        }

        .schedule-dots span:nth-child(8),
        .schedule-dots span:nth-child(13) {
            background: var(--red);
        }

        .ticker {
            overflow: hidden;
            color: #fff;
            background: var(--navy);
        }

        .ticker-track {
            width: max-content;
            display: flex;
            animation: ticker-scroll 26s linear infinite;
        }

        .ticker-group {
            display: flex;
            align-items: center;
            gap: 50px;
            padding: 22px 25px;
            white-space: nowrap;
        }

        .ticker-item {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            font-size: 13px;
            font-weight: 700;
            text-transform: uppercase;
        }

        .ticker-item b {
            color: var(--red);
            font-size: 17px;
        }

        @keyframes ticker-scroll {
            to {
                transform: translateX(-50%);
            }
        }

        .features-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 24px;
        }

        .feature-card {
            min-height: 500px;
            display: flex;
            flex-direction: column;
            overflow: hidden;
            border: 1px solid #cad5df;
            border-radius: 8px;
            background:
                linear-gradient(rgba(47, 109, 246, .05) 1px, transparent 1px),
                linear-gradient(90deg, rgba(47, 109, 246, .05) 1px, transparent 1px),
                linear-gradient(#fff 25%, #eefbff 55%, #93e4fb 100%);
            background-size: 34px 34px, 34px 34px, auto;
        }

        .feature-copy {
            padding: 38px 38px 18px;
        }

        .feature-icon {
            width: 42px;
            height: 42px;
            display: grid;
            place-items: center;
            margin-bottom: 20px;
            color: var(--blue);
            font-size: 26px;
            font-weight: 800;
        }

        .feature-card h3 {
            margin: 0 0 14px;
            font-size: 24px;
        }

        .feature-card p {
            margin: 0;
            color: var(--muted);
            font-size: 16px;
            line-height: 1.7;
        }

        .feature-media {
            min-height: 260px;
            display: flex;
            align-items: flex-end;
            justify-content: center;
            margin-top: auto;
            padding: 12px 20px 0;
        }

        .feature-media img {
            width: 100%;
            height: 270px;
            object-fit: contain;
            object-position: center bottom;
        }

        .analytics-card {
            position: relative;
            min-height: 390px;
            display: grid;
            grid-template-columns: .9fr 1.1fr;
            align-items: center;
            gap: 36px;
            margin-top: 24px;
            overflow: hidden;
            border: 1px solid #cad5df;
            border-radius: 8px;
            background: linear-gradient(110deg, #f8fdff 0%, #e9f9ff 58%, #082276 58%, #0b3ba7 100%);
        }

        .analytics-copy {
            padding: 52px;
        }

        .analytics-copy h3 {
            margin: 0 0 14px;
            font-size: 29px;
            line-height: 1.35;
        }

        .analytics-copy p {
            margin: 0 0 26px;
            color: var(--muted);
            font-size: 16px;
            line-height: 1.75;
        }

        .analytics-media {
            position: relative;
            height: 100%;
            min-height: 390px;
        }

        .teacher-frame {
            position: absolute;
            right: 6%;
            bottom: 32px;
            width: 69%;
            aspect-ratio: 1.35;
            overflow: hidden;
            border: 7px solid #fff;
            border-radius: 18px;
        }

        .teacher-frame img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .mini-chart {
            position: absolute;
            left: 2%;
            bottom: 42px;
            width: 38%;
            padding: 16px;
            border: 1px solid #6c8cff;
            border-radius: 10px;
            background: #fff;
            box-shadow: 0 16px 36px rgba(8, 34, 118, .2);
        }

        .mini-chart strong {
            font-size: 11px;
        }

        .chart-lines {
            height: 75px;
            margin-top: 8px;
            border-bottom: 3px solid #5b42ee;
            border-radius: 50%;
            transform: rotate(-5deg);
        }

        .impact {
            background: var(--soft);
        }

        .impact-grid {
            display: grid;
            grid-template-columns: .95fr 1.05fr;
            align-items: center;
            gap: 76px;
        }

        .impact-visual {
            position: relative;
        }

        .impact-visual img {
            display: block;
            width: 86%;
            margin: 0 auto;
            border: 8px solid #fff;
            border-radius: 20px;
            box-shadow: 0 24px 50px rgba(8, 34, 118, .16);
            transform: rotate(-3deg);
        }

        .impact-copy h2 {
            margin: 0 0 22px;
            font-size: clamp(32px, 4vw, 50px);
            line-height: 1.25;
        }

        .impact-copy p {
            margin: 0 0 34px;
            color: var(--muted);
            font-size: 17px;
            line-height: 1.8;
        }

        .stats {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 36px;
        }

        .stat strong {
            display: block;
            margin-bottom: 6px;
            color: var(--navy);
            font-size: 34px;
        }

        .stat span {
            color: var(--muted);
            font-size: 13px;
            text-transform: uppercase;
        }

        .workflow {
            color: #fff;
            background: var(--navy);
        }

        .workflow .section-heading p {
            color: rgba(255, 255, 255, .72);
        }

        .workflow-list {
            display: grid;
            gap: 70px;
        }

        .workflow-step {
            display: grid;
            grid-template-columns: 1fr 80px 1fr;
            align-items: center;
            gap: 34px;
        }

        .workflow-step:nth-child(even) .step-media {
            grid-column: 3;
        }

        .workflow-step:nth-child(even) .step-copy {
            grid-column: 1;
            grid-row: 1;
        }

        .step-media {
            overflow: hidden;
            border: 1px solid rgba(114, 151, 255, .55);
            border-radius: 10px;
            background: #fff;
            box-shadow: 0 20px 46px rgba(0, 0, 0, .22);
        }

        .step-media img {
            width: 100%;
            display: block;
        }

        .step-line {
            position: relative;
            height: 100%;
            min-height: 210px;
        }

        .step-line::before {
            content: "";
            position: absolute;
            left: 50%;
            top: 0;
            bottom: 0;
            width: 2px;
            background: #4264d1;
        }

        .step-number {
            position: absolute;
            left: 50%;
            top: 50%;
            width: 36px;
            height: 36px;
            display: grid;
            place-items: center;
            border: 2px solid #4264d1;
            border-radius: 50%;
            background: var(--navy);
            transform: translate(-50%, -50%);
            font-weight: 800;
        }

        .step-copy {
            max-width: 460px;
        }

        .step-label {
            display: inline-flex;
            margin-bottom: 16px;
            padding: 7px 16px;
            border-radius: 999px;
            background: rgba(255, 255, 255, .1);
            color: #afc4ff;
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
        }

        .step-copy h3 {
            margin: 0 0 14px;
            font-size: 29px;
        }

        .step-copy p {
            margin: 0;
            color: rgba(255, 255, 255, .7);
            line-height: 1.8;
        }

        .screenshots {
            background: var(--soft);
        }

        .screenshot-stage {
            position: relative;
            min-height: 440px;
        }

        .screenshot-main {
            position: absolute;
            left: 50%;
            top: 0;
            width: 58%;
            overflow: hidden;
            border: 3px solid #3a76fa;
            border-radius: 14px;
            background: #fff;
            box-shadow: 0 24px 54px rgba(8, 34, 118, .18);
            transform: translateX(-50%);
        }

        .screenshot-main img {
            display: block;
            width: 100%;
        }

        .screenshot-side {
            position: absolute;
            top: 48px;
            width: 34%;
            overflow: hidden;
            border: 2px solid #3a76fa;
            border-radius: 12px;
            background: #fff;
            box-shadow: 0 18px 38px rgba(8, 34, 118, .14);
        }

        .screenshot-side.left {
            left: 0;
            transform: rotate(-3deg);
        }

        .screenshot-side.right {
            right: 0;
            transform: rotate(3deg);
        }

        .screenshot-side img {
            display: block;
            width: 100%;
        }

        .testimonials {
            background: var(--soft);
        }

        .testimonial-title {
            max-width: 620px;
            margin: 0 0 42px;
            font-size: clamp(30px, 3.6vw, 46px);
            line-height: 1.3;
        }

        .testimonial-card {
            position: relative;
            max-width: 1120px;
            margin: 0 auto;
            padding: 54px 72px;
            border-radius: 12px;
            background: #fff;
            box-shadow: 0 18px 44px rgba(8, 34, 118, .12);
        }

        .testimonial-card::before {
            content: "\201C";
            position: absolute;
            left: 20px;
            top: 12px;
            color: var(--blue);
            font-family: Georgia, serif;
            font-size: 92px;
            line-height: 1;
        }

        .testimonial-card blockquote {
            margin: 0 0 26px;
            color: #404950;
            font-size: 18px;
            line-height: 1.8;
        }

        .author {
            display: flex;
            align-items: center;
            gap: 14px;
        }

        .author img {
            width: 52px;
            height: 52px;
            border-radius: 50%;
            object-fit: cover;
        }

        .author strong,
        .author span {
            display: block;
        }

        .author span {
            margin-top: 4px;
            color: var(--muted);
            font-size: 13px;
        }

        .faq-list {
            max-width: 850px;
            margin: 0 auto;
            display: grid;
            gap: 12px;
        }

        .faq-item {
            border: 1px solid var(--line);
            border-radius: 8px;
            background: #fff;
        }

        .faq-question {
            width: 100%;
            min-height: 68px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            padding: 0 24px;
            border: 0;
            color: var(--ink);
            background: transparent;
            cursor: pointer;
            text-align: left;
            font-weight: 700;
        }

        .faq-question span:last-child {
            font-size: 22px;
            transition: transform .2s ease;
        }

        .faq-item[open] {
            border-color: #3a76fa;
        }

        .faq-item[open] .faq-question span:last-child {
            transform: rotate(45deg);
        }

        .faq-answer {
            padding: 0 24px 24px;
            color: var(--muted);
            line-height: 1.75;
        }

        .cta {
            padding: 76px 0;
            background:
                linear-gradient(135deg, rgba(255, 255, 255, .94), rgba(224, 247, 255, .9)),
                url("{{ asset('images/welcome/image16_70_1267.png') }}") center / cover;
        }

        .cta-inner {
            display: grid;
            grid-template-columns: .38fr 1fr;
            align-items: center;
            gap: 50px;
        }

        .cta-image {
            position: relative;
            height: 250px;
        }

        .cta-image img {
            position: absolute;
            left: 0;
            bottom: -76px;
            width: 320px;
            height: 300px;
            object-fit: cover;
            object-position: center top;
            border-radius: 18px 18px 0 0;
        }

        .cta-copy h2 {
            margin: 0 0 14px;
            font-size: clamp(32px, 4vw, 48px);
        }

        .cta-copy p {
            max-width: 680px;
            margin: 0 0 26px;
            color: var(--muted);
            line-height: 1.75;
        }

        .site-footer {
            padding: 64px 0 24px;
            color: #fff;
            background: var(--navy);
        }

        .footer-grid {
            display: grid;
            grid-template-columns: 1.4fr repeat(3, 1fr);
            gap: 54px;
            padding-bottom: 50px;
        }

        .footer-brand p {
            max-width: 330px;
            color: rgba(255, 255, 255, .65);
            line-height: 1.75;
        }

        .footer-column h3 {
            margin: 0 0 20px;
            font-size: 15px;
        }

        .footer-column a {
            display: block;
            margin-bottom: 13px;
            color: rgba(255, 255, 255, .65);
            font-size: 13px;
        }

        .footer-column a:hover {
            color: #fff;
        }

        .footer-bottom {
            display: flex;
            justify-content: space-between;
            gap: 24px;
            padding-top: 22px;
            border-top: 1px solid rgba(255, 255, 255, .14);
            color: rgba(255, 255, 255, .55);
            font-size: 12px;
        }

        @media (prefers-reduced-motion: reduce) {
            html {
                scroll-behavior: auto;
            }

            .ticker-track {
                animation: none;
            }
        }

        @media (max-width: 1050px) {
            .nav-links {
                display: none;
            }

            .hero-inner,
            .impact-grid {
                grid-template-columns: 1fr;
            }

            .hero-copy-area {
                text-align: center;
            }

            .hero h1,
            .hero-copy {
                margin-left: auto;
                margin-right: auto;
            }

            .hero-actions {
                justify-content: center;
            }

            .hero-visual {
                width: min(760px, 100%);
                margin: 0 auto;
            }

            .features-grid {
                grid-template-columns: 1fr;
            }

            .feature-card {
                min-height: 390px;
                display: grid;
                grid-template-columns: .8fr 1.2fr;
            }

            .feature-media {
                align-items: center;
                padding-top: 30px;
            }

            .analytics-card {
                grid-template-columns: 1fr;
                background: #effaff;
            }

            .analytics-media {
                min-height: 410px;
                background: var(--navy);
            }

            .workflow-step {
                grid-template-columns: 1fr;
            }

            .workflow-step:nth-child(even) .step-media,
            .workflow-step:nth-child(even) .step-copy {
                grid-column: auto;
                grid-row: auto;
            }

            .step-line {
                display: none;
            }

            .step-copy {
                max-width: none;
            }

            .footer-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 720px) {
            .container {
                width: min(100% - 32px, 1296px);
            }

            .section {
                padding: 72px 0;
            }

            .nav {
                min-height: 66px;
            }

            .nav-actions > a:first-child {
                display: none;
            }

            .hero,
            .hero-inner {
                min-height: auto;
            }

            .hero-inner {
                padding-top: 62px;
                padding-bottom: 54px;
            }

            .hero h1 {
                font-size: 42px;
            }

            .hero-visual {
                min-height: 365px;
            }

            .hero-dashboard {
                width: 84%;
            }

            .hero-person {
                width: 48%;
            }

            .security-card {
                right: 0;
            }

            .schedule-card {
                left: 0;
                bottom: 15px;
            }

            .feature-card {
                display: flex;
            }

            .feature-copy {
                padding: 30px 24px 10px;
            }

            .analytics-copy {
                padding: 34px 24px;
            }

            .teacher-frame {
                right: 4%;
                width: 78%;
            }

            .mini-chart {
                left: 3%;
                width: 48%;
            }

            .impact-grid {
                gap: 46px;
            }

            .stats {
                gap: 16px;
            }

            .stat strong {
                font-size: 28px;
            }

            .screenshot-stage {
                min-height: 330px;
            }

            .screenshot-main {
                width: 78%;
            }

            .screenshot-side {
                top: 60px;
                width: 40%;
            }

            .testimonial-card {
                padding: 66px 26px 32px;
            }

            .cta-inner {
                grid-template-columns: 1fr;
            }

            .cta-image {
                display: none;
            }

            .footer-grid {
                grid-template-columns: 1fr;
            }

            .footer-bottom {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <header class="site-header">
        <nav class="container nav" aria-label="Primary navigation">
            <a href="{{ route('welcome') }}" class="brand">
                <span class="brand-mark" aria-hidden="true">&#127891;</span>
                OEMS
            </a>

            <div class="nav-links">36
                <a href="#features">Features</a>
                <a href="#workflow">How It Works</a>
                <a href="#why-oems">Why OEMS</a>
                <a href="#faq">FAQ</a>
                <a href="#contact">Contact</a>
            </div>

            <div class="nav-actions">
                <a href="{{ route('student.login') }}">Student Login</a>
                <a href="{{ route('admin.login') }}" class="nav-admin">Admin Login</a>
            </div>
        </nav>
    </header>

    <main>
        <section class="hero">
            <div class="container hero-inner">
                <div class="hero-copy-area">
                    <span class="eyebrow">Next Generation Assessment Solution</span>
                    <h1 class="serif">The New Standard in <span class="highlight">Digital</span> Assessments</h1>
                    <p class="hero-copy">Empower your institution with secure, intelligent online exams built for modern classrooms, coaching centers, and universities.</p>
                    <div class="hero-actions">
                        <a href="{{ route('student.login') }}" class="btn btn-red">Start Your First Trial</a>
                        <a href="#contact" class="btn btn-navy">Book Consultation</a>
                    </div>
                </div>

                <div class="hero-visual" aria-label="OEMS platform preview">
                    <img class="hero-person" src="{{ asset('images/welcome/image1_70_1267.png') }}" alt="Student attending an online assessment">
                    <img class="hero-dashboard" src="{{ asset('images/welcome/image3_70_1267.png') }}" alt="OEMS administration dashboard">

                    <div class="floating-card security-card">
                        <strong>Secure Session</strong>
                        <span class="security-status">&#10003; Verified</span>
                    </div>

                    <div class="floating-card schedule-card">
                        <strong>Exam Calendar</strong>
                        <div class="schedule-dots" aria-hidden="true">
                            @for ($i = 0; $i < 15; $i++)
                                <span></span>
                            @endfor
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <div class="ticker" aria-label="OEMS platform highlights">
            <div class="ticker-track">
                @for ($i = 0; $i < 2; $i++)
                    <div class="ticker-group" aria-hidden="{{ $i === 1 ? 'true' : 'false' }}">
                        <span class="ticker-item"><b>+</b> Unmatched Security</span>
                        <span class="ticker-item"><b>&#9670;</b> Scalable Infrastructure</span>
                        <span class="ticker-item"><b>&#9679;</b> 24/7 Support</span>
                        <span class="ticker-item"><b>A</b> Automated Grading</span>
                        <span class="ticker-item"><b>&#10003;</b> Real-Time Analytics</span>
                    </div>
                @endfor
            </div>
        </div>

        <section id="features" class="section">
            <div class="container">
                <div class="section-heading">
                    <h2 class="serif">Comprehensive Tools for Smarter Examinations</h2>
                    <p>A complete solution for secure exam creation, automated evaluation, and performance insights.</p>
                </div>

                <div class="features-grid">
                    <article class="feature-card">
                        <div class="feature-copy">
                            <div class="feature-icon" aria-hidden="true">&#8635;</div>
                            <h3 class="serif">AI-Powered Proctoring</h3>
                            <p>Real-time webcam, microphone, and screen supervision with intelligent alerts.</p>
                        </div>
                        <div class="feature-media">
                            <img src="{{ asset('images/welcome/image17_70_1267.png') }}" alt="AI proctoring interface">
                        </div>
                    </article>

                    <article class="feature-card">
                        <div class="feature-copy">
                            <div class="feature-icon" aria-hidden="true">&#9684;</div>
                            <h3 class="serif">Instant Results</h3>
                            <p>Auto-scoring, organized results, and actionable feedback without manual delays.</p>
                        </div>
                        <div class="feature-media">
                            <img src="{{ asset('images/welcome/image18_70_1267.png') }}" alt="Assessment completed result">
                        </div>
                    </article>

                    <article class="feature-card">
                        <div class="feature-copy">
                            <div class="feature-icon" aria-hidden="true">?</div>
                            <h3 class="serif">Powerful Question Bank</h3>
                            <p>Import, categorize, filter, and reuse thousands of questions across assessments.</p>
                        </div>
                        <div class="feature-media">
                            <img src="{{ asset('images/welcome/image19_70_1267.png') }}" alt="Question bank management interface">
                        </div>
                    </article>
                </div>

                <article class="analytics-card">
                    <div class="analytics-copy">
                        <div class="feature-icon" aria-hidden="true">&#8987;</div>
                        <h3 class="serif">Real-Time Assessment Analytics &amp; Reporting</h3>
                        <p>Track exam activity, monitor candidate performance, and generate actionable reports through one centralized analytics dashboard.</p>
                        <a href="{{ route('student.login') }}" class="btn btn-red">Sign Up With Google</a>
                    </div>
                    <div class="analytics-media">
                        <div class="teacher-frame">
                            <img src="{{ asset('images/welcome/image24_70_1267.jpg') }}" alt="Student attending an online class">
                        </div>
                        <div class="mini-chart">
                            <strong>Live Activity</strong>
                            <div class="chart-lines" aria-hidden="true"></div>
                        </div>
                    </div>
                </article>
            </div>
        </section>

        <section id="why-oems" class="section impact">
            <div class="container impact-grid">
                <div class="impact-visual">
                    <img src="{{ asset('images/welcome/image15_70_1267.png') }}" alt="OEMS examination analytics dashboard">
                </div>
                <div class="impact-copy">
                    <h2 class="serif">Redefining &amp; Transforming the Future of Online Assessments</h2>
                    <p>OEMS brings exam creation, secure delivery, evaluation, and institutional reporting into one dependable platform. Teams spend less time managing tools and more time improving learning outcomes.</p>
                    <div class="stats">
                        <div class="stat">
                            <strong>100k+</strong>
                            <span>Active Students</span>
                        </div>
                        <div class="stat">
                            <strong>500+</strong>
                            <span>Institutions</span>
                        </div>
                        <div class="stat">
                            <strong>1M+</strong>
                            <span>Exams Taken</span>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section id="workflow" class="section workflow">
            <div class="container">
                <div class="section-heading">
                    <h2 class="serif">Transforming Assessments Through Intelligent Automation</h2>
                    <p>A clear workflow from assessment setup to secure delivery and actionable results.</p>
                </div>

                <div class="workflow-list">
                    <article class="workflow-step">
                        <div class="step-media">
                            <img src="{{ asset('images/welcome/image3_70_1267.png') }}" alt="OEMS dashboard overview">
                        </div>
                        <div class="step-line"><span class="step-number">01</span></div>
                        <div class="step-copy">
                            <span class="step-label">Step 01</span>
                            <h3>Get Started in Minutes</h3>
                            <p>Configure your institution, users, classes, and exam policies through a focused administration dashboard.</p>
                        </div>
                    </article>

                    <article class="workflow-step">
                        <div class="step-media">
                            <img src="{{ asset('images/welcome/image19_70_1267.png') }}" alt="Question bank used to design assessments">
                        </div>
                        <div class="step-line"><span class="step-number">02</span></div>
                        <div class="step-copy">
                            <span class="step-label">Step 02</span>
                            <h3>Design Assessments with Ease</h3>
                            <p>Create objective, subjective, and mixed-format assessments using reusable questions, filters, and configurable scoring.</p>
                        </div>
                    </article>

                    <article class="workflow-step">
                        <div class="step-media">
                            <img src="{{ asset('images/welcome/image17_70_1267.png') }}" alt="Secure AI-proctored exam session">
                        </div>
                        <div class="step-line"><span class="step-number">03</span></div>
                        <div class="step-copy">
                            <span class="step-label">Step 03</span>
                            <h3>Conduct Exams with Confidence</h3>
                            <p>Deliver assessments with live supervision, identity checks, device monitoring, and automatic violation alerts.</p>
                        </div>
                    </article>

                    <article class="workflow-step">
                        <div class="step-media">
                            <img src="{{ asset('images/welcome/image15_70_1267.png') }}" alt="Exam performance analytics">
                        </div>
                        <div class="step-line"><span class="step-number">04</span></div>
                        <div class="step-copy">
                            <span class="step-label">Step 04</span>
                            <h3>Generate Actionable Insights</h3>
                            <p>Review results, identify performance trends, and export detailed reports for students, classes, and institutions.</p>
                        </div>
                    </article>
                </div>
            </div>
        </section>

        <section class="section screenshots">
            <div class="container">
                <div class="section-heading">
                    <h2 class="serif">OEMS Screenshot</h2>
                    <p>Explore a focused interface built for repeated institutional workflows.</p>
                </div>
                <div class="screenshot-stage">
                    <div class="screenshot-side left">
                        <img src="{{ asset('images/welcome/image15_70_1267.png') }}" alt="Student performance dashboard">
                    </div>
                    <div class="screenshot-main">
                        <img src="{{ asset('images/welcome/image3_70_1267.png') }}" alt="Main OEMS dashboard">
                    </div>
                    <div class="screenshot-side right">
                        <img src="{{ asset('images/welcome/image25_70_1267.jpg') }}" alt="Real-time assessment dashboard">
                    </div>
                </div>
            </div>
        </section>

        <section class="section testimonials">
            <div class="container">
                <h2 class="testimonial-title serif">The Impact of OEMS Through the Voices of Our Valued Partners</h2>
                <article class="testimonial-card">
                    <blockquote>OEMS has simplified how our faculty creates, conducts, and reviews examinations. The secure proctoring workflow and centralized reporting have reduced manual coordination while giving us clearer performance insights.</blockquote>
                    <div class="author">
                        <img src="{{ asset('images/welcome/image1_70_1267.png') }}" alt="">
                        <div>
                            <strong>Dr. Kavita Sharma</strong>
                            <span>Academic Director, Horizon Institute</span>
                        </div>
                    </div>
                </article>
            </div>
        </section>

        <section id="faq" class="section">
            <div class="container">
                <div class="section-heading">
                    <h2 class="serif">Frequently Asked Questions</h2>
                    <p>Answers to common questions about setup, security, and examination delivery.</p>
                </div>

                <div class="faq-list">
                    <details class="faq-item" open>
                        <summary class="faq-question"><span>What is OEMS and who can use it?</span><span>+</span></summary>
                        <div class="faq-answer">OEMS is an online examination management platform for schools, colleges, universities, coaching centers, and training organizations.</div>
                    </details>
                    <details class="faq-item">
                        <summary class="faq-question"><span>How does OEMS protect online exams?</span><span>+</span></summary>
                        <div class="faq-answer">It supports identity checks, webcam and microphone supervision, screen monitoring, violation alerts, and configurable examination rules.</div>
                    </details>
                    <details class="faq-item">
                        <summary class="faq-question"><span>Can we create objective and subjective exams?</span><span>+</span></summary>
                        <div class="faq-answer">Yes. Institutions can create objective, subjective, and mixed assessments with reusable question banks and flexible scoring.</div>
                    </details>
                    <details class="faq-item">
                        <summary class="faq-question"><span>Are results and reports available immediately?</span><span>+</span></summary>
                        <div class="faq-answer">Objective responses can be evaluated automatically, while detailed dashboards and exports provide institution-wide reporting.</div>
                    </details>
                    <details class="faq-item">
                        <summary class="faq-question"><span>Can OEMS scale for large institutions?</span><span>+</span></summary>
                        <div class="faq-answer">Yes. The platform is designed for multiple classes, departments, campuses, administrators, and concurrent assessment sessions.</div>
                    </details>
                </div>
            </div>
        </section>

        <section id="contact" class="cta">
            <div class="container cta-inner">
                <div class="cta-image">
                    <img src="{{ asset('images/welcome/image1_70_1267.png') }}" alt="Online assessment support specialist">
                </div>
                <div class="cta-copy">
                    <h2 class="serif">Ready to Simplify Assessments?</h2>
                    <p>Bring secure exam delivery, automated evaluation, and actionable reporting into one reliable platform for your institution.</p>
                    <div class="hero-actions">
                        <a href="{{ route('student.login') }}" class="btn btn-red">Start Your First Trial</a>
                        <a href="mailto:support@oems.test" class="btn btn-navy">Book Consultation</a>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <footer class="site-footer">
        <div class="container">
            <div class="footer-grid">
                <div class="footer-brand">
                    <a href="{{ route('welcome') }}" class="brand">
                        <span class="brand-mark" aria-hidden="true">&#127891;</span>
                        OEMS
                    </a>
                    <p>Secure, intelligent online examination management for modern educational institutions.</p>
                </div>
                <div class="footer-column">
                    <h3>Quick Links</h3>
                    <a href="#features">Features</a>
                    <a href="#workflow">How It Works</a>
                    <a href="#why-oems">Why OEMS</a>
                    <a href="#faq">FAQ</a>
                </div>
                <div class="footer-column">
                    <h3>Access</h3>
                    <a href="{{ route('student.login') }}">Student Login</a>
                    <a href="{{ route('admin.login') }}">Admin Login</a>
                    <a href="{{ route('documentation.index') }}">Documentation</a>
                </div>
                <div class="footer-column">
                    <h3>Contact</h3>
                    <a href="mailto:support@oems.test">support@oems.test</a>
                    <a href="#contact">Book Consultation</a>
                    <a href="#contact">Request a Demo</a>
                </div>
            </div>
            <div class="footer-bottom">
                <span>&copy; {{ date('Y') }} OEMS. All rights reserved.</span>
                <span>Secure Assessments. Clear Insights.</span>
            </div>
        </div>
    </footer>
</body>
</html>
