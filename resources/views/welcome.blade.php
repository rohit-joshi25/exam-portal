<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name', 'OEMS') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Libre+Baskerville:wght@700&display=swap" rel="stylesheet">
    <style>
        :root {
            --ink: #202637;
            --navy: #1d3c6d;
            --red: #f33f55;
            --sky: #c9f0ff;
            --soft: #eefbff;
            --line: #d7e6ee;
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
            background: #ffffff;
            font-family: Inter, Arial, sans-serif;
            font-size: 14px;
        }

        a {
            color: inherit;
            text-decoration: none;
        }

        .serif {
            font-family: "Libre Baskerville", Georgia, serif;
            letter-spacing: 0;
        }

        .site-header {
            position: sticky;
            top: 0;
            z-index: 20;
            background: rgba(255, 255, 255, .94);
            border-bottom: 1px solid #e7eef3;
            backdrop-filter: blur(14px);
        }

        .nav {
            max-width: 1180px;
            height: 68px;
            margin: 0 auto;
            padding: 0 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 24px;
        }

        .brand {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-weight: 800;
            color: #111827;
        }

        .brand-mark {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            display: grid;
            place-items: center;
            color: #fff;
            background: var(--red);
            box-shadow: 0 8px 20px rgba(243, 63, 85, .24);
        }

        .brand-mark svg {
            width: 18px;
            height: 18px;
        }

        .nav-links {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 34px;
            font-size: 12px;
            font-weight: 600;
            flex: 1;
        }

        .nav-actions {
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 12px;
            font-weight: 700;
        }

        .admin-btn {
            min-width: 112px;
            padding: 13px 18px;
            text-align: center;
            color: #fff;
            background: var(--navy);
        }

        .hero {
            min-height: 585px;
            background:
                linear-gradient(rgba(29, 60, 109, .045) 1px, transparent 1px),
                linear-gradient(90deg, rgba(29, 60, 109, .045) 1px, transparent 1px),
                linear-gradient(104deg, #eefcff 0%, #d2f3ff 54%, #edf9ff 100%);
            background-size: 42px 42px, 42px 42px, auto;
            overflow: hidden;
        }

        .hero-inner {
            max-width: 1180px;
            margin: 0 auto;
            padding: 118px 24px 72px;
            display: grid;
            grid-template-columns: minmax(0, .95fr) minmax(460px, 1.05fr);
            align-items: center;
            gap: 56px;
        }

        .eyebrow {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 7px 18px;
            border: 1px solid #88cffa;
            border-radius: 999px;
            background: rgba(255, 255, 255, .7);
            color: #113b6b;
            font-size: 12px;
            font-weight: 700;
        }

        .hero h1 {
            margin: 25px 0 20px;
            max-width: 600px;
            font-size: clamp(40px, 5.2vw, 64px);
            line-height: 1.12;
        }

        .accent {
            display: inline-block;
            padding: 1px 10px 5px;
            color: #fff;
            background: var(--red);
            transform: translateY(2px);
        }

        .hero p {
            max-width: 640px;
            margin: 0 0 30px;
            color: #5d6474;
            line-height: 1.8;
        }

        .button-row {
            display: flex;
            gap: 14px;
            flex-wrap: wrap;
        }

        .primary-btn,
        .danger-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 52px;
            padding: 0 26px;
            color: #fff;
            font-size: 13px;
            font-weight: 800;
        }

        .primary-btn {
            background: var(--navy);
        }

        .danger-btn {
            background: var(--red);
        }

        .visual-stage {
            position: relative;
            min-height: 420px;
        }

        .profile-card {
            position: absolute;
            left: 28px;
            top: 4px;
            width: 230px;
            height: 160px;
            padding: 8px;
            border: 5px solid rgba(255, 255, 255, .95);
            border-radius: 15px;
            background: #fff;
            box-shadow: 0 24px 46px rgba(29, 60, 109, .16);
        }

        .candidate-photo,
        .mini-photo,
        .tutor-photo {
            background:
                radial-gradient(circle at 50% 33%, #f8d7ba 0 18px, transparent 19px),
                radial-gradient(circle at 50% 41%, #1d2430 0 34px, transparent 35px),
                linear-gradient(135deg, #ffdee5, #7edcff);
        }

        .candidate-photo {
            height: 120px;
            border-radius: 10px;
            position: relative;
            overflow: hidden;
        }

        .candidate-photo.has-image,
        .tutor-photo.has-image {
            background: #fff;
        }

        .candidate-photo.has-image::before,
        .candidate-photo.has-image::after,
        .tutor-photo.has-image::before,
        .tutor-photo.has-image::after {
            display: none;
        }

        .candidate-photo img,
        .tutor-photo img,
        .asset-fit {
            width: 100%;
            height: 100%;
            display: block;
            object-fit: cover;
        }

        .candidate-photo::before {
            content: "";
            position: absolute;
            left: 42px;
            top: 68px;
            width: 120px;
            height: 90px;
            border-radius: 55px 55px 0 0;
            background: #ffffff;
        }

        .candidate-photo::after {
            content: "";
            position: absolute;
            right: 48px;
            top: 53px;
            width: 18px;
            height: 46px;
            border-radius: 14px;
            border: 5px solid #f0b892;
            border-bottom: 0;
            transform: rotate(-24deg);
        }

        .profile-dots {
            height: 28px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }

        .dot {
            width: 22px;
            height: 22px;
            border-radius: 50%;
            display: inline-grid;
            place-items: center;
            color: #fff;
            font-size: 10px;
            font-weight: 900;
        }

        .dot.blue { background: #4378ff; }
        .dot.red { background: #f43f5e; }

        .monitor-card {
            position: absolute;
            right: 34px;
            top: 76px;
            width: 120px;
            height: 86px;
            padding: 14px;
            border-radius: 13px;
            background: #fff;
            box-shadow: 0 20px 42px rgba(29, 60, 109, .14);
        }

        .monitor-card span {
            display: block;
            width: 58px;
            height: 8px;
            margin-bottom: 9px;
            border-radius: 10px;
            background: #dce9f1;
        }

        .monitor-card i {
            display: inline-block;
            width: 22px;
            height: 22px;
            margin-right: -5px;
            border: 2px solid #fff;
            border-radius: 50%;
            background: linear-gradient(135deg, #ffbfba, #7ad4ff);
        }

        .shield {
            position: absolute;
            right: -22px;
            top: 9px;
            width: 50px;
            height: 58px;
            display: grid;
            place-items: center;
            color: #fff;
            border-radius: 0 0 18px 18px;
            background: #22c55e;
            clip-path: polygon(50% 0, 88% 13%, 88% 48%, 50% 83%, 12% 48%, 12% 13%);
            box-shadow: 0 14px 30px rgba(34, 197, 94, .25);
        }

        .calendar-card {
            position: absolute;
            left: 44px;
            top: 188px;
            width: 150px;
            height: 160px;
            padding: 18px;
            border-radius: 14px;
            background: #fff;
            box-shadow: 0 23px 45px rgba(29, 60, 109, .14);
        }

        .calendar-card::after {
            content: "";
            position: absolute;
            right: -23px;
            top: -7px;
            width: 44px;
            height: 44px;
            border-radius: 50%;
            background: #f0a80b;
            box-shadow: inset 0 0 0 9px #fff;
        }

        .calendar-grid {
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            gap: 8px;
            margin-top: 18px;
        }

        .calendar-grid span {
            height: 10px;
            border-radius: 50%;
            background: #dae6f0;
        }

        .calendar-grid span:nth-child(9),
        .calendar-grid span:nth-child(18) {
            background: var(--red);
        }

        .dashboard-card {
            position: absolute;
            right: 0;
            bottom: 5px;
            width: 365px;
            min-height: 225px;
            border: 6px solid #fff;
            border-radius: 12px;
            background: #f7fbff;
            box-shadow: 0 28px 54px rgba(29, 60, 109, .18);
            overflow: hidden;
        }

        .dashboard-card.image-card {
            background: #fff;
        }

        .dashboard-card.image-card img {
            width: 100%;
            height: 100%;
            display: block;
            object-fit: cover;
            object-position: left top;
        }

        .dash-top {
            height: 58px;
            background: #377dff;
        }

        .dash-body {
            padding: 18px;
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            gap: 12px;
        }

        .dash-tile {
            height: 48px;
            border-radius: 8px;
            background: #fff;
            border: 1px solid #e7eef5;
        }

        .chart-card {
            position: absolute;
            right: -2px;
            bottom: -24px;
            width: 188px;
            height: 82px;
            border-radius: 10px;
            background: #fff;
            border: 1px solid #d9e8f3;
            box-shadow: 0 16px 34px rgba(29, 60, 109, .12);
            overflow: hidden;
        }

        .chart-line {
            position: absolute;
            left: 14px;
            right: 14px;
            bottom: 25px;
            height: 38px;
            border-bottom: 4px solid #3b82f6;
            border-radius: 50%;
            transform: rotate(-7deg);
        }

        .stats-band {
            color: #fff;
            background: var(--navy);
        }

        .stats-inner {
            max-width: 1180px;
            margin: 0 auto;
            padding: 68px 24px;
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 70px;
        }

        .stat-label {
            margin-bottom: 24px;
            color: #f0445d;
            font-size: 12px;
            font-weight: 800;
            text-transform: uppercase;
        }

        .stat-value {
            margin: 0 0 16px;
            color: #fff;
            font-size: 42px;
            line-height: 1;
        }

        .stat-copy {
            max-width: 250px;
            margin: 0;
            color: rgba(255, 255, 255, .75);
            font-size: 13px;
            line-height: 1.8;
        }

        .section {
            max-width: 1180px;
            margin: 0 auto;
            padding: 82px 24px;
        }

        .section-title {
            max-width: 680px;
            margin: 0 auto 12px;
            text-align: center;
            font-size: clamp(28px, 3.4vw, 40px);
            line-height: 1.2;
        }

        .section-copy {
            max-width: 620px;
            margin: 0 auto 38px;
            text-align: center;
            color: #667085;
            line-height: 1.7;
        }

        .tools-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 22px;
        }

        .tool-card {
            position: relative;
            min-height: 310px;
            padding: 30px;
            border: 1px solid #cfdde8;
            border-radius: 8px;
            background:
                linear-gradient(rgba(29, 60, 109, .04) 1px, transparent 1px),
                linear-gradient(90deg, rgba(29, 60, 109, .04) 1px, transparent 1px),
                linear-gradient(#fff 0%, #f5fcff 55%, #96def7 100%);
            background-size: 28px 28px, 28px 28px, auto;
            overflow: hidden;
        }

        .feature-icon {
            width: 38px;
            height: 38px;
            display: grid;
            place-items: center;
            margin-bottom: 18px;
            color: #fff;
            border-radius: 4px;
            background: var(--navy);
            font-weight: 900;
        }

        .tool-card h3 {
            margin: 0 0 10px;
            font-size: 17px;
        }

        .tool-card p {
            margin: 0;
            color: #667085;
            font-size: 13px;
            line-height: 1.6;
        }

        .tool-visual {
            position: absolute;
            left: 44px;
            right: 44px;
            bottom: 26px;
            height: 128px;
        }

        .tool-visual.image-visual {
            left: 22px;
            right: 22px;
            bottom: 14px;
            height: 175px;
        }

        .tool-visual.image-visual img {
            width: 100%;
            height: 100%;
            display: block;
            object-fit: contain;
            object-position: center bottom;
        }

        .proctor-frame {
            width: 112px;
            height: 112px;
            border: 4px solid #fff;
            border-radius: 8px;
            box-shadow: 0 14px 28px rgba(29, 60, 109, .13);
        }

        .scan-list {
            position: absolute;
            right: 0;
            top: 10px;
            display: grid;
            gap: 8px;
        }

        .scan-list span {
            width: 72px;
            height: 25px;
            border: 1px solid #60a5fa;
            border-radius: 6px;
            background: rgba(255, 255, 255, .78);
        }

        .result-badge {
            position: absolute;
            inset: 26px 0 auto;
            height: 92px;
            display: grid;
            place-items: center;
            border: 1px solid #78c7f1;
            border-radius: 8px;
            background: #fff;
            font-size: 13px;
            font-weight: 900;
            text-align: center;
            box-shadow: 0 14px 24px rgba(29, 60, 109, .12);
        }

        .gauge {
            width: 70px;
            height: 70px;
            margin: 0 auto 8px;
            border: 8px solid #b9e7fb;
            border-top-color: #1d8cff;
            border-right-color: #22c55e;
            border-radius: 50%;
        }

        .question-panel {
            width: 135px;
            height: 130px;
            margin-left: auto;
            border-radius: 8px;
            background: #fff;
            border: 1px solid #d1e4f0;
            box-shadow: 0 14px 28px rgba(29, 60, 109, .12);
            padding: 18px;
        }

        .question-panel span {
            display: block;
            height: 8px;
            margin-bottom: 13px;
            border-radius: 20px;
            background: #d9e7ef;
        }

        .question-panel span:nth-child(3) {
            background: #22c55e;
        }

        .help-dot {
            position: absolute;
            right: 44px;
            top: 0;
            width: 44px;
            height: 44px;
            display: grid;
            place-items: center;
            color: #fff;
            border-radius: 50%;
            background: #fb7a00;
            font-weight: 900;
        }

        .wide-tool {
            position: relative;
            min-height: 235px;
            margin-top: 22px;
            padding: 42px 42px;
            border: 1px solid #cfdde8;
            border-radius: 8px;
            background:
                linear-gradient(rgba(29, 60, 109, .035) 1px, transparent 1px),
                linear-gradient(90deg, rgba(29, 60, 109, .035) 1px, transparent 1px),
                linear-gradient(103deg, #fff 0%, #f0fbff 52%, #134ca0 52%, #0d3890 100%);
            background-size: 30px 30px, 30px 30px, auto;
            overflow: hidden;
        }

        .wide-tool h3 {
            margin: 0 0 10px;
            font-size: 19px;
        }

        .wide-tool p {
            max-width: 560px;
            margin: 0 0 24px;
            color: #667085;
            line-height: 1.7;
        }

        .wide-visual {
            position: absolute;
            right: 34px;
            bottom: 19px;
            width: 370px;
            height: 184px;
        }

        .tutor-photo {
            position: absolute;
            left: 0;
            bottom: 0;
            width: 205px;
            height: 170px;
            border: 5px solid #fff;
            border-radius: 14px;
        }

        .journey-asset {
            position: relative;
            z-index: 1;
            width: 390px;
            max-width: 100%;
            margin: 0 auto;
            border: 2px solid #1d3c6d;
            border-radius: 14px;
            background: #fff;
            box-shadow: 0 20px 40px rgba(29, 60, 109, .16);
            overflow: hidden;
        }

        .journey-asset img {
            width: 100%;
            display: block;
        }

        .video-stack {
            position: absolute;
            right: 0;
            top: 0;
            width: 138px;
            display: grid;
            gap: 10px;
        }

        .mini-photo {
            height: 56px;
            border: 3px solid #fff;
            border-radius: 9px;
            overflow: hidden;
        }

        .mini-photo img {
            width: 100%;
            height: 100%;
            display: block;
            object-fit: cover;
            object-position: center;
        }

        .mini-photo:nth-child(3) img {
            object-position: 38% center;
        }

        .mini-chart {
            position: absolute;
            left: -42px;
            bottom: 26px;
            width: 125px;
            height: 85px;
            border: 1px solid #d4e5ef;
            border-radius: 8px;
            background: #fff;
            box-shadow: 0 14px 28px rgba(29, 60, 109, .12);
        }

        .blank-section {
            min-height: 485px;
            background: #eef9fc;
        }

        .journey {
            padding-top: 88px;
            padding-bottom: 95px;
        }

        .journey-wrap {
            display: grid;
            grid-template-columns: 1.05fr .95fr;
            align-items: center;
            gap: 70px;
            margin-top: 40px;
        }

        .steps {
            display: grid;
            gap: 12px;
        }

        .step {
            min-height: 52px;
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 10px 18px;
            border: 1px solid #d8e4ec;
            border-radius: 4px;
            background: #fff;
            font-size: 13px;
            font-weight: 800;
        }

        .step.active {
            min-height: 72px;
            color: #fff;
            background: var(--red);
            border-color: var(--red);
        }

        .step small {
            display: block;
            margin-top: 5px;
            color: rgba(255, 255, 255, .86);
            font-weight: 500;
            line-height: 1.5;
        }

        .step-num {
            min-width: 34px;
            height: 32px;
            display: grid;
            place-items: center;
            color: #fff;
            border-radius: 3px;
            background: var(--navy);
            font-size: 11px;
            font-weight: 900;
        }

        .journey-visual {
            position: relative;
            min-height: 285px;
        }

        .journey-visual::before {
            content: "";
            position: absolute;
            left: 25px;
            bottom: 22px;
            width: 155px;
            height: 215px;
            border-radius: 28px;
            background: #18d7e6;
            transform: rotate(-8deg);
        }

        .journey-visual::after {
            content: "";
            position: absolute;
            right: 48px;
            bottom: 28px;
            border-left: 92px solid transparent;
            border-right: 92px solid transparent;
            border-bottom: 250px solid #081276;
        }

        .phone-ui {
            position: relative;
            z-index: 1;
            width: 360px;
            min-height: 265px;
            margin: 0 auto;
            padding: 15px;
            border: 2px solid #1d3c6d;
            border-radius: 14px;
            background: #f8fbff;
            box-shadow: 0 20px 40px rgba(29, 60, 109, .16);
        }

        .phone-grid {
            display: grid;
            grid-template-columns: 1.35fr 1fr;
            gap: 12px;
        }

        .phone-panel {
            min-height: 94px;
            padding: 12px;
            border: 1px solid #d7e7f1;
            border-radius: 9px;
            background: #fff;
        }

        .phone-panel span {
            display: block;
            height: 8px;
            margin-bottom: 10px;
            border-radius: 20px;
            background: #dfeaf1;
        }

        .bars {
            height: 92px;
            display: flex;
            align-items: end;
            justify-content: space-around;
        }

        .bars i {
            width: 18px;
            border-radius: 10px 10px 0 0;
            background: #58bfd0;
        }

        .bars i:nth-child(1) { height: 42px; }
        .bars i:nth-child(2) { height: 72px; }
        .bars i:nth-child(3) { height: 55px; }
        .bars i:nth-child(4) { height: 88px; }

        .bottom-heading {
            max-width: 560px;
            margin: 70px 0 0;
            font-size: clamp(26px, 3vw, 38px);
            line-height: 1.25;
        }

        @media (max-width: 980px) {
            .nav-links {
                display: none;
            }

            .hero-inner,
            .journey-wrap {
                grid-template-columns: 1fr;
            }

            .hero-inner {
                padding-top: 74px;
            }

            .visual-stage {
                min-height: 410px;
                transform: scale(.9);
                transform-origin: top center;
            }

            .stats-inner,
            .tools-grid {
                grid-template-columns: 1fr;
                gap: 26px;
            }

            .wide-visual {
                position: relative;
                right: auto;
                bottom: auto;
                margin-top: 30px;
                max-width: 100%;
            }

            .wide-tool {
                background:
                    linear-gradient(rgba(29, 60, 109, .035) 1px, transparent 1px),
                    linear-gradient(90deg, rgba(29, 60, 109, .035) 1px, transparent 1px),
                    linear-gradient(#fff 0%, #f0fbff 100%);
                background-size: 30px 30px, 30px 30px, auto;
            }
        }

        @media (max-width: 620px) {
            .nav {
                height: auto;
                padding: 14px 16px;
                align-items: flex-start;
            }

            .nav-actions {
                gap: 8px;
            }

            .admin-btn {
                min-width: auto;
                padding: 10px 12px;
            }

            .hero-inner,
            .section {
                padding-left: 16px;
                padding-right: 16px;
            }

            .hero h1 {
                font-size: 38px;
            }

            .visual-stage {
                min-height: 350px;
                transform: scale(.72);
                margin: 0 -70px;
            }

            .wide-tool {
                padding: 30px 20px;
            }

            .wide-visual {
                transform: scale(.78);
                transform-origin: left top;
                height: 160px;
            }

            .blank-section {
                min-height: 360px;
            }

            .phone-ui {
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <header class="site-header">
        <nav class="nav">
            <a href="{{ route('welcome') }}" class="brand" aria-label="OEMS home">
                <span class="brand-mark">
                    <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <path d="M4 8.5 12 4l8 4.5-8 4.5L4 8.5Z" fill="currentColor"/>
                        <path d="M7 11v3.5c0 1.4 2.2 2.5 5 2.5s5-1.1 5-2.5V11l-5 2.8L7 11Z" fill="currentColor" opacity=".78"/>
                    </svg>
                </span>
                OEMS
            </a>
            <div class="nav-links" aria-label="Primary navigation">
                <a href="#features">Features</a>
                <a href="#workflow">How it Works</a>
                <a href="#why-oems">Why OEMS</a>
                <a href="#faq">FAQ</a>
                <a href="#contact">Contact</a>
            </div>
            <div class="nav-actions">
                <a href="{{ route('student.login') }}">Student Login</a>
                <a href="{{ route('admin.login') }}" class="admin-btn">Admin Login</a>
            </div>
        </nav>
    </header>

    <main>
        <section class="hero">
            <div class="hero-inner">
                <div>
                    <span class="eyebrow">Next Generation Assessment Solution</span>
                    <h1 class="serif">The New Standard in <span class="accent">Digital</span> Assessments</h1>
                    <p>Empower your institution with secure, intelligent online exams built for modern classrooms, coaching centers, and universities.</p>
                    <div class="button-row">
                        <a href="{{ route('student.login') }}" class="primary-btn">Start Your First Trial</a>
                        <a href="#contact" class="danger-btn">Book Consultation</a>
                    </div>
                </div>

                <div class="visual-stage" aria-hidden="true">
                    <div class="profile-card">
                        <div class="candidate-photo has-image">
                            <img src="{{ asset('images/welcome/image1_70_1267.png') }}" alt="Student on a live assessment call">
                        </div>
                        <div class="profile-dots">
                            <span class="dot blue">i</span>
                            <span class="dot red">x</span>
                            <span class="dot blue">+</span>
                        </div>
                    </div>

                    <div class="monitor-card">
                        <span></span>
                        <i></i><i></i><i></i>
            <div class="shield">&#10003;</div>
                    </div>

                    <div class="calendar-card">
                        <strong>June</strong>
                        <div class="calendar-grid">
                            @for ($i = 0; $i < 25; $i++)
                                <span></span>
                            @endfor
                        </div>
                    </div>

                    <div class="dashboard-card image-card">
                        <img src="{{ asset('images/welcome/image3_70_1267.png') }}" alt="OEMS dashboard overview">
                        <div class="chart-card"><div class="chart-line"></div></div>
                    </div>
                </div>
            </div>
        </section>

        <section class="stats-band">
            <div class="stats-inner">
                <div>
                    <div class="stat-label">Active Students</div>
                    <h2 class="stat-value serif">100k+</h2>
                    <p class="stat-copy">Trusted by schools and coaching networks for powerful exam delivery.</p>
                </div>
                <div>
                    <div class="stat-label">Institutions</div>
                    <h2 class="stat-value serif">500+</h2>
                    <p class="stat-copy">Growing with institutions that expect secure, intelligent workflows.</p>
                </div>
                <div>
                    <div class="stat-label">Exams Taken</div>
                    <h2 class="stat-value serif">1M+</h2>
                    <p class="stat-copy">Dependable assessment infrastructure for everyday and high-stakes exams.</p>
                </div>
            </div>
        </section>

        <section id="features" class="section">
            <h2 class="section-title serif">Comprehensive Tools for Smarter Examinations</h2>
            <p class="section-copy">A complete solution for secure exam creation, automated evaluation, and performance insights.</p>

            <div class="tools-grid">
                <article class="tool-card">
                    <div class="feature-icon">AI</div>
                    <h3>AI-Powered Proctoring</h3>
                    <p>Live video, audio, and activity supervision with intelligent alerts.</p>
                    <div class="tool-visual image-visual">
                        <img src="{{ asset('images/welcome/image17_70_1267.png') }}" alt="AI proctoring checks for webcam, microphone, and screen">
                    </div>
                </article>

                <article class="tool-card">
                    <div class="feature-icon">R</div>
                    <h3>Instant Results</h3>
                    <p>Organize, evaluate, and publish exam results without manual delays.</p>
                    <div class="tool-visual image-visual">
                        <img src="{{ asset('images/welcome/image18_70_1267.png') }}" alt="Assessment completed result card">
                    </div>
                </article>

                <article class="tool-card">
                    <div class="feature-icon">?</div>
                    <h3>Powerful Question Bank</h3>
                    <p>Import, categorize, and reuse questions across exams with ease.</p>
                    <div class="tool-visual image-visual">
                        <img src="{{ asset('images/welcome/image19_70_1267.png') }}" alt="Powerful question bank interface">
                    </div>
                </article>
            </div>

            <article class="wide-tool" id="why-oems">
                <div class="feature-icon">A</div>
                <h3>Real-Time Assessment Analytics & Reporting</h3>
                <p>Track scores, identify trends, and convert exam data into clear institutional insights.</p>
                <a href="#contact" class="danger-btn">Sign Up With Google</a>
                <div class="wide-visual" aria-hidden="true">
                    <div class="tutor-photo has-image">
                        <img src="{{ asset('images/welcome/image24_70_1267.jpg') }}" alt="Teacher conducting an online class">
                    </div>
                    <div class="mini-chart"><div class="chart-line"></div></div>
                    <div class="video-stack">
                        <div class="mini-photo">
                            <img src="{{ asset('images/welcome/image21_70_1267.jpg') }}" alt="Online instructor video tile">
                        </div>
                        <div class="mini-photo">
                            <img src="{{ asset('images/welcome/image22_70_1267.jpg') }}" alt="Online student video tile">
                        </div>
                        <div class="mini-photo">
                            <img src="{{ asset('images/welcome/image23_70_1267.jpg') }}" alt="Online mentor video tile">
                        </div>
                    </div>
                </div>
            </article>
        </section>

        <section class="blank-section" aria-label="Upcoming welcome page content"></section>

        <section id="workflow" class="section journey">
            <h2 class="section-title serif">Inside the OEMs Examination & Assessment Journey</h2>
            <div class="journey-wrap">
                <div class="steps">
                    <div class="step"><span class="step-num">01</span> Get Started in Minutes</div>
                    <div class="step active">
                        <span class="step-num">02</span>
                        <span>Design Assessments with Ease <small>Create objective, subjective, and mixed-format assessments in a simple dashboard.</small></span>
                    </div>
                    <div class="step"><span class="step-num">03</span> Conduct Exams with Confidence</div>
                    <div class="step"><span class="step-num">04</span> Generate Actionable Insights</div>
                </div>

                <div class="journey-visual">
                    <div class="journey-asset">
                        <img src="{{ asset('images/welcome/image15_70_1267.png') }}" alt="Question bank analysis and exam reporting dashboard">
                    </div>
                </div>
            </div>

            <h2 class="bottom-heading serif">Inside the OEMs Examination & Assessment Journey</h2>
        </section>
    </main>
</body>
</html>
