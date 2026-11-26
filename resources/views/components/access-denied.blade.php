@props([
    'title' => 'Access Restricted',
    'message' => 'Your current role does not have the capability required to view this screen.',
    'requiredCapability' => null,
])

<div {{ $attributes->merge(['class' => 'card access-denied']) }} role="alert">
    <h4>{{ $title }}</h4>
    <p>{{ $message }}</p>
    @if($requiredCapability)
        <p style="margin-top: 8px;">Required capability: <code class="ep">{{ $requiredCapability }}</code></p>
    @endif
</div>
