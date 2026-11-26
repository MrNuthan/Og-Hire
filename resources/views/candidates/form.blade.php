@extends('layouts.app')

@section('title', $candidateId ? 'Edit Candidate' : 'Add Candidate')

@section('content')
    <div id="cnd-form-denied" hidden>
        <x-access-denied requiredCapability="can_view_all_candidates" />
    </div>

    <div id="cnd-form-root" data-candidate-id="{{ $candidateId ?? '' }}">
        <div class="head">
            <h1>{{ $candidateId ? 'Edit Candidate' : 'Add Candidate' }}</h1>
            <span class="sub">{{ $candidateId ? $candidateId : 'New candidate record' }}</span>
            <div class="act">
                <a href="{{ $candidateId ? route('candidates.show', ['id' => $candidateId]) : route('candidates.index') }}" class="btn">Cancel</a>
            </div>
        </div>

        <div class="card" style="max-width: 720px;">
            <h3>Candidate Profile</h3>
            <form id="candidate-edit-form" novalidate>
                @csrf
                <div class="fgrid">
                    <x-form-field label="Full Name (English / Kannada / Tamil)" for="cf-name" :required="true">
                        <input id="cf-name" name="name" type="text" placeholder="e.g. ಅನಿತಾ ರಾವ್">
                    </x-form-field>

                    <x-form-field label="Country Code (if number has no +)" for="cf-country-code">
                        <select id="cf-country-code" name="country_code">
                            <option value="">None (use +E.164 in Mobile)</option>
                            <option value="+91">+91 (India)</option>
                            <option value="+1">+1 (US / Canada)</option>
                            <option value="+44">+44 (UK)</option>
                            <option value="+971">+971 (UAE)</option>
                            <option value="+65">+65 (Singapore)</option>
                        </select>
                    </x-form-field>

                    <x-form-field label="Mobile Number (E.164 or local with country code)" for="cf-phone">
                        <input id="cf-phone" name="phone" type="tel" maxlength="32" placeholder="+919845012345">
                    </x-form-field>

                    <x-form-field label="Designation" for="cf-designation" :required="true">
                        <select id="cf-designation" name="d"></select>
                    </x-form-field>

                    <x-form-field label="Stage" for="cf-stage">
                        <select id="cf-stage" name="stage"></select>
                    </x-form-field>

                    <x-form-field label="Email" for="cf-email">
                        <input id="cf-email" name="email" type="email" placeholder="name@example.com">
                    </x-form-field>

                    <x-form-field label="City" for="cf-city">
                        <input id="cf-city" name="city" type="text" placeholder="Bengaluru">
                    </x-form-field>

                    <x-form-field label="Screening Summary" for="cf-summary" :wide="true">
                        <textarea id="cf-summary" name="screening_summary" rows="3"></textarea>
                    </x-form-field>
                </div>

                <div class="note" style="margin-top: 12px;">
                    <strong>Identity Rule (CND-1 / CND-5):</strong> Active candidates cannot share a mobile number. Candidates without a mobile number are flagged and excluded from the call queue.
                </div>

                <div style="display: flex; gap: 8px; margin-top: 14px;">
                    <button type="submit" class="btn pri">{{ $candidateId ? 'Save Changes' : 'Create Candidate' }}</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/pages/candidate-form.js') }}"></script>
@endpush
