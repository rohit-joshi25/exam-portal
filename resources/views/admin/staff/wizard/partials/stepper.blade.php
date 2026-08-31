@props(['currentStep'])

@php
$steps = [
    1 => 'Basic Info',
    2 => 'Professional',
    3 => 'Role & Access',
    4 => 'Review & Create',
];
@endphp

<div class="admin-wizard-stepper">
    <ol class="flex w-full items-start">
        @foreach($steps as $step => $title)
        <li class="flex flex-1 items-center {{ $loop->last ? 'max-w-[5.5rem]' : '' }}">
            <div class="flex shrink-0 flex-col items-center">
                <span @class([
                    'admin-wizard-step',
                    'is-active' => $currentStep === $step,
                    'is-complete' => $currentStep > $step,
                    'is-pending' => $currentStep < $step,
                ])>
                    @if($currentStep > $step)
                        <i class="bi bi-check-lg"></i>
                    @else
                        {{ $step }}
                    @endif
                </span>
                <span @class([
                    'admin-wizard-step-label',
                    'is-active' => $currentStep === $step,
                    'is-complete' => $currentStep > $step,
                ])>{{ $title }}</span>
            </div>
            @if(!$loop->last)
            <div @class([
                'admin-wizard-step-line',
                'is-active' => $currentStep > $step,
            ])></div>
            @endif
        </li>
        @endforeach
    </ol>
</div>
