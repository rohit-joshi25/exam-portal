<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="VidyaSetu is a secure online examination and assessment platform for institutions.">
    <title>{{ config('app.name', 'VidyaSetu') }}</title>

    @include('partials.favicon', ['useVidyasetuDefault' => true])

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Libre+Baskerville:wght@700&display=swap" rel="stylesheet">
    <style>
        :root {
            --navy: #092472;
            --deep-navy: #061b5b;
            --red: #c92e3b;
            --blue: #2864d7;
            --ink: #292d2e;
            --muted: #60666b;
            --pale: #eef8fb;
            --line: #d8e1e5;
        }

        * { box-sizing: border-box; }
        html { scroll-behavior: smooth; }
        body { margin: 0; color: var(--ink); background: #fff; font-family: Inter, Arial, sans-serif; }
        body, button, input { letter-spacing: 0; }
        img { display: block; max-width: 100%; }
        a { color: inherit; text-decoration: none; }
        button { font: inherit; }
        .serif { font-family: "Libre Baskerville", Georgia, serif; }
        .shell { width: min(1296px, calc(100% - 48px)); margin: 0 auto; }
        .section-title { margin: 0; font: 700 46px/1.35 "Libre Baskerville", Georgia, serif; }
        .section-copy { color: var(--muted); font-size: 18px; line-height: 1.75; }
        .btn {
            min-height: 60px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 0 27px;
            border: 0;
            border-radius: 5px;
            color: #fff;
            font-size: 16px;
            font-weight: 700;
            cursor: pointer;
            transition: transform .2s ease, filter .2s ease;
        }
        .btn:hover { transform: translateY(-2px); filter: brightness(1.04); }
        .btn-red { background: var(--red); }
        .btn-navy { background: #19345f; }
        .btn-outline {
            background: transparent;
            border: 2px solid #19345f;
            color: #19345f;
        }
        .btn-outline:hover { background: #19345f; color: #fff; }
        .smooth-reveal {
            opacity: 0;
            translate: 0 26px;
            transition: opacity .75s ease, translate .75s ease;
            will-change: opacity, translate;
        }
        .smooth-reveal.is-visible {
            opacity: 1;
            translate: 0 0;
        }
        .smooth-reveal.slow {
            transition-duration: .95s;
        }

        .site-header { height: 86px; border-bottom: 1px solid #d9e3e7; background: #fff; }
        .nav { height: 100%; display: grid; grid-template-columns: 240px 1fr 300px; align-items: center; }
        .brand { display: inline-flex; align-items: center; gap: 10px; width: max-content; font-size: 29px; font-weight: 600; }
        .brand-mark { position: relative; width: 54px; height: 54px; flex: 0 0 54px; border-radius: 50%; background: var(--red); }
        .brand-mark::before {
            content: "";
            position: absolute;
            top: 16px;
            left: 13px;
            width: 28px;
            height: 17px;
            background: #fff;
            clip-path: polygon(50% 0, 100% 35%, 50% 70%, 0 35%);
        }
        .brand-mark::after { content: ""; position: absolute; left: 21px; top: 28px; width: 13px; height: 9px; border-bottom: 3px solid #fff; border-radius: 0 0 10px 10px; }
        .nav-links { display: flex; justify-content: center; gap: 36px; font-size: 14px; font-weight: 600; }
        .nav-links a:hover, .text-link:hover { color: var(--red); }
        .nav-actions { display: flex; justify-content: flex-end; align-items: center; gap: 28px; font-size: 14px; font-weight: 600; }
        .admin-link { min-width: 158px; padding: 21px 22px; border-radius: 6px; color: #fff; text-align: center; background: #19345f; }

        .portal-links-bar {
            position: relative;
            overflow: hidden;
            border-bottom: 1px solid #d2e2ea;
            background:
                radial-gradient(circle at 12% 20%, rgba(201, 46, 59, .08), transparent 34%),
                radial-gradient(circle at 88% 0%, rgba(40, 100, 215, .1), transparent 30%),
                linear-gradient(180deg, #f7fcfe 0%, #eef6fb 100%);
        }
        .portal-links-bar::before {
            content: "";
            position: absolute;
            inset: 0;
            background: linear-gradient(90deg, rgba(9, 36, 114, .03) 0%, transparent 18%, transparent 82%, rgba(9, 36, 114, .03) 100%);
            pointer-events: none;
        }
        .portal-links-shell {
            position: relative;
            z-index: 1;
            padding: 22px 0 26px;
        }
        .portal-links-head {
            display: flex;
            flex-wrap: wrap;
            align-items: flex-end;
            justify-content: space-between;
            gap: 12px 20px;
            margin-bottom: 18px;
        }
        .portal-links-kicker {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 8px;
            padding: 6px 12px;
            border-radius: 999px;
            background: rgba(255,255,255,.78);
            border: 1px solid rgba(25, 52, 95, .1);
            color: #19345f;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: .08em;
            text-transform: uppercase;
        }
        .portal-links-kicker::before {
            content: "";
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: #0ca64b;
            box-shadow: 0 0 0 4px rgba(12, 166, 75, .15);
        }
        .portal-links-title {
            margin: 0;
            font: 700 28px/1.2 "Libre Baskerville", Georgia, serif;
            color: #092472;
        }
        .portal-links-sub {
            margin: 6px 0 0;
            color: #5c6469;
            font-size: 15px;
        }
        .portal-links-hint {
            color: #607080;
            font-size: 13px;
            font-weight: 600;
        }
        .portal-links-track {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 14px;
        }
        .portal-link-card {
            display: flex;
            align-items: center;
            gap: 14px;
            min-height: 78px;
            padding: 16px 18px;
            border-radius: 16px;
            border: 1px solid rgba(255,255,255,.9);
            background: rgba(255,255,255,.92);
            box-shadow: 0 10px 24px rgba(25, 52, 95, .08);
            transition: transform .22s ease, box-shadow .22s ease, border-color .22s ease;
        }
        .portal-link-card:hover {
            transform: translateY(-3px);
            border-color: #bfd2ea;
            box-shadow: 0 16px 30px rgba(25, 52, 95, .12);
        }
        .portal-link-icon {
            flex: 0 0 44px;
            width: 44px;
            height: 44px;
            display: grid;
            place-items: center;
            border-radius: 12px;
            background: #eef4ff;
            color: #2864d7;
        }
        .portal-link-card.is-olympiad .portal-link-icon { background: #fff0f1; color: var(--red); }
        .portal-link-card.is-status .portal-link-icon { background: #edf8f1; color: #087a3a; }
        .portal-link-icon svg { width: 22px; height: 22px; fill: none; stroke: currentColor; stroke-width: 2; stroke-linecap: round; stroke-linejoin: round; }
        .portal-link-body { flex: 1; min-width: 0; }
        .portal-link-label {
            display: block;
            font-size: 15px;
            font-weight: 700;
            color: #19345f;
            line-height: 1.35;
        }
        .portal-link-meta {
            display: block;
            margin-top: 3px;
            font-size: 12px;
            font-weight: 600;
            color: #7a8794;
        }
        .portal-link-arrow {
            flex: 0 0 28px;
            width: 28px;
            height: 28px;
            display: grid;
            place-items: center;
            border-radius: 50%;
            background: #f2f6fa;
            color: #19345f;
            transition: background .2s ease, color .2s ease;
        }
        .portal-link-card:hover .portal-link-arrow { background: var(--red); color: #fff; }
        .portal-link-arrow svg { width: 14px; height: 14px; fill: none; stroke: currentColor; stroke-width: 2.2; stroke-linecap: round; stroke-linejoin: round; }

        .hero {
            position: relative;
            min-height: 634px;
            overflow: hidden;
            background:
                linear-gradient(rgba(47, 91, 123, .08) 1px, transparent 1px),
                linear-gradient(90deg, rgba(47, 91, 123, .08) 1px, transparent 1px),
                linear-gradient(112deg, #eff8fa 0%, #d9f2f8 57%, #dbeefa 100%);
            background-size: 42px 42px, 42px 42px, auto;
        }
        .hero-grid { min-height: 634px; display: grid; grid-template-columns: 52% 48%; align-items: center; }
        .hero-copy { padding: 20px 0 30px; }
        .hero-kicker { display: inline-flex; padding: 8px 26px; border: 1px solid transparent; border-radius: 99px; background: linear-gradient(#e9f7fa, #e9f7fa) padding-box, linear-gradient(90deg, #376ed0, #d14b60) border-box; color: #18365e; font-size: 16px; font-weight: 600; }
        .hero h1 { max-width: 700px; margin: 23px 0 28px; font: 700 60px/1.26 "Libre Baskerville", Georgia, serif; }
        .highlight { display: inline-block; padding: 1px 8px 7px; border-radius: 4px; color: #fff; background: var(--red); }
        .hero p { margin: 0 0 28px; color: #5c6469; font-size: 18px; line-height: 1.7; }
        .hero-buttons { display: flex; gap: 14px; }
        .hero-art { position: relative; height: 540px; isolation: isolate; }
        .hero-video-card {
            position: absolute;
            z-index: 5;
            top: 46px;
            left: 28px;
            width: 278px;
        }
        .hero-video {
            width: 100%;
            border: 8px solid rgba(255,255,255,.72);
            border-radius: 24px;
            background: #d7d3d2;
            box-shadow: 0 18px 26px rgba(36, 53, 72, .16);
        }
        .hero-call-controls {
            position: absolute;
            z-index: 7;
            left: 50%;
            bottom: -26px;
            width: 156px;
            height: 46px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            transform: translateX(-50%);
            border-radius: 999px;
            background: rgba(255,255,255,.92);
            box-shadow: 0 14px 22px rgba(30,55,80,.18);
        }
        .call-control {
            width: 32px;
            height: 32px;
            display: grid;
            place-items: center;
            border-radius: 50%;
            background: #2f67d8;
        }
        .call-control.cut { background: #d9342d; }
        .call-control svg { width: 17px; height: 17px; display: block; fill: none; stroke: #fff; stroke-width: 2.2; stroke-linecap: round; stroke-linejoin: round; }
        .call-control.camera svg { fill: #fff; stroke: none; }
        .hero-status {
            position: absolute;
            z-index: 4;
            top: 138px;
            right: 4px;
            width: 252px;
            min-height: 112px;
            padding: 18px 20px;
            border-radius: 16px;
            background: rgba(255,255,255,.92);
            box-shadow: 0 14px 30px rgba(30,55,80,.13);
        }
        .hero-status strong { display: block; margin-bottom: 10px; font-size: 13px; }
        .live-pill { display: inline-flex; align-items: center; gap: 7px; padding: 6px 13px; border-radius: 20px; color: #087a3a; background: #d8f2df; font-size: 11px; }
        .live-pill::before { content: ""; width: 7px; height: 7px; border-radius: 50%; background: #0ca64b; }
        .avatars { display: flex; margin-top: 15px; }
        .avatars img, .avatar-more { width: 32px; height: 32px; margin-right: -8px; border: 2px solid #fff; border-radius: 50%; object-fit: cover; }
        .avatar-more { display: grid; place-items: center; color: #626b72; background: #e4e8ed; font-size: 9px; }
        .hero-shield {
            position: absolute;
            z-index: 6;
            top: 104px;
            right: -20px;
            width: 88px;
            padding: 11px;
            border-radius: 50%;
            background: rgba(255,255,255,.7);
            box-shadow: 0 11px 22px rgba(30, 55, 80, .18);
        }
        .hero-calendar { position: absolute; z-index: 4; bottom: 70px; left: 72px; width: 160px; filter: drop-shadow(0 18px 25px rgba(30, 55, 80, .18)); }
        .hero-dashboard {
            position: absolute;
            z-index: 2;
            right: 0;
            bottom: 24px;
            width: 360px;
            border-radius: 11px;
            background: rgba(255,255,255,.72);
            box-shadow: 0 15px 25px rgba(30,55,80,.18);
        }

        .ticker { overflow: hidden; color: #fff; background: var(--navy); }
        .ticker-track { width: max-content; display: flex; align-items: center; min-height: 64px; animation: ticker 24s linear infinite; }
        .ticker-group { display: flex; align-items: center; }
        .ticker-item { min-width: 290px; display: flex; align-items: center; justify-content: center; gap: 20px; padding: 0 28px; font-size: 16px; white-space: nowrap; }
        .ticker-icon { color: #eb3548; font-size: 25px; font-weight: 700; }
        @keyframes ticker { to { transform: translateX(-50%); } }

        .features { padding: 82px 0 88px; background: #fff; }
        .center-heading { max-width: 820px; margin: 0 auto 44px; text-align: center; }
        .center-heading p { margin: 14px 0 0; color: var(--muted); font-size: 17px; line-height: 1.7; }
        .feature-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 24px; }
        .feature-card {
            min-height: 505px;
            overflow: hidden;
            border: 1px solid #ced8dd;
            border-radius: 12px;
            background:
                linear-gradient(rgba(65, 112, 150, .07) 1px, transparent 1px),
                linear-gradient(90deg, rgba(65, 112, 150, .07) 1px, transparent 1px),
                linear-gradient(#fff 39%, #dff6fb 100%);
            background-size: 40px 40px, 40px 40px, auto;
        }
        .feature-body { padding: 48px 38px 0; }
        .feature-icon { height: 40px; margin-bottom: 18px; color: #3474ed; font-size: 39px; line-height: 1; }
        .feature-card h3 { margin: 0 0 13px; font: 700 24px/1.35 "Libre Baskerville", Georgia, serif; }
        .feature-card p { margin: 0; color: #687075; font-size: 17px; line-height: 1.75; }
        .feature-card > img { width: 100%; height: 275px; margin-top: 15px; object-fit: contain; object-position: center bottom; }
        .analytics-card {
            position: relative;
            min-height: 376px;
            display: grid;
            grid-template-columns: 58% 42%;
            margin-top: 25px;
            overflow: hidden;
            border: 1px solid #ccd8df;
            border-radius: 10px;
            background: linear-gradient(105deg, #f8fcfd 0%, #e5f7fb 64%, #b8eef7 100%);
        }
        .analytics-copy { position: relative; z-index: 3; padding: 70px 38px; }
        .analytics-copy h3 { margin: 17px 0 13px; font: 700 25px/1.4 "Libre Baskerville", Georgia, serif; }
        .analytics-copy p { max-width: 680px; margin: 0 0 27px; color: #667076; font-size: 17px; line-height: 1.75; }
        .analytics-visual { position: relative; min-height: 376px; background: url("{{ asset('images/welcome/image20_70_1267.jpg') }}") center/cover no-repeat; }
        .meeting-grid { position: absolute; top: 47px; right: 47px; width: 355px; display: grid; grid-template-columns: 2fr 1fr; overflow: hidden; border: 6px solid #fff; border-radius: 24px; box-shadow: 0 18px 34px rgba(9,36,114,.18); }
        .meeting-grid img { width: 100%; height: 102px; object-fit: cover; }
        .meeting-grid img:first-child { height: 306px; grid-row: span 3; }
        .mini-chart { position: absolute; z-index: 4; left: -82px; bottom: 52px; width: 205px; padding: 14px; border: 1px solid #3a77ed; border-radius: 12px; background: #fff; box-shadow: 0 12px 22px rgba(20,50,90,.12); }
        .mini-chart strong { font-size: 10px; }
        .chart-line { height: 70px; margin-top: 11px; background: url("{{ asset('images/welcome/image7_70_1267.png') }}") center/cover no-repeat; }

        .about { padding: 80px 0 88px; background: var(--pale); }
        .about-heading { max-width: 990px; margin-bottom: 50px; }
        .about-grid { display: grid; grid-template-columns: 52% 48%; align-items: center; gap: 55px; }
        .about-art { position: relative; height: 465px; }
        .about-shape { position: absolute; top: 45px; left: 5px; width: 520px; height: 340px; border-radius: 30px; transform: skew(-8deg); background: linear-gradient(110deg, #03c9d3, #078ada 47%, #07106e 48%); }
        .about-art img { position: absolute; z-index: 2; top: 0; left: 83px; width: 415px; filter: drop-shadow(0 20px 25px rgba(11, 33, 80, .2)); }
        .about-copy { position: relative; padding-top: 38px; }
        .about-word { position: absolute; top: -72px; left: 0; color: rgba(40,100,215,.08); font-size: 120px; font-weight: 700; line-height: 1; white-space: nowrap; }
        .about-copy h3 { margin: 0 0 25px; color: #2864d7; font-size: 21px; }
        .about-copy p { margin: 0 0 17px; color: #5d656a; font-size: 17px; line-height: 1.75; }
        .stats { display: grid; grid-template-columns: repeat(3, 1fr); margin-top: 30px; padding-top: 27px; border-top: 1px solid #cfd8db; }
        .stat strong { display: block; font: 700 39px/1.1 "Libre Baskerville", Georgia, serif; }
        .stat span { display: block; margin-top: 10px; color: #545b60; font-size: 13px; text-transform: uppercase; }

        .workflow { padding: 75px 0 105px; color: #fff; background: var(--navy); }
        .workflow .center-heading { max-width: 900px; margin-bottom: 72px; }
        .workflow .center-heading p { color: #94a5d1; }
        .timeline { position: relative; }
        .timeline::before { content: ""; position: absolute; top: 15px; bottom: 15px; left: 50%; border-left: 2px dashed rgba(113,151,235,.45); }
        .step { position: relative; min-height: 410px; display: grid; grid-template-columns: 1fr 1fr; gap: 120px; align-items: center; }
        .step-dot { position: absolute; z-index: 4; left: 50%; top: 50%; width: 28px; height: 28px; transform: translate(-50%,-50%); border: 3px solid #4f78d0; border-radius: 50%; background: var(--navy); }
        .step-dot::after { content: ""; position: absolute; inset: 5px; border-radius: 50%; background: #4e78d4; }
        .step-copy { max-width: 470px; }
        .step:nth-child(odd) .step-copy { grid-column: 2; }
        .step:nth-child(even) .step-copy { grid-column: 1; grid-row: 1; margin-left: auto; text-align: right; }
        .step:nth-child(even) .mock-frame { grid-column: 2; }
        .step-label { display: inline-flex; padding: 8px 22px; border: 1px solid #04184f; border-radius: 99px; background: #082169; font-size: 14px; }
        .step-copy h3 { margin: 25px 0 13px; font: 700 29px/1.4 "Libre Baskerville", Georgia, serif; }
        .step-copy p { margin: 0; color: #93a5cf; font-size: 17px; line-height: 1.75; }
        .mock-frame { position: relative; height: 300px; overflow: hidden; border-radius: 20px; background: #031650; box-shadow: 12px 8px 0 #1260e7, 0 0 35px rgba(32,93,232,.25); }
        .mock-screen { position: absolute; top: 50px; left: 72px; width: 440px; min-height: 270px; padding: 24px; border-radius: 13px 13px 0 0; color: #132135; background: #fff; font-size: 10px; }
        .mock-screen h4 { margin: 0 0 7px; text-align: center; font-size: 17px; }
        .mock-screen .muted { color: #7a8189; text-align: center; }
        .mock-tabs { width: max-content; display: flex; gap: 3px; margin: 12px auto 20px; padding: 3px; border-radius: 8px; background: #edf0f4; }
        .mock-tabs b, .mock-tabs span { padding: 7px 14px; border-radius: 6px; }
        .mock-tabs b { background: #fff; }
        .fake-label { display: block; margin: 9px 0 5px; font-weight: 700; }
        .fake-input { height: 28px; border: 1px solid #d7dde3; border-radius: 6px; background: #fafbfc; }
        .screen-title { display: flex; align-items: center; gap: 8px; margin-bottom: 20px; padding-bottom: 13px; border-bottom: 1px solid #e6e8eb; font-size: 13px; font-weight: 700; }
        .question-box { margin-top: 15px; padding: 18px; border: 1px solid #e4e7eb; border-radius: 8px; }
        .field-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-top: 16px; }
        .mock-table { width: 100%; border-collapse: collapse; }
        .mock-table th, .mock-table td { padding: 9px 5px; border-bottom: 1px solid #e3e7eb; text-align: left; }
        .table-tabs { display: flex; gap: 16px; margin: 8px 0 18px; }
        .table-tabs b { padding: 6px 12px; border-radius: 15px; color: #fff; background: #5544d5; }
        .student-search { display: grid; grid-template-columns: 1.5fr 1fr auto; gap: 8px; margin-bottom: 14px; }
        .student-search span { padding: 8px; border: 1px solid #d9dee4; border-radius: 5px; color: #777; }

        .screenshots { padding: 82px 0 90px; text-align: center; background: #f5fbfd; }
        .screen-stage { position: relative; height: 465px; margin-top: 45px; }
        .screen-stage img { position: absolute; top: 72px; width: 430px; border: 2px solid #2e67d7; border-radius: 17px; box-shadow: 0 18px 34px rgba(25,65,120,.18); }
        .screen-stage .s1 { left: 0; transform: scale(.82); opacity: .82; }
        .screen-stage .s2 { left: 190px; transform: scale(.92); }
        .screen-stage .s3 { z-index: 4; top: 20px; left: 50%; width: 610px; transform: translateX(-50%); }
        .screen-stage .s4 { right: 190px; transform: scale(.92); }
        .screen-stage .s5 { right: 0; transform: scale(.82); opacity: .82; }
        .screen-caption { position: absolute; bottom: 4px; left: 0; right: 0; font-size: 22px; font-weight: 700; }

        .testimonials { padding: 80px 0 72px; background: #eaf5fa; }
        .testimonial-heading { max-width: 1040px; margin-bottom: 70px; }
        .quote-card { position: relative; width: calc(100% - 120px); min-height: 300px; margin-left: 120px; padding: 48px 80px 42px; border-radius: 20px; background: #fff; box-shadow: 0 22px 38px rgba(40,83,132,.12); }
        .quote-mark { position: absolute; left: -120px; top: 15px; color: transparent; font: 700 190px/1 Georgia, serif; -webkit-text-stroke: 6px #2864c8; }
        .quote-card blockquote { margin: 0 0 35px; font-size: 27px; font-style: italic; line-height: 1.75; }
        .quote-author { display: flex; align-items: center; gap: 16px; }
        .quote-author img { width: 64px; height: 64px; border-radius: 50%; object-fit: cover; }
        .quote-author strong { display: block; font: 700 20px/1.3 "Libre Baskerville", Georgia, serif; }
        .quote-author span { display: block; margin-top: 6px; color: #60666b; }
        .slider-lines { display: flex; justify-content: flex-end; gap: 14px; margin-top: 28px; }
        .slider-lines span { width: 56px; height: 4px; border-radius: 5px; background: #fff; }
        .slider-lines span:first-child { background: var(--red); }

        .faq { padding: 78px 0 92px; background: #fff; }
        .faq-list { max-width: 850px; margin: 42px auto 0; }
        details { margin-bottom: 20px; border: 1px solid #cfd5d8; border-radius: 12px; background: #fff; box-shadow: 0 10px 22px rgba(34,58,79,.08); }
        details[open] { border-color: #2e68df; }
        summary { position: relative; padding: 27px 64px 27px 24px; list-style: none; cursor: pointer; font: 700 21px/1.45 "Libre Baskerville", Georgia, serif; }
        summary::-webkit-details-marker { display: none; }
        summary::after { content: "+"; position: absolute; top: 20px; right: 28px; font: 400 30px/1 Inter, sans-serif; }
        details[open] summary::after { content: "−"; color: #2864d7; }
        .answer { padding: 0 70px 24px 24px; color: #60666b; font-size: 16px; line-height: 1.7; }

        .cta {
            overflow: hidden;
            background:
                repeating-linear-gradient(45deg, transparent 0 65px, rgba(36,101,173,.08) 65px 70px),
                linear-gradient(90deg, #f6fbfd 0%, #d9f2f7 100%);
        }
        .cta-grid { min-height: 480px; display: grid; grid-template-columns: 43% 57%; align-items: center; gap: 55px; }
        .cta-art { position: relative; height: 390px; }
        .cta-photo { position: absolute; top: 31px; left: 60px; width: 342px; overflow: hidden; border: 10px solid #fff; border-radius: 24px; box-shadow: 0 18px 30px rgba(35,70,95,.18); }
        .cta-shield { position: absolute; z-index: 3; top: 55px; right: 55px; width: 72px; }
        .cta-status { position: absolute; z-index: 4; left: 0; bottom: 25px; width: 210px; padding: 18px; border-radius: 15px; background: #fff; box-shadow: 0 15px 28px rgba(35,70,95,.15); }
        .cta-status strong { display: block; margin-bottom: 10px; }
        .cta-copy h2 { margin-bottom: 20px; }
        .cta-copy p { margin: 0 0 26px; }
        .cta-buttons { display: flex; gap: 14px; }

        footer { color: #fff; background: var(--navy); }
        .footer-grid { min-height: 375px; display: grid; grid-template-columns: 1.45fr .75fr 1fr 1.25fr; gap: 64px; padding-top: 78px; }
        .footer-brand .brand { font-size: 33px; }
        .footer-brand p, .footer-col a, .footer-col p, .newsletter input { color: #93a4ce; font-size: 15px; line-height: 1.8; }
        .footer-col h3 { margin: 8px 0 25px; font: 700 19px/1.4 "Libre Baskerville", Georgia, serif; }
        .footer-col a { display: block; margin-bottom: 13px; }
        .newsletter { display: flex; align-items: center; border-bottom: 1px solid rgba(147,164,206,.35); }
        .newsletter input { width: 100%; padding: 12px 0; border: 0; outline: 0; color: #fff; background: transparent; }
        .socials { display: flex; gap: 27px; margin-top: 28px; font-size: 28px; font-weight: 700; }
        .footer-bottom { min-height: 67px; display: flex; align-items: center; justify-content: space-between; border-top: 1px solid rgba(147,164,206,.22); color: #93a4ce; font-size: 13px; }
        .footer-policy { display: flex; gap: 36px; text-decoration: underline; }

        @media (max-width: 1050px) {
            .nav { grid-template-columns: auto 1fr; }
            .nav-links { display: none; }
            .hero-grid, .about-grid, .cta-grid { grid-template-columns: 1fr; }
            .hero { padding-top: 35px; }
            .hero-art { height: 520px; }
            .feature-grid { grid-template-columns: 1fr; }
            .analytics-card { grid-template-columns: 1fr; }
            .analytics-visual { min-height: 390px; }
            .about-art { order: 2; }
            .timeline::before, .step-dot { display: none; }
            .step { grid-template-columns: 1fr; gap: 28px; margin-bottom: 70px; }
            .step-copy, .step:nth-child(odd) .step-copy, .step:nth-child(even) .step-copy, .step:nth-child(even) .mock-frame { grid-column: 1; grid-row: auto; max-width: none; margin: 0; text-align: left; }
            .footer-grid { grid-template-columns: 1fr 1fr; }
            .portal-links-track { grid-template-columns: 1fr 1fr; }
        }

        @media (max-width: 700px) {
            .shell { width: min(100% - 30px, 1296px); }
            .site-header { height: auto; padding: 15px 0; }
            .nav { grid-template-columns: 1fr; text-align: center; gap: 15px; justify-items: center; }
            .brand { font-size: 23px; margin: 0 auto; }
            .brand-mark { width: 44px; height: 44px; flex-basis: 44px; }
            .brand-mark::before { left: 10px; top: 13px; width: 24px; }
            .brand-mark::after { left: 17px; top: 24px; }
            .nav-actions { justify-content: center; width: 100%; }
            .nav-actions .text-link { display: none; }
            .admin-link { min-width: auto; padding: 14px 15px; width: 100%; }
            .hero h1 { font-size: 36px; }
            .section-title { font-size: 28px; }
            .hero-buttons, .cta-buttons { flex-direction: column; align-items: stretch; }
            .hero-art { height: auto; transform: none; width: 100%; display: flex; flex-direction: column; align-items: center; gap: 20px; margin-top: 30px; overflow: hidden; }
            .hero-video-card, .hero-status, .hero-shield, .hero-calendar, .hero-dashboard { position: relative; inset: auto; transform: none; width: 100%; max-width: 320px; box-shadow: none; filter: none; }
            .hero-calendar, .hero-shield { display: none; }
            .feature-body { padding: 36px 25px 0; }
            .analytics-copy { padding: 45px 25px; }
            .meeting-grid { position: relative; inset: auto; width: 100%; margin-top: 20px; }
            .mini-chart { left: 10px; }
            .about-heading { margin-bottom: 20px; }
            .about-art { height: auto; transform: none; width: 100%; text-align: center; display: flex; justify-content: center; }
            .about-shape, .about-word { display: none; }
            .about-art img { position: relative; inset: auto; max-width: 100%; filter: none; height: auto; }
            .stats { grid-template-columns: 1fr; gap: 20px; }
            .stat strong { font-size: 32px; }
            .stat span { font-size: 12px; }
            .mock-frame { height: auto; padding-bottom: 20px; }
            .mock-screen { position: relative; inset: auto; width: 90%; max-width: 340px; transform: none; margin: 20px auto 0; }
            .screen-stage { height: auto; display: flex; justify-content: center; margin-top: 20px; }
            .screen-stage img:not(.s3) { display: none; }
            .screen-stage .s3 { position: relative; inset: auto; width: 100%; transform: none; }
            .quote-card { width: 100%; margin-left: 0; padding: 38px 24px; }
            .quote-mark { display: none; }
            .quote-card blockquote { font-size: 21px; }
            .cta-grid { padding: 50px 0; }
            .cta-art { height: auto; transform: none; width: 100%; display: flex; flex-direction: column; align-items: center; gap: 20px; }
            .cta-photo, .cta-status { position: relative; inset: auto; max-width: 320px; }
            .cta-shield { display: none; }
            .footer-grid { grid-template-columns: 1fr; gap: 28px; padding-bottom: 45px; }
            .footer-bottom { align-items: flex-start; flex-direction: column; gap: 14px; padding: 20px 0; }
            .portal-links-title { font-size: 22px; }
            .portal-links-track {
                display: flex;
                overflow-x: auto;
                gap: 12px;
                padding-bottom: 4px;
                scroll-snap-type: x mandatory;
                -webkit-overflow-scrolling: touch;
            }
            .portal-link-card { min-width: min(82vw, 300px); scroll-snap-align: start; }
        }

        @media (prefers-reduced-motion: reduce) {
            html { scroll-behavior: auto; }
            .ticker-track { animation: none; }
            .smooth-reveal,
            .smooth-reveal.is-visible {
                opacity: 1;
                translate: none;
                transition: none;
            }
        }
    </style>
</head>
<body>
    @php
        $studentLoggedIn = $studentLoggedIn ?? false;
        $adminLoggedIn = $adminLoggedIn ?? false;
        $superadminLoggedIn = $superadminLoggedIn ?? false;
        $portalSectionTitle = $portalSectionTitle ?? 'Olympiad & Student Portal';
        $portalLinks = $portalLinks ?? [];
        $studentPortalUrl = $studentLoggedIn ? route('student.dashboard') : route('student.login');
        $studentPortalLabel = $studentLoggedIn ? 'Student Dashboard' : 'Student Login';
        $studentCtaLabel = $studentLoggedIn ? 'Go to Dashboard' : 'Start Your Free Trial';
        $demoUrl = route('request.demo');
    @endphp
    <header class="site-header">
        <div class="shell nav">
            <a class="brand" href="{{ route('welcome') }}" aria-label="VidyaSetu home"><span class="brand-mark" aria-hidden="true"></span><span>VidyaSetu</span></a>
            <nav class="nav-links" aria-label="Primary navigation">
                <a href="#features">Features</a>
                <a href="#workflow">How it Works</a>
                <a href="#about">Why VidyaSetu</a>
                <a href="#faq">FAQ</a>
                <a href="#contact">Contact</a>
                <a href="{{ route('documentation.index') }}">Docs</a>
                <a href="{{ route('e-leaning') }}">E-Learning</a>
            </nav>
            <div class="nav-actions">
                <a class="text-link" href="{{ $studentPortalUrl }}">{{ $studentPortalLabel }}</a>

                @if ($superadminLoggedIn)
                    <a class="admin-link" href="{{ route('superadmin.dashboard') }}">Super Admin Dashboard</a>
                @elseif ($adminLoggedIn)
                    <a class="admin-link" href="{{ route('admin.dashboard') }}">Admin Dashboard</a>
                @else
                    <a class="admin-link" href="{{ route('admin.login') }}">Admin Login</a>
                @endif
            </div>
        </div>
    </header>

    @if(!empty($portalLinks))
    <section class="portal-links-bar" aria-label="{{ $portalSectionTitle }}">
        <div class="shell portal-links-shell">
            <div class="portal-links-head">
                <div>
                    <span class="portal-links-kicker">Student Access</span>
                    <h2 class="portal-links-title">{{ $portalSectionTitle }}</h2>
                    <p class="portal-links-sub">Register for olympiads or track your application status.</p>
                </div>
                <p class="portal-links-hint">{{ count($portalLinks) }} quick link{{ count($portalLinks) === 1 ? '' : 's' }} available</p>
            </div>
            <div class="portal-links-track">
                @foreach($portalLinks as $link)
                    @php
                        $type = $link['type'] ?? 'custom';
                        $meta = match($type) {
                            'olympiad' => 'Olympiad Registration',
                            'status' => 'Check Application Status',
                            default => 'Quick Link',
                        };
                    @endphp
                    <a href="{{ $link['url'] }}"
                       class="portal-link-card {{ $type === 'olympiad' ? 'is-olympiad' : '' }} {{ $type === 'status' ? 'is-status' : '' }}"
                       @if(str_starts_with($link['url'], 'http')) target="_blank" rel="noopener" @endif>
                        <span class="portal-link-icon" aria-hidden="true">
                            @if($type === 'olympiad')
                                <svg viewBox="0 0 24 24"><path d="M8 21h8"/><path d="M12 17v4"/><path d="M7 4h10l1 7H6L7 4Z"/><path d="M6 11h12v2a6 6 0 0 1-12 0v-2Z"/></svg>
                            @elseif($type === 'status')
                                <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                            @else
                                <svg viewBox="0 0 24 24"><path d="M10 13a5 5 0 0 1 7.07 0l1.41 1.41a5 5 0 0 1-7.07 7.07l-1.77-1.77"/><path d="M14 11a5 5 0 0 1-7.07 0L5.52 9.59a5 5 0 0 1 7.07-7.07l1.77 1.77"/></svg>
                            @endif
                        </span>
                        <span class="portal-link-body">
                            <span class="portal-link-label">{{ $link['label'] }}</span>
                            <span class="portal-link-meta">{{ $meta }}</span>
                        </span>
                        <span class="portal-link-arrow" aria-hidden="true">
                            <svg viewBox="0 0 24 24"><path d="M5 12h14"/><path d="m13 6 6 6-6 6"/></svg>
                        </span>
                    </a>
                @endforeach
            </div>
        </div>
    </section>
    @endif

    <main>
        <section class="hero">
            <div class="shell hero-grid">
                <div class="hero-copy">
                    <span class="hero-kicker">Next Generation Assessment Solution</span>
                    <h1>The New Standard<br>in <span class="highlight">Digital</span> Assessments</h1>
                    <p>Empower your institution with secure exams, live proctoring, and analytics.</p>
                    <div class="hero-buttons">
                        <a class="btn btn-red" href="{{ $studentPortalUrl }}">{{ $studentCtaLabel }}</a>
                        <a class="btn btn-navy" href="{{ $demoUrl }}">Book Consultation</a>
                    </div>
                </div>
                <div class="hero-art" aria-label="VidyaSetu examination dashboard preview">
                    <div class="hero-video-card">
                        <img class="hero-video" src="{{ asset('images/welcome/image1_70_1267.png') }}" alt="Live online exam proctoring">
                        <div class="hero-call-controls" aria-hidden="true">
                            <span class="call-control mic">
                                <svg viewBox="0 0 24 24"><path d="M12 14a4 4 0 0 0 4-4V6a4 4 0 0 0-8 0v4a4 4 0 0 0 4 4Z"/><path d="M19 10a7 7 0 0 1-14 0"/><path d="M12 17v4"/><path d="M9 21h6"/></svg>
                            </span>
                            <span class="call-control cut">
                                <svg viewBox="0 0 24 24"><path d="M5 15c4.6-4 9.4-4 14 0"/><path d="M7.5 13.2 5.3 16a1.8 1.8 0 0 0 .2 2.5l1.4 1.1a1.8 1.8 0 0 0 2.5-.3l1.3-1.7"/><path d="m16.5 13.2 2.2 2.8a1.8 1.8 0 0 1-.2 2.5l-1.4 1.1a1.8 1.8 0 0 1-2.5-.3l-1.3-1.7"/></svg>
                            </span>
                            <span class="call-control camera">
                                <svg viewBox="0 0 24 24"><path d="M3 7.5A2.5 2.5 0 0 1 5.5 5h8A2.5 2.5 0 0 1 16 7.5v9a2.5 2.5 0 0 1-2.5 2.5h-8A2.5 2.5 0 0 1 3 16.5v-9Z"/><path d="m16 10 5-3v10l-5-3v-4Z"/></svg>
                            </span>
                        </div>
                    </div>
                    <div class="hero-status">
                        <strong>Exam Status</strong>
                        <span class="live-pill">Ongoing</span>
                        <div class="avatars">
                            <img src="{{ asset('images/welcome/image9_70_1267.png') }}" alt="">
                            <img src="{{ asset('images/welcome/image10_70_1267.jpg') }}" alt="">
                            <img src="{{ asset('images/welcome/image11_70_1267.jpg') }}" alt="">
                            <span class="avatar-more">+120</span>
                        </div>
                    </div>
                    <img class="hero-shield" src="{{ asset('images/welcome/image12_70_1267.png') }}" alt="">
                    <img class="hero-calendar" src="{{ asset('images/welcome/image13_70_1267.png') }}" alt="Upcoming exam calendar">
                    <img class="hero-dashboard" src="{{ asset('images/welcome/image3_70_1267.png') }}" alt="VidyaSetu analytics dashboard">
                </div>
            </div>
        </section>

        <div class="ticker" aria-label="Platform advantages">
            <div class="ticker-track">
                @for ($group = 0; $group < 2; $group++)
                    <div class="ticker-group" aria-hidden="{{ $group ? 'true' : 'false' }}">
                        <div class="ticker-item"><span class="ticker-icon">⌘</span>SCALABLE INFRASTRUCTURE</div>
                        <div class="ticker-item"><span class="ticker-icon">♧</span>24/7 SUPPORT</div>
                        <div class="ticker-item"><span class="ticker-icon">♢</span>UNMATCHED SECURITY</div>
                        <div class="ticker-item"><span class="ticker-icon">⌘</span>SCALABLE INFRASTRUCTURE</div>
                        <div class="ticker-item"><span class="ticker-icon">♧</span>24/7 SUPPORT</div>
                        <div class="ticker-item"><span class="ticker-icon">♢</span>UNMATCHED SECURITY</div>
                    </div>
                @endfor
            </div>
        </div>

        <section class="features" id="features">
            <div class="shell">
                <div class="center-heading">
                    <h2 class="section-title">Comprehensive Tools for Smarter<br>Examinations</h2>
                    <p>A complete solution for secure exam creation, automated evaluation, and performance insights.</p>
                </div>
                <div class="feature-grid">
                    <article class="feature-card">
                        <div class="feature-body">
                            <div class="feature-icon">↻</div>
                            <h3>AI-Powered Proctoring</h3>
                            <p>Real-time webcam, mic &amp; screen supervision with smart alerts.</p>
                        </div>
                        <img src="{{ asset('images/welcome/image17_70_1267.png') }}" alt="AI-powered exam proctoring interface">
                    </article>
                    <article class="feature-card">
                        <div class="feature-body">
                            <div class="feature-icon">◔</div>
                            <h3>Instant Results</h3>
                            <p>Organize &amp; tag questions. Import/export and randomization made simple.</p>
                        </div>
                        <img src="{{ asset('images/welcome/image18_70_1267.png') }}" alt="Assessment completed with instant results">
                    </article>
                    <article class="feature-card">
                        <div class="feature-body">
                            <div class="feature-icon">?</div>
                            <h3>Powerful Question Bank</h3>
                            <p>Auto-scoring and instant analytics. Fast, actionable feedback.</p>
                        </div>
                        <img src="{{ asset('images/welcome/image19_70_1267.png') }}" alt="Question bank and practice interface">
                    </article>
                </div>

                <article class="analytics-card">
                    <div class="analytics-copy">
                        <div class="feature-icon">⌛</div>
                        <h3>Real-Time Assessment Analytics &amp; Reporting</h3>
                        <p>Track exam activity, monitor candidate performance, and generate actionable reports through a centralized analytics dashboard.</p>
                        <a class="btn btn-red" href="{{ $studentPortalUrl }}">{{ $studentLoggedIn ? 'Student Dashboard' : 'Sign Up With Google' }}</a>
                    </div>
                    <div class="analytics-visual">
                        <div class="meeting-grid">
                            <img src="{{ asset('images/welcome/image21_70_1267.jpg') }}" alt="Online instructor">
                            <img src="{{ asset('images/welcome/image22_70_1267.jpg') }}" alt="Online student">
                            <img src="{{ asset('images/welcome/image23_70_1267.jpg') }}" alt="Online student">
                            <img src="{{ asset('images/welcome/image24_70_1267.jpg') }}" alt="Online student">
                        </div>
                        <div class="mini-chart"><strong>Live Activity</strong><div class="chart-line"></div></div>
                    </div>
                </article>
            </div>
        </section>

        <section class="about" id="about">
            <div class="shell">
                <h2 class="section-title about-heading">Redefining and Transforming the Future<br>of Online Assessments</h2>
                <div class="about-grid">
                    <div class="about-art">
                        <span class="about-shape" aria-hidden="true"></span>
                        <img src="{{ asset('images/welcome/image15_70_1267.png') }}" alt="VidyaSetu assessment performance analytics">
                    </div>
                    <div class="about-copy">
                        <span class="about-word" aria-hidden="true">ABOUT US</span>
                        <h3>Built For Secure Assessments In The Digital Age</h3>
                        <p>We empower institutions with a comprehensive examination platform that combines AI-powered proctoring, secure exam delivery, automated evaluation, and real-time analytics.</p>
                        <p>Designed for reliability and ease of use, our platform enables fair, efficient, and data-driven assessments at any scale.</p>
                        <div class="stats">
                            <div class="stat"><strong>100k+</strong><span>Active Students</span></div>
                            <div class="stat"><strong>500+</strong><span>Institutions</span></div>
                            <div class="stat"><strong>1M+</strong><span>Exams Taken</span></div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="workflow" id="workflow">
            <div class="shell">
                <div class="center-heading">
                    <h2 class="section-title">Transforming Assessments Through<br>Intelligent Automation</h2>
                    <p>A seamless workflow for secure exam creation, delivery, evaluation, and performance tracking.</p>
                </div>
                <div class="timeline">
                    <article class="step">
                        <div class="mock-frame">
                            <div class="mock-screen">
                                <h4>Admin Login</h4><div class="muted">Sign in using Password or OTP</div>
                                <div class="mock-tabs"><b>Password</b><span>OTP</span></div>
                                <span class="fake-label">Email</span><div class="fake-input"></div>
                                <span class="fake-label">Password</span><div class="fake-input"></div>
                            </div>
                        </div>
                        <span class="step-dot"></span>
                        <div class="step-copy"><span class="step-label">Step 1</span><h3>Get Started in Minutes</h3><p>Set up your institution, users, classes, and assessment policies through one focused administration panel.</p></div>
                    </article>
                    <article class="step">
                        <div class="mock-frame">
                            <div class="mock-screen">
                                <div class="screen-title">☰ <span>ADMIN PANEL<br>Add Question</span></div>
                                <div class="question-box"><strong>Create New Question</strong><p>Fill in the details below to add a new question.</p><div class="field-grid"><div><span class="fake-label">Class *</span><div class="fake-input"></div></div><div><span class="fake-label">Subject *</span><div class="fake-input"></div></div></div></div>
                            </div>
                        </div>
                        <span class="step-dot"></span>
                        <div class="step-copy"><span class="step-label">Step 2</span><h3>Design Assessments with Ease</h3><p>Create, organize, import, and randomize questions with flexible controls for every subject and class.</p></div>
                    </article>
                    <article class="step">
                        <div class="mock-frame">
                            <div class="mock-screen">
                                <h4 style="text-align:left">Exams</h4>
                                <div class="table-tabs"><b>All</b><span>Live</span><span>Upcoming</span><span>Closed</span></div>
                                <table class="mock-table"><tr><th>#</th><th>EXAM</th><th>CLASS / SUBJECT</th><th>SCHEDULE</th><th>MARKS</th></tr><tr><td>1</td><td>Mid term</td><td>Class 8<br>Math</td><td>12 May 2026</td><td>46</td></tr><tr><td>2</td><td>Mid term</td><td>Class 8<br>Math</td><td>Upcoming</td><td>46</td></tr><tr><td>3</td><td>Mid term</td><td>Class 8<br>Math</td><td>Closed</td><td>46</td></tr></table>
                            </div>
                        </div>
                        <span class="step-dot"></span>
                        <div class="step-copy"><span class="step-label">Step 3</span><h3>Conduct Exams with Confidence</h3><p>Deliver secure examinations with live supervision, browser controls, scheduling, and smart alerts.</p></div>
                    </article>
                    <article class="step">
                        <div class="mock-frame">
                            <div class="mock-screen">
                                <div class="screen-title">Students List <span style="color:#2864d7">13 Students</span></div>
                                <div class="student-search"><span>Search student</span><span>All Classes</span><span>Apply</span></div>
                                <table class="mock-table"><tr><th>Name</th><th>Admission No</th></tr><tr><td>● &nbsp; rahul<br><small>rahul@gmail.com</small></td><td>001-ADM013</td></tr><tr><td>● &nbsp; Noah Harris</td><td>001-ADM011</td></tr><tr><td>● &nbsp; Isabella Clark</td><td>001-ADM012</td></tr></table>
                            </div>
                        </div>
                        <span class="step-dot"></span>
                        <div class="step-copy"><span class="step-label">Step 4</span><h3>Generate Actionable Insights</h3><p>Review outcomes, identify learning gaps, and export performance reports for students and institutions.</p></div>
                    </article>
                </div>
            </div>
        </section>

        <section class="screenshots">
            <div class="shell">
                <div class="center-heading">
                    <h2 class="section-title">VidyaSetu Screenshot</h2>
                    <p>A complete solution for secure exam creation, automated evaluation, and performance.</p>
                </div>
                <div class="screen-stage">
                    <img class="s1" src="{{ asset('images/welcome/image25_70_1267.jpg') }}" alt="VidyaSetu live monitoring screen">
                    <img class="s2" src="{{ asset('images/welcome/image15_70_1267.png') }}" alt="VidyaSetu reports screen">
                    <img class="s3" src="{{ asset('images/welcome/image3_70_1267.png') }}" alt="VidyaSetu home dashboard">
                    <img class="s4" src="{{ asset('images/welcome/image17_70_1267.png') }}" alt="VidyaSetu proctoring screen">
                    <img class="s5" src="{{ asset('images/welcome/image19_70_1267.png') }}" alt="VidyaSetu question screen">
                    <div class="screen-caption">Home Page</div>
                </div>
            </div>
        </section>

        <section class="testimonials">
            <div class="shell">
                <h2 class="section-title testimonial-heading">The Impact of VidyaSetu Through the Voices<br>of Our Valued Partners</h2>
                <div class="quote-card">
                    <span class="quote-mark" aria-hidden="true">“</span>
                    <blockquote>The analytics dashboard helps us identify student learning gaps immediately. Highly recommended.</blockquote>
                    <div class="quote-author">
                        <img src="{{ asset('images/welcome/image5_70_1267.jpg') }}" alt="Dr. A. Patel">
                        <div><strong>Dr. A. Patel</strong><span>Principal, City College</span></div>
                    </div>
                </div>
                <div class="slider-lines" aria-hidden="true"><span></span><span></span><span></span></div>
            </div>
        </section>

        <section class="faq" id="faq">
            <div class="shell">
                <div class="center-heading">
                    <h2 class="section-title">Frequently Asked Question</h2>
                    <p>Everything you need to know about VidyaSetu. Need help? Contact our team.</p>
                </div>
                <div class="faq-list">
                    <details><summary>Is VidyaSetu secure for high-stakes exams?</summary><div class="answer">Yes, we use AI-based proctoring, browser lockdown mechanisms, and IP tracking to ensure integrity.</div></details>
                    <details open><summary>Is VidyaSetu secure for high-stakes exams?</summary><div class="answer">Yes, we use AI-based proctoring, browser lockdown mechanisms, and IP tracking to ensure integrity.</div></details>
                    <details><summary>Is VidyaSetu secure for high-stakes exams?</summary><div class="answer">Yes, VidyaSetu provides secure exam delivery, automated evaluation, and detailed reports for institutions.</div></details>
                    <details><summary>Is VidyaSetu secure for high-stakes exams?</summary><div class="answer">The platform supports multiple classes, departments, campuses, administrators, and concurrent sessions.</div></details>
                    <details><summary>Is VidyaSetu secure for high-stakes exams?</summary><div class="answer">Our team can help configure your institution, users, examination policies, and reporting workflow.</div></details>
                </div>
            </div>
        </section>

        <section class="cta">
            <div class="shell cta-grid">
                <div class="cta-art">
                    <div class="cta-photo"><img src="{{ asset('images/welcome/image1_70_1267.png') }}" alt="Student attending a secure online assessment"></div>
                    <img class="cta-shield" src="{{ asset('images/welcome/image12_70_1267.png') }}" alt="">
                    <div class="cta-status"><strong>Exam Status</strong><span class="live-pill">Ongoing</span><div class="avatars"><img src="{{ asset('images/welcome/image9_70_1267.png') }}" alt=""><img src="{{ asset('images/welcome/image10_70_1267.jpg') }}" alt=""><img src="{{ asset('images/welcome/image11_70_1267.jpg') }}" alt=""><span class="avatar-more">+120</span></div></div>
                </div>
                <div class="cta-copy">
                    <h2 class="section-title">Ready to Simplify Assessments?</h2>
                    <p class="section-copy">Empower your institution with AI-powered proctoring, seamless exam management, and real-time analytics that simplify assessments and drive better outcomes.</p>
                    <div class="cta-buttons"><a class="btn btn-red" href="{{ $studentPortalUrl }}">{{ $studentCtaLabel }}</a><a class="btn btn-navy" href="{{ $demoUrl }}">Book Consultation</a></div>
                </div>
            </div>
        </section>
    </main>

    <footer id="contact">
        <div class="shell footer-grid">
            <div class="footer-brand">
                <a class="brand" href="{{ route('welcome') }}"><span class="brand-mark" aria-hidden="true"></span><span>VidyaSetu</span></a>
                <p>Empowering institutions with secure, intelligent, and scalable examination solutions.</p>
            </div>
            <div class="footer-col"><h3>Quick Links</h3><a href="#features">Features</a><a href="#about">Why VidyaSetu</a><a href="#contact">Contact</a><a href="#faq">FAQs</a><a href="{{ route('documentation.index') }}">Docs</a><a href="{{ route('e-leaning') }}">E-Learning</a><a href="{{ $demoUrl }}">Request Demo</a><a href="{{ $studentPortalUrl }}">{{ $studentPortalLabel }}</a></div>
            <div class="footer-col"><h3>Contact Us</h3><p>+91 90564 25289</p><p>contact@savantxtechnologies.com</p><p>Mohali, Sector 71</p><p>Pincode: 160071</p></div>
            <div class="footer-col"><h3>Newsletter</h3><label class="newsletter"><input type="email" placeholder="Enter your email address" aria-label="Email address"><span>✉</span></label><h3 style="margin-top:45px">Social Links</h3><div class="socials" aria-label="Social links"><a href="#" aria-label="Facebook">f</a><a href="#" aria-label="LinkedIn">in</a><a href="#" aria-label="Twitter">t</a><a href="#" aria-label="Instagram">◎</a></div></div>
        </div>
        <div class="shell footer-bottom"><span>© 2024 TAC Infosec. All rights reserved. Privacy Policy, Cookie Consent.</span><div class="footer-policy"><a href="#">Privacy Policy</a><a href="#">Term of Services</a></div></div>
    </footer>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const revealItems = document.querySelectorAll([
                '.hero-copy',
                '.hero-art',
                '.ticker',
                '.center-heading',
                '.feature-card',
                '.analytics-card',
                '.about-heading',
                '.about-art',
                '.about-copy',
                '.stat',
                '.step',
                '.screen-stage',
                '.quote-card',
                '.faq-list details',
                '.cta-art',
                '.cta-copy',
                '.footer-brand',
                '.footer-col'
            ].join(','));

            revealItems.forEach((item, index) => {
                item.classList.add('smooth-reveal');
                item.style.transitionDelay = `${Math.min(index % 7, 5) * 55}ms`;

                if (item.matches('.hero-art, .analytics-card, .screen-stage, .quote-card')) {
                    item.classList.add('slow');
                }
            });

            if ('IntersectionObserver' in window) {
                const observer = new IntersectionObserver((entries) => {
                    entries.forEach((entry) => {
                        if (entry.isIntersecting) {
                            entry.target.classList.add('is-visible');
                            observer.unobserve(entry.target);
                        }
                    });
                }, { threshold: 0.12, rootMargin: '0px 0px -45px 0px' });

                revealItems.forEach((item) => observer.observe(item));
            } else {
                revealItems.forEach((item) => item.classList.add('is-visible'));
            }
        });
    </script>
</body>
</html>
