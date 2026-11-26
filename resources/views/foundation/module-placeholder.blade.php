@extends('layouts.app')

@section('title', $moduleTitle)

@section('content')
    <div class="head">
        <h1>{{ $moduleTitle }}</h1>
        <span class="sub">Scheduled for {{ $targetPhase }}</span>
        <div class="act">
            <a href="{{ route('foundation.index') }}" class="btn">Back to Foundation</a>
        </div>
    </div>

    <div class="card">
        <h3>Module Shell Ready</h3>
        <p style="font-size: 13.5px; color: var(--ink-2);">
            This route is registered and wrapped in the shared Blade layout, responsive drawer navigation, and capability visibility system.
            Its screen implementation is scheduled for <strong>{{ $targetPhase }}</strong>.
        </p>
        @if(!empty($requiredCapability))
            <div class="note" style="margin-top: 12px;">
                Required capability: <code class="ep">{{ $requiredCapability }}</code>
            </div>
        @endif
    </div>
@endsection
