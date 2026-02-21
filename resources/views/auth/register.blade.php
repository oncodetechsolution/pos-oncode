@extends('layouts.auth')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/auth.css') }}">
    <link rel="stylesheet" href="{{ asset('css/register-v2.css') }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/gh/lipis/flag-icons@7/css/flag-icons.min.css"/>
@endpush

@section('content')
@php
    $appSettings = app_settings();
    $sessionData = session('registration_data', ['current_step' => 1]);
    $currentStep = old('step', $sessionData['current_step']);
@endphp

<div class="auth-container {{ $currentStep > 1 ? 'step-2-active' : '' }}">
    <div class="auth-left">
        <div class="progress-bar">
            <div class="progress-bar-track">
                <div class="progress-bar-fill" style="width: {{ (($currentStep - 1) / 3) * 100 }}%;"></div>
            </div>
            <div class="progress-step {{ $currentStep >= 1 ? 'completed' : '' }}" data-step="1"><div class="step-circle">1</div><div class="step-label">Details</div></div>
            <div class="progress-step {{ $currentStep >= 2 ? 'completed' : '' }}" data-step="2"><div class="step-circle">2</div><div class="step-label">Plan</div></div>
            <div class="progress-step {{ $currentStep >= 3 ? 'completed' : '' }}" data-step="3"><div class="step-circle">3</div><div class="step-label">Payment</div></div>
            <div class="progress-step {{ $currentStep >= 4 ? 'completed' : '' }}" data-step="4"><div class="step-circle">4</div><div class="step-label">Summary</div></div>
        </div>

       @if(session('status')) <div class="alert alert-success">{{ session('status') }}</div> @endif
        @if(session('error')) <div class="alert alert-danger">{{ session('error') }}</div> @endif
        
        {{-- This top-level error block is still useful for non-field specific errors --}}
        @if ($errors->any() && !$errors->has('name') && !$errors->has('email') && !$errors->has('phone') && !$errors->has('terms'))
            <div class="alert alert-danger">
                <ul style="margin-bottom: 0; padding-left: 20px;">@foreach ($errors->all() as $error) <li>{{ $error }}</li> @endforeach</ul>
            </div>
        @endif

        {{-- =================== STEP 1: USER DETAILS =================== --}}
        <form method="POST" action="{{ route('register.step1') }}" class="form-step {{ $currentStep == 1 ? 'active' : '' }}" id="step-1-form">
            @csrf
            <h2>Create Your Account</h2>
            <p>Start by telling us a little about yourself.</p>
            
            <input type="text" name="name" placeholder="Full Name" value="{{ old('name', $sessionData['user']['name'] ?? '') }}" required autofocus class="@error('name') is-invalid @enderror">
            @error('name') <span class="error-message">{{ $message }}</span> @enderror

            <input type="email" name="email" placeholder="Email Address" value="{{ old('email', $sessionData['user']['email'] ?? '') }}" required class="@error('email') is-invalid @enderror">
            @error('email') <span class="error-message">{{ $message }}</span> @enderror
            
            <div class="phone-input-group @error('phone') is-invalid @enderror">
                <div class="country-selector">
                    <i id="country-flag" class="fi fi-lk"></i>
                    <select id="country_code_selector" name="country_code">
                        <option data-country-iso="LK" value="+94" @if(old('country_code', '+94') == '+94') selected @endif>+94 (Sri Lanka)</option>
                        <option data-country-iso="IN" value="+91" @if(old('country_code') == '+91') selected @endif>+91 (India)</option>
                        <option data-country-iso="US" value="+1" @if(old('country_code') == '+1') selected @endif>+1 (USA)</option>
                        <option data-country-iso="GB" value="+44" @if(old('country_code') == '+44') selected @endif>+44 (UK)</option>
                        {{-- Add other countries as needed --}}
                    </select>
                </div>
                <input type="hidden" name="country" id="country_iso_code" value="{{ old('country', 'LK') }}">
                <input type="tel" name="phone" id="phone" placeholder="Phone Number" value="{{ old('phone') }}" required>
            </div>
            @error('phone') <span class="error-message">{{ $message }}</span> @enderror
            
            <div class="options-row">
                <label><input type="checkbox" name="terms" required> I agree to the <a href="#">terms & policy</a></label>
            </div>
            @error('terms') <span class="error-message">{{ $message }}</span> @enderror

            <div class="form-navigation step-1-nav">
                <button type="submit" class="btn-nav btn-primary">Next &rarr;</button>
            </div>
        </form>

        {{-- =================== STEP 2: PLAN SELECTION =================== --}}
        <?php /* <form method="POST" action="{{ route('register.step2') }}" class="form-step {{ $currentStep == 2 ? 'active' : '' }}" id="step-2-form">
            @csrf
            <input type="hidden" name="chosen_plan" id="chosen_plan" required>
            <div class="full-plan-selector" id="fullPlanSelector">
                <div class="plan-selection-header">
                    <h3>Select Your Plan</h3>
                    <p>Choose a plan that fits your business needs.</p>
                </div>
                <div class="pricing-toggle">
                    <button type="button" class="toggle-btn active" data-plan-type="monthly">Monthly</button>
                    <button type="button" class="toggle-btn" data-plan-type="annual">Annual</button>
                    <button type="button" class="toggle-btn" data-plan-type="lifetime">Lifetime</button>
                </div>
                <div class="pricing-slider-container">
                    <div class="pricing-slider-wrapper">
                        @foreach (['monthly', 'annual', 'lifetime'] as $planType)
                            <div class="pricing-slider {{ $planType === 'monthly' ? 'active' : '' }}" data-plan-content="{{ $planType }}">
                                @forelse ($plans[$planType] as $plan)
                                    <div class="pricing-card view-plan-details" data-plan-id="{{ $plan->id }}">
                                        <h4>{{ $plan->name }}</h4>
                                        <div class="price"><sup>{{ $plan->currency }}</sup>{{ (int)$plan->price }}</div>
                                        <ul class="features">
                                            <li><i class="fas fa-check-circle"></i> Dashboard & Settings</li>
                                            @if($plan->rolebased_admin_limit !== 'none')
                                                <li><i class="fas fa-check-circle"></i> {{ ucfirst(str_replace('_', ' ', $plan->rolebased_admin_limit)) }} Admins</li>
                                            @endif
                                            @foreach(array_slice($plan->permissions, 0, 2) as $permission)
                                                <li><i class="fas fa-check-circle"></i> {{ ucfirst(str_replace('-', ' ', $permission)) }} Access</li>
                                            @endforeach
                                        </ul>
                                    </div>
                                @empty
                                    <div style="text-align: center; padding: 2rem; color: #555; width: 100%;">
                                        <p>No {{ $planType }} plans are available.</p>
                                    </div>
                                @endforelse
                            </div>
                        @endforeach
                    </div>
                    <button type="button" class="slider-arrow prev"><i class="fas fa-chevron-left"></i></button>
                    <button type="button" class="slider-arrow next"><i class="fas fa-chevron-right"></i></button>
                </div>
            </div>
            <div class="form-navigation step-2-nav">
                <button type="button" class="btn-nav btn-secondary" onclick="window.location.href='{{ route('register') }}'">&larr; Back</button>
                <button type="submit" class="btn-nav btn-primary" id="btn-select-plan" disabled>Proceed to Payment</button>
            </div>
        </form> */ ?>
        {{-- =================== ✅ STEP 2: PLAN SELECTION (ENHANCED) =================== --}}
        <form method="POST" action="{{ route('register.step2') }}" class="form-step {{ $currentStep == 2 ? 'active' : '' }}" id="step-2-form">
            @csrf

            @php
                // Determine if a plan is already selected from a previous step
                $selectedPlanId = old('chosen_plan', $sessionData['plan_id'] ?? null);
                $selectedPlan = $selectedPlanId ? $allPlans->get($selectedPlanId) : null;
            @endphp

            {{-- The hidden input now gets its value from the selected plan --}}
            <input type="hidden" name="chosen_plan" id="chosen_plan" value="{{ $selectedPlanId }}" required>

            {{-- 1. VIEW FOR WHEN A PLAN IS ALREADY SELECTED --}}
            <div id="selected-plan-view" style="{{ $selectedPlan ? '' : 'display: none;' }}">
                <div class="plan-selection-header">
                    <h3>Your Selected Plan</h3>
                    <p>You can proceed with this plan or choose another one below.</p>
                </div>
                @if($selectedPlan)
                <div class="pricing-card selected-plan-display view-plan-details" data-plan-id="{{ $selectedPlan->id }}">
                    <h4>{{ $selectedPlan->name }}</h4>
                    <div class="price"><sup>{{ $selectedPlan->currency }}</sup>{{ (int)$selectedPlan->price }}</div>
                    <ul class="features">
                        <li><i class="fas fa-check-circle"></i> Dashboard & Settings</li>
                        @if($selectedPlan->rolebased_admin_limit !== 'none')
                            <li><i class="fas fa-check-circle"></i> {{ ucfirst(str_replace('_', ' ', $selectedPlan->rolebased_admin_limit)) }} Admins</li>
                        @endif
                        @foreach(array_slice($selectedPlan->permissions, 0, 2) as $permission)
                            <li><i class="fas fa-check-circle"></i> {{ ucfirst(str_replace('-', ' ', $permission)) }} Access</li>
                        @endforeach
                    </ul>
                </div>
                @endif
                <a href="#" id="change-plan-btn" class="change-plan-link">Change Plan</a>
            </div>

            {{-- 2. THE FULL PLAN BROWSER (HIDDEN IF A PLAN IS ALREADY SELECTED) --}}
            <div class="full-plan-selector" id="fullPlanSelector" style="{{ $selectedPlan ? 'display: none;' : '' }}">
                <div class="plan-selection-header">
                    <h3>Select Your Plan</h3>
                    <p>Choose a plan that fits your business needs.</p>
                </div>
                <div class="pricing-toggle">
                    <button type="button" class="toggle-btn active" data-plan-type="monthly">Monthly</button>
                    <button type="button" class="toggle-btn" data-plan-type="annual">Annual</button>
                    <button type="button" class="toggle-btn" data-plan-type="lifetime">Lifetime</button>
                </div>
                <div class="pricing-slider-container">
                    <div class="pricing-slider-wrapper">
                        @foreach (['monthly', 'annual', 'lifetime'] as $planType)
                            <div class="pricing-slider {{ $planType === 'monthly' ? 'active' : '' }}" data-plan-content="{{ $planType }}">
                                @forelse ($plans[$planType] as $plan)
                                    {{-- Add 'selected' class if this plan is the chosen one --}}
                                    <div class="pricing-card view-plan-details {{ $plan->id == $selectedPlanId ? 'selected' : '' }}" data-plan-id="{{ $plan->id }}">
                                        <h4>{{ $plan->name }}</h4>
                                        <div class="price"><sup>{{ $plan->currency }}</sup>{{ (int)$plan->price }}</div>
                                        <ul class="features">
                                            <li><i class="fas fa-check-circle"></i> Dashboard & Settings</li>
                                            @if($plan->rolebased_admin_limit !== 'none')
                                                <li><i class="fas fa-check-circle"></i> {{ ucfirst(str_replace('_', ' ', $plan->rolebased_admin_limit)) }} Admins</li>
                                            @endif
                                            @foreach(array_slice($plan->permissions, 0, 2) as $permission)
                                                <li><i class="fas fa-check-circle"></i> {{ ucfirst(str_replace('-', ' ', $permission)) }} Access</li>
                                            @endforeach
                                        </ul>
                                    </div>
                                @empty
                                    <div style="text-align: center; padding: 2rem; color: #555; width: 100%;">
                                        <p>No {{ $planType }} plans are available.</p>
                                    </div>
                                @endforelse
                            </div>
                        @endforeach
                    </div>
                    <button type="button" class="slider-arrow prev"><i class="fas fa-chevron-left"></i></button>
                    <button type="button" class="slider-arrow next"><i class="fas fa-chevron-right"></i></button>
                </div>
            </div>

            {{-- Navigation is now aware of the pre-selected state --}}
            <?php /* <div class="form-navigation step-2-nav">
                <a href="{{ route('register.start') }}" class="btn-nav btn-secondary">&larr; Back</a>
                <button type="submit" class="btn-nav btn-primary" id="btn-select-plan" {{ !$selectedPlan ? 'disabled' : '' }}>Proceed to Payment</button>
            </div> */ ?>
            <div class="form-navigation">
                <a href="{{ route('register.back') }}" class="btn-nav btn-secondary">&larr; Back</a>
                <button type="submit" class="btn-nav btn-primary" id="btn-select-plan" {{ !$selectedPlan ? 'disabled' : '' }}>Next &rarr;</button>
            </div>
        </form>



        {{-- STEP 3: PAYMENT --}}
        <div class="form-step payment-step {{ $currentStep == 3 ? 'active' : '' }}" id="step-3-content">
            {{-- BUG FIX: Safely get the plan using the collection's get() method --}}
            @php $plan = $allPlans->get($sessionData['plan_id'] ?? null); @endphp
            @if($plan)
                <div class="payment-summary">
                    <h3>Payment for {{ $plan->name }} Plan</h3>
                    <div class="price">Total Due: {{ $plan->currency }} {{ number_format($plan->price, 2) }}</div>
                </div>
                <div class="payment-options">
                    <div class="payment-option" id="show-bank-details">
                        <i class="fas fa-university"></i>
                        <span>Bank Transfer</span>
                    </div>
                    <div class="payment-option" id="show-card-payment">
                        <i class="fas fa-credit-card"></i>
                        <span>Card Payment</span>
                    </div>
                </div>
                <form method="POST" action="{{ route('register.bank') }}" enctype="multipart/form-data" id="bank-transfer-form" class="payment-details hidden">
                    @csrf
                    <h4>Our Bank Details</h4>
                    <p>Please deposit the total amount and upload a clear photo of the payment slip.</p>
                    <div class="bank-cards-grid">
                        @forelse($bankDetails as $bank)
                        <div class="bank-detail-card-user">
                            <div class="bank-name">{{ $bank->bank_name }}</div>
                            <div class="detail-item"><strong>Account:</strong> <span>{{ $bank->account_name }}</span></div>
                            <div class="detail-item"><strong>Number:</strong> <span>{{ $bank->account_number }}</span></div>
                            <div class="detail-item"><strong>Branch:</strong> <span>{{ $bank->branch_name }}</span></div>
                        </div>
                        @empty
                        <p>Bank transfer is currently unavailable. Please contact support.</p>
                        @endforelse
                    </div>
                    <div class="form-group">
                        <label for="payment_slip">Upload Payment Slip (Required)</label>
                        <input type="file" id="payment_slip" name="payment_slip" class="form-control" required accept="image/jpeg,image/png,application/pdf">
                    </div>
                    <button type="submit" class="btn-nav btn-primary">Submit for Verification</button>
                </form>
                <div id="card-payment-form" class="payment-details hidden">
                    <h4>Secure Card Payment</h4>
                    <p>You will be redirected to our secure payment partner to complete your payment.</p>
                    <a href="{{ route('register.card') }}" class="btn-nav btn-primary">Pay with Card</a>
                </div>
                {{-- ✅ NEW UNIFIED NAVIGATION FOR STEP 3 --}}
                <div class="form-navigation">
                    <a href="{{ route('register.back') }}" class="btn-nav btn-secondary">&larr; Back</a>
                    {{-- The "Next" action is handled by the buttons inside each payment method form above. --}}
                </div>
            @endif
        </div>

        {{-- STEP 4: SUMMARY --}}
        <div class="form-step {{ $currentStep == 4 ? 'active' : '' }}" id="step-4-content">
            @php $plan = $allPlans->get($sessionData['plan_id'] ?? null); @endphp
            @if($plan && isset($sessionData['payment']))
                <h2>Request Summary</h2>
                <p>Please review your details below before submitting your request.</p>
                <div class="summary-details">
                    <p><strong>Full Name:</strong> <span>{{ $sessionData['user']['name'] }}</span></p>
                    <p><strong>Email:</strong> <span>{{ $sessionData['user']['email'] }}</span></p>
                    <p><strong>Selected Plan:</strong> <span>{{ $plan->name }} ({{ $plan->currency }} {{ number_format($plan->price, 2) }})</span></p>
                    <p><strong>Payment Method:</strong> <span>{{ $sessionData['payment']['method'] == 'card' ? 'Card Payment' : 'Bank Transfer' }}</span></p>
                    <p><strong>Payment Status:</strong> <span class="status-badge {{ $sessionData['payment']['method'] == 'card' ? 'status-completed' : 'status-pending' }}">{{ $sessionData['payment']['method'] == 'card' ? 'Paid Successfully' : 'Pending Verification' }}</span></p>
                </div>
                <form method="POST" action="{{ route('register.finalize') }}">
                    @csrf
                    <div class="form-navigation">
                        <a href="{{ route('register.back') }}" class="btn-nav btn-secondary">&larr; Back</a>
                        <button type="submit" class="btn-nav btn-primary">Confirm & Request Account</button>
                    </div>
                </form>
            @endif
        </div>

        <div class="signup-row" style="margin-top: 20px;">
            <span>Have an account?</span>
            <a href="{{ route('login') }}">Sign in</a>
        </div>
    </div>

    <div class="auth-right">
        @if($appSettings && app_logo_exists())
            <img src="{{ route('admin.app.logo') }}" alt="{{ $appSettings->app_name ?? 'Logo' }}" class="auth-logo">
        @else
            <h1>{{ $appSettings->app_name ?? config('app.name', 'BillTrack') }}</h1>
            <p>Simplifying Billing. Empowering Business.</p>
        @endif
    </div>
</div>

@include('partials._plan-details-modal')
@endsection

@push('scripts')
{{-- This script is a combination of your old script and the new logic --}}
<script>
    const allPlans = @json($allPlans);

    document.addEventListener('DOMContentLoaded', function() {
        // --- Plan Slider Logic ---
        const toggleButtons = document.querySelectorAll('.toggle-btn');
        const planSliders = document.querySelectorAll('.pricing-slider');
        const prevArrow = document.querySelector('.slider-arrow.prev');
        const nextArrow = document.querySelector('.slider-arrow.next');
        
        function getActiveSlider() { return document.querySelector('.pricing-slider.active'); }
        
        if (toggleButtons.length > 0) {
            toggleButtons.forEach(button => {
                button.addEventListener('click', function() {
                    const planType = this.dataset.planType;
                    toggleButtons.forEach(btn => btn.classList.remove('active'));
                    this.classList.add('active');
                    planSliders.forEach(slider => {
                        slider.classList.toggle('active', slider.dataset.planContent === planType);
                    });
                    const activeSlider = getActiveSlider();
                    if (activeSlider) activeSlider.scrollTo({ left: 0, behavior: 'smooth' });
                });
            });

            function updateSlider(direction) {
                const slider = getActiveSlider();
                if (!slider) return;
                const card = slider.querySelector('.pricing-card');
                if (!card) return;
                const cardWidth = card.offsetWidth + parseInt(getComputedStyle(slider).gap || 0);
                slider.scrollBy({ left: direction === 'next' ? cardWidth : -cardWidth, behavior: 'smooth' });
            }
            if(nextArrow) nextArrow.addEventListener('click', () => updateSlider('next'));
            if(prevArrow) prevArrow.addEventListener('click', () => updateSlider('prev'));
        }

        // --- Plan Selection Logic ---
        // const planCards = document.querySelectorAll('.pricing-card');
        // const hiddenPlanInput = document.getElementById('chosen_plan');
        // const selectPlanBtn = document.getElementById('btn-select-plan');
        // if(selectPlanBtn) {
        //     planCards.forEach(card => {
        //         card.addEventListener('click', function(event) {
        //             if (event.target.closest('.view-plan-details')) {
        //                 const planId = this.dataset.planId;
        //                 hiddenPlanInput.value = planId;
        //                 planCards.forEach(c => c.classList.remove('selected'));
        //                 this.classList.add('selected');
        //                 selectPlanBtn.disabled = false;
        //             }
        //         });
        //     });
        // }
        const planCards = document.querySelectorAll('#fullPlanSelector .pricing-card');
        const hiddenPlanInput = document.getElementById('chosen_plan');
        const selectPlanBtn = document.getElementById('btn-select-plan');
        if(selectPlanBtn) {
            planCards.forEach(card => {
                card.addEventListener('click', function(event) {
                    // This logic is for the full plan browser
                    if (this.closest('#fullPlanSelector')) {
                        const planId = this.dataset.planId;
                        hiddenPlanInput.value = planId;
                        planCards.forEach(c => c.classList.remove('selected'));
                        this.classList.add('selected');
                        selectPlanBtn.disabled = false;
                    }
                });
            });
        }

        // --- ✅ NEW ENHANCEMENT SCRIPT ---
        const changePlanBtn = document.getElementById('change-plan-btn');
        const selectedPlanView = document.getElementById('selected-plan-view');
        const fullPlanSelector = document.getElementById('fullPlanSelector');

        if (changePlanBtn) {
            changePlanBtn.addEventListener('click', function(e) {
                e.preventDefault();
                selectedPlanView.style.display = 'none';
                fullPlanSelector.style.display = 'block';
                // Disable the proceed button until user confirms a new selection from the full list
                selectPlanBtn.disabled = true;
            });
        }

        // --- Payment Method Selection Logic ---
        const showBankBtn = document.getElementById('show-bank-details');
        const showCardBtn = document.getElementById('show-card-payment');
        const bankForm = document.getElementById('bank-transfer-form');
        const cardForm = document.getElementById('card-payment-form');

        if (showBankBtn) {
            showBankBtn.addEventListener('click', () => {
                bankForm.classList.remove('hidden');
                cardForm.classList.add('hidden');
                showBankBtn.classList.add('active');
                showCardBtn.classList.remove('active');
            });
        }
        if (showCardBtn) {
            showCardBtn.addEventListener('click', () => {
                cardForm.classList.remove('hidden');
                bankForm.classList.add('hidden');
                showCardBtn.classList.add('active');
                showBankBtn.classList.remove('active');
            });
        }
        
        // --- Country Code/Flag Logic ---
        const countryCodeSelector = document.getElementById('country_code_selector');
        if(countryCodeSelector) {
            const countryFlagIcon = document.getElementById('country-flag');
            const countryIsoInput = document.getElementById('country_iso_code');
            countryCodeSelector.addEventListener('change', function() {
                const selectedOption = this.options[this.selectedIndex];
                const isoCode = selectedOption.dataset.countryIso;
                countryIsoInput.value = isoCode;
                countryFlagIcon.className = `fi fi-${isoCode.toLowerCase()}`;
            });
        }

        // --- Plan Details Modal Logic (from your old file) ---
        // const planDetailsModal = document.getElementById('planDetailsModal');
        // if (planDetailsModal) {
        //     document.querySelectorAll('.view-plan-details').forEach(card => {
        //         card.addEventListener('click', function(event) {
        //             // Prevent plan selection when just viewing details
        //             event.stopPropagation(); 
        //             const planId = this.dataset.planId;
        //             const planData = allPlans[planId];
        //             if (!planData) return;

        //             // Populate and show modal (your existing logic here)
        //             document.getElementById('modalPlanName').textContent = planData.name;
        //             // ... and so on for all modal fields
        //             planDetailsModal.classList.add('active');
        //         });
        //     });

        // --- Plan Details Modal Logic (Corrected) ---
        const planDetailsModal = document.getElementById('planDetailsModal');
        if (planDetailsModal) {
            // BUG FIX: Attach the event listener to a stable parent container.
            // This is called event delegation. It ensures that even if the cards
            // are re-rendered, the click event will still be caught.
            const authLeftPanel = document.querySelector('.auth-left');
            authLeftPanel.addEventListener('click', function(event) {
                // Find the closest '.view-plan-details' card that was clicked
                const card = event.target.closest('.view-plan-details');
                if (card) {
                    // Stop the plan selection click from firing
                    event.stopPropagation();
                    const planId = card.dataset.planId;
                    const planData = allPlans[planId];
                    if (!planData) return;

                    // Populate and show modal
                    document.getElementById('modalPlanName').textContent = planData.name;
                    document.getElementById('modalPlanPrice').innerHTML = `${planData.currency} ${parseFloat(planData.price).toFixed(2)}`;
                    document.getElementById('modalPlanType').textContent = planData.type.charAt(0).toUpperCase() + planData.type.slice(1);
                    document.getElementById('modalPlanAdminLimit').textContent = planData.rolebased_admin_limit.replace(/_/g, ' ');
                    
                    const descBlock = document.getElementById('modalPlanDescriptionBlock');
                    if (planData.description) {
                        document.getElementById('modalPlanDescription').textContent = planData.description;
                        descBlock.style.display = 'block';
                    } else {
                        descBlock.style.display = 'none';
                    }

                    let permissionsHtml = `<li><i class="fas fa-check-circle"></i> Dashboard & Settings (Default)</li>`;
                    if (planData.permissions) {
                        planData.permissions.forEach(permission => {
                            const formatted = permission.replace(/-/g, ' ').replace(/\b\w/g, l => l.toUpperCase());
                            permissionsHtml += `<li><i class="fas fa-check-circle"></i> ${formatted}</li>`;
                        });
                    }
                    document.getElementById('modalPlanPermissionsList').innerHTML = permissionsHtml;
                    
                    planDetailsModal.classList.add('active');
                }
            });
            planDetailsModal.querySelectorAll('.plan-modal-close, .close-modal').forEach(closer => {
                closer.addEventListener('click', () => planDetailsModal.classList.remove('active'));
            });
            planDetailsModal.addEventListener('click', function(event) {
                if (event.target === this) {
                    planDetailsModal.classList.remove('active');
                }
            });
        }
    });
</script>
@endpush