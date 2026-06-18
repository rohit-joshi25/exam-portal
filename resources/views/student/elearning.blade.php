@extends('layouts.student')

@section('title', 'Study Materials')

@section('content')
@php
    $modules = [
        'Module 1: Introduction to Courier Executive - Operations' => [
            ['title' => 'Components of Supply Chain', 'url' => 'https://www.youtube.com/watch?v=Lpp9bHtPAN0'],
            ['title' => 'Sub-sectors & Opportunities', 'url' => ' '],
            ['title' => 'Material Handling Equipment (MHE)', 'url' => 'https://www.youtube.com/watch?v=3anQoW3mT7Q&t=47s'],
            ['title' => 'AWB Explained', 'url' => 'https://www.youtube.com/watch?v=GqKJv4t_pjQ&t=7s'],  
        ],
        'Module 2: ERP Data Analysis in Courier Hub' => [
            ['title' => 'ERP Basics', 'url' => 'https://www.youtube.com/watch?v=10JeksrGVjI'],
            ['title' => 'Shipment Tracking & Status', 'url' => 'https://www.youtube.com/watch?v=vws4ytd_tsU'],
            ['title' => 'Trend Analysis in Operations', 'url' => 'https://www.youtube.com/watch?v=mKX-q4SSHy0 '],
        ],
        'Module 3: Institutional Business Developmen    t' => [
            ['title' => 'Sales Cycle Basics', 'url' => 'https://www.youtube.com/results?search_query=Institutional+Sales+Cycle+Explained '],
            ['title' => 'Sales Cycle & B2B Sales', 'url' => 'https://www.youtube.com/watch?v=PTfhwWKvnWU '],
            ['title' => 'Negotiation Skills', 'url' => ' https://www.youtube.com/watch?v=S-_4O0FT-XE'],
        ],
        'Module 4: Branch Sales' => [
            ['title' => 'Introduction to Branch Sales', 'url' => 'https://www.youtube.com/watch?v=S_e1j54TRns&list=PLszYngDGf2tmBSl-unLj0y6hmgAsa3l-E '],
            ['title' => 'ERP Tracking', 'url' => 'https://www.youtube.com/watch?v=DRiaeh08baA '],
        ],
        'Module 5: Shipment Classification & Customs Clearance' => [
            ['title' => 'Introduction to Customs & International Shipments', 'url' => 'https://www.youtube.com/watch?v=o4sd7lHOqVI '],
            ['title' => 'Pre-Clearance Checkpoints', 'url' => ' https://www.youtube.com/watch?v=sUWgUqJyx7w&list=PLsh2FvSr3n7eUcjDAa5VESrDpg6Vllttg'],
            ['title' => 'HSN Code Structure', 'url' => 'https://www.youtube.com/watch?v=gEfd_dE8EE4 '],
        ],
        'Module 6: Customer Service Management' => [
            ['title' => 'Importance of Communication Skills', 'url' => 'https://www.youtube.com/watch?v=QGHBq5OEsBM '],
            ['title' => 'Difficult Customer Handling', 'url' => 'https://www.youtube.com/watch?v=0eSmZxdDZGI '],
        ],
        
        'Module 7: Health, Safety & Security Compliance' => [
            ['title' => 'Introduction to Health & Safety', 'url' => 'https://www.youtube.com/watch?v=W--iI196xjA '],
            ['title' => 'Warehouse Safety Overview', 'url' => 'https://www.youtube.com/watch?v=pADOS7ofCtQ '],
            ['title' => '5S Concept', 'url' => ' https://www.youtube.com/watch?v=_PiuiOGRyaI'],
            ['title' => 'Fire Safety Training', 'url' => ' https://www.youtube.com/watch?v=ReGcUEk47zk&t=36s'],
        ],
        'Module 8: Verify GST Application' => [
            ['title' => 'Introduction to GST', 'url' => 'https://www.youtube.com/watch?v=76UUB7Vv8s8 '],
            ['title' => 'Types of GST', 'url' => ' https://www.youtube.com/watch?v=46Q6i6giItg'],
            ['title' => 'GST Calculation Workshop', 'url' => ' https://www.youtube.com/watch?v=bSDGrRtNcdk&list=PLVevUWkXP6J3COA_vVbiKk9GOxLeCn4Fs'],
        ],
        'Module 9: Employability Skills' => [
            ['title' => 'Introduction to Employability Skills', 'url' => 'https://www.youtube.com/watch?v=Jjc0EHuByqo&list=PLFXJRLJ1IaWmA3BWnt-c-RfZlrmx6tHeZ '],

            ['title' => 'Communication Skills', 'url' => 'https://www.youtube.com/watch?v=RfFbA5uHqqw '],
        ],
    ];
@endphp

<div class="mx-auto max-w-7xl space-y-8">
    @include('student.partials.page-hero', [
        'badge' => 'Learning Library',
        'icon' => 'bi-collection-play',
        'title' => 'Video Modules',
        'description' => 'Browse curated learning modules and external video resources organized by topic.',
    ])

    <div class="space-y-6">
        @foreach($modules as $moduleName => $videos)
        <section class="overflow-hidden rounded-3xl border border-gray-100 bg-white shadow-sm">
            <div class="flex items-center justify-between border-b border-gray-100 bg-gray-50/80 px-6 py-4">
                <h2 class="text-lg font-bold text-gray-900">{{ $moduleName }}</h2>
                @if(count($videos) > 0)
                <span class="rounded-full bg-indigo-100 px-3 py-1 text-xs font-semibold text-indigo-700">{{ count($videos) }} videos</span>
                @endif
            </div>
            <div class="p-6">
                @if(count($videos) > 0)
                <div class="grid grid-cols-1 gap-6 md:grid-cols-2 xl:grid-cols-3">
                    @foreach($videos as $video)
                    <a href="{{ trim($video['url']) }}" target="_blank" rel="noopener" class="group overflow-hidden rounded-2xl border border-gray-200 bg-white transition hover:-translate-y-0.5 hover:border-indigo-200 hover:shadow-md">
                        <div class="relative flex aspect-video items-center justify-center bg-slate-900">
                            <i class="bi bi-play-circle text-5xl text-white/90 transition group-hover:scale-110"></i>
                        </div>
                        <div class="p-4">
                            <h3 class="line-clamp-2 text-sm font-semibold text-gray-900 group-hover:text-indigo-600">{{ $video['title'] }}</h3>
                            <p class="mt-2 flex items-center gap-1 text-xs text-gray-500">
                                <i class="bi bi-box-arrow-up-right"></i> Open resource
                            </p>
                        </div>
                    </a>
                    @endforeach
                </div>
                @else
                <div class="rounded-2xl border border-dashed border-gray-200 bg-gray-50 py-10 text-center">
                    <p class="text-sm text-gray-500">No videos uploaded for this module yet.</p>
                </div>
                @endif
            </div>
        </section>
        @endforeach
    </div>
</div>
@endsection
