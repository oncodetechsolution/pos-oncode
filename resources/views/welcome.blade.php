<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Welcome to {{ config('app.name', 'BillTrack') }}</title>
    
    <link rel="stylesheet" href="{{ asset('css/welcome.css') }}">
    <link rel="stylesheet" href="{{ asset('css/whatsapp-chat.css') }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body data-plans-url="{{ url('/plans-by-currency')}}"> {{-- ✅ Add data attribute for JS --}}

    @php
        // Fetch dynamic app settings
        $appSettings = app_settings();
        $appName = $appSettings->app_name ?? config('app.name', 'BillTrack');
    @endphp

    <!-- Header -->
    <header class="main-header">
        <div class="header-container">
            <a href="/" class="logo">
                @if($appSettings && app_logo_exists())
                    <img src="{{ route('admin.app.logo') }}" alt="{{ $appName }} Logo" class="logo-img">
                @endif
                <span class="logo-text">{{ $appName }}</span>
            </a>
            <nav class="auth-links">
                {{-- ✅ ADD CURRENCY SELECTOR HERE --}}
                @if(!empty($availableCurrencies))
                <div class="currency-selector-wrapper">
                    <select id="currency-selector" class="currency-selector">
                        @foreach ($availableCurrencies as $currency)
                            <option value="{{ $currency }}" {{ $currency === $defaultCurrency ? 'selected' : '' }}>
                                {{ $currency }}
                            </option>
                        @endforeach
                    </select>
                </div>
                @endif
                <a href="{{ route('login') }}" class="btn-login">Login</a>
                <a href="{{ route('register.start') }}" class="btn-signup">Sign Up</a>
            </nav>
        </div>
    </header>

    <!-- Main Content -->
    <main>
        <!-- Pricing Section -->
        <section class="pricing-section">
            <div class="pricing-header">
                <h1>Flexible Plans for Every Business</h1>
                <p>From startups to enterprises, find the perfect plan to streamline your billing. Switch or cancel anytime.</p>
            </div>

            <div id="plans-display-area">
            <!-- 3-Way Toggle Switch -->
            <div class="pricing-toggle">
                <button class="toggle-btn active" data-plan="monthly">Monthly</button>
                <button class="toggle-btn" data-plan="annual">Annual</button>
                <button class="toggle-btn" data-plan="lifetime">Lifetime</button>
            </div>

            <!-- Pricing Card Slider -->
            <div class="pricing-slider-container">
                <div class="pricing-slider-wrapper">
                    @foreach (['monthly', 'annual', 'lifetime'] as $planType)
                        <div class="pricing-slider {{ $planType === 'monthly' ? 'active' : '' }}" data-plan-type="{{ $planType }}">
                            @forelse ($plans[$planType] as $plan)
                                <div class="pricing-card view-plan-details" data-plan-id="{{ $plan->id }}">
                                    {{-- ✅ ADD THIS CONDITIONAL TAG --}}
                                    @if($plan->save_percentage)
                                        <div class="save-tag">
                                            <span>Save {{ $plan->save_percentage }}%</span>
                                        </div>
                                    @endif
                                    <h3>{{ $plan->name }}</h3>
                                    <div class="price"><sup>{{ $plan->currency }}</sup>{{ (int)$plan->price }}</div>
                                    <ul class="features">
                                        {{-- Dynamically generated features to fit the style --}}
                                        <li><i class="fas fa-check-circle"></i> Dashboard & Settings Access</li>
                                        @if($plan->rolebased_admin_limit !== 'none')
                                            <li><i class="fas fa-check-circle"></i> {{ ucfirst(str_replace('_', ' ', $plan->rolebased_admin_limit)) }} Role Admins</li>
                                        @endif
                                        @foreach(array_slice($plan->permissions, 0, 3) as $permission)
                                            <li><i class="fas fa-check-circle"></i> {{ ucfirst(str_replace('-', ' ', $permission)) }} Access</li>
                                        @endforeach
                                        @if(count($plan->permissions) > 3)
                                            <li><i class="fas fa-check-circle"></i> And more...</li>
                                        @endif
                                    </ul>
                                    <a href="{{ route('register', ['plan' => $plan->id]) }}" class="btn-choose">Choose Plan</a>
                                </div>
                            @empty
                                <div class="no-plans-for-type" style="text-align: center; padding: 2rem; color: #555; width: 100%;">
                                    <p>No {{ $planType }} plans are available at this time.</p>
                                </div>
                            @endforelse
                        </div>
                    @endforeach
                </div>
                <button class="slider-arrow prev"><i class="fas fa-chevron-left"></i></button>
                <button class="slider-arrow next"><i class="fas fa-chevron-right"></i></button>
            </div>
            </div>

            {{-- ✅ ADD the "No Plans" message box (initially hidden) --}}
            <div id="no-plans-message" class="no-plans-container" style="display: none;">
                <div class="icon"><i class="fas fa-info-circle"></i></div>
                <h3>No Plans Available</h3>
                <p>We currently don't have any plans for the selected currency. Please choose another currency.</p>
                @if(!empty($availableCurrencies))
                <div class="currency-selector-wrapper">
                    <select id="currency-selector-fallback" class="currency-selector">
                        @foreach ($availableCurrencies as $currency)
                            <option value="{{ $currency }}" {{ $currency === $defaultCurrency ? 'selected' : '' }}>
                                {{ $currency }}
                            </option>
                        @endforeach
                    </select>
                </div>
                @endif
            </div>

        </section>
    </main>


    @include('partials._plan-details-modal')

    <!-- Footer -->
    <footer class="main-footer">
        <div class="footer-container">
            <div class="social-icons">
                <a href="#" title="Facebook"><i class="fab fa-facebook-f"></i></a>
                <a href="#" title="Twitter"><i class="fab fa-twitter"></i></a>
                <a href="#" title="Instagram"><i class="fab fa-instagram"></i></a>
                <a href="#" title="LinkedIn"><i class="fab fa-linkedin-in"></i></a>
            </div>
            <p class="copyright">&copy; {{ date('Y') }} {{ $appName }}. All rights reserved.</p>
        </div>
    </footer>

     {{-- ✅ STEP 3.2: Add the WhatsApp Widget HTML (only if phone number exists) --}}
    @if($adminPhoneNumber)
    <!-- WhatsApp Chat Feature -->
    <div class="whatsapp-fab" id="whatsapp-fab">
        {{--<i class="fab fa-whatsapp"></i>--}}
        {{-- ✅ CHANGED ICON: From 'fab fa-whatsapp' to 'fas fa-comments' --}}
        <i class="fas fa-comments"></i>
    </div>

    <div class="whatsapp-chat-widget" id="whatsapp-widget" data-admin-phone="{{ $adminPhoneNumber }}">
        <div class="chat-header">
            <h3>Chat with Us</h3>
            <button class="close-chat" id="close-chat">&times;</button>
        </div>
        <div class="chat-body">
            <p>Hi there! 👋<br>How can we help you today?</p>
            <div class="chat-input-area">
                <textarea id="whatsapp-message" placeholder="Type your message here..." rows="4"></textarea>
                <button class="btn-send-whatsapp" id="send-whatsapp-btn">
                    <i class="fab fa-whatsapp"></i> Send on WhatsApp
                    {{-- You can optionally change this icon too for consistency 
                    <i class="fas fa-paper-plane"></i> Send on WhatsApp--}}
                </button>
            </div>
        </div>
    </div>
    @endif
    <!-- End WhatsApp Chat Feature -->


    {{-- JavaScript remains the same --}}
    <!-- <script>
        document.addEventListener('DOMContentLoaded', function() {
            const toggleButtons = document.querySelectorAll('.toggle-btn');
            const sliders = document.querySelectorAll('.pricing-slider');
            toggleButtons.forEach(button => {
                button.addEventListener('click', function() {
                    const planType = this.dataset.plan;
                    toggleButtons.forEach(btn => btn.classList.remove('active'));
                    this.classList.add('active');
                    sliders.forEach(slider => {
                        slider.classList.toggle('active', slider.dataset.planType === planType);
                    });
                    resetSlider();
                });
            });
            const prevArrow = document.querySelector('.slider-arrow.prev');
            const nextArrow = document.querySelector('.slider-arrow.next');
            let autoScrollInterval;
            function getActiveSlider() { return document.querySelector('.pricing-slider.active'); }
            function updateSlider(direction) {
                const slider = getActiveSlider();
                if (!slider) return;
                const card = slider.querySelector('.pricing-card');
                if (!card) return;
                const cardWidth = card.offsetWidth + parseInt(getComputedStyle(slider).gap);
                slider.scrollBy({ left: direction === 'next' ? cardWidth : -cardWidth, behavior: 'smooth' });
            }
            function resetSlider() {
                const slider = getActiveSlider();
                if (slider) slider.scrollTo({ left: 0, behavior: 'smooth' });
                startAutoScroll();
            }
            function startAutoScroll() {
                clearInterval(autoScrollInterval);
                autoScrollInterval = setInterval(() => {
                    const slider = getActiveSlider();
                    if (!slider) return;
                    if (slider.scrollLeft + slider.clientWidth >= slider.scrollWidth - 10) {
                        slider.scrollTo({ left: 0, behavior: 'smooth' });
                    } else {
                        updateSlider('next');
                    }
                }, 5000);
            }
            nextArrow.addEventListener('click', () => { updateSlider('next'); startAutoScroll(); });
            prevArrow.addEventListener('click', () => { updateSlider('prev'); startAutoScroll(); });
            startAutoScroll();
        });
    </script>

    

    {{-- ✅ UPDATED MODAL SCRIPT --}}
    <script>
        const allPlansForModal = @json($allPlans);

        document.addEventListener('DOMContentLoaded', function() {
            const planDetailsModal = document.getElementById('planDetailsModal');
            if (!planDetailsModal) return;

            const modalPlanName = document.getElementById('modalPlanName');
            const modalPlanPrice = document.getElementById('modalPlanPrice');
            const modalPlanType = document.getElementById('modalPlanType');
            const modalPlanAdminLimit = document.getElementById('modalPlanAdminLimit');
            const modalPlanPermissionsList = document.getElementById('modalPlanPermissionsList');
            const modalPlanDescriptionBlock = document.getElementById('modalPlanDescriptionBlock');
            const modalPlanDescription = document.getElementById('modalPlanDescription');

            document.querySelectorAll('.view-plan-details').forEach(card => {
                card.addEventListener('click', function(event) {
                    if (event.target.closest('.btn-choose')) {
                        return;
                    }

                    const planId = this.dataset.planId;
                    const planData = allPlansForModal[planId];
                    if (!planData) return;

                    // Populate modal
                    modalPlanName.textContent = planData.name;
                    modalPlanPrice.innerHTML = `${planData.currency} ${parseFloat(planData.price).toFixed(2)}`;
                    modalPlanType.textContent = planData.type.charAt(0).toUpperCase() + planData.type.slice(1);
                    modalPlanAdminLimit.textContent = planData.rolebased_admin_limit.replace(/_/g, ' ');

                    if (planData.description) {
                        modalPlanDescription.textContent = planData.description;
                        modalPlanDescriptionBlock.style.display = 'block';
                    } else {
                        modalPlanDescriptionBlock.style.display = 'none';
                    }

                    let permissionsHtml = `<li><i class="fas fa-check-circle"></i> Dashboard & Settings (Default)</li>`;
                    if (planData.permissions) {
                        planData.permissions.forEach(permission => {
                            const formatted = permission.replace(/-/g, ' ').replace(/\b\w/g, l => l.toUpperCase());
                            permissionsHtml += `<li><i class="fas fa-check-circle"></i> ${formatted}</li>`;
                        });
                    }
                    modalPlanPermissionsList.innerHTML = permissionsHtml;

                    planDetailsModal.classList.add('active');
                });
            });

            // Close modal logic
            planDetailsModal.querySelectorAll('.plan-modal-close, .close-modal').forEach(closer => {
                closer.addEventListener('click', () => planDetailsModal.classList.remove('active'));
            });
            planDetailsModal.addEventListener('click', function(event) {
                if (event.target === this) {
                    planDetailsModal.classList.remove('active');
                }
            });
        });
    </script>

    {{-- ✅ STEP 3.3: Add the JavaScript for the WhatsApp Widget --}}
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const fab = document.getElementById('whatsapp-fab');
            const widget = document.getElementById('whatsapp-widget');
            const closeBtn = document.getElementById('close-chat');
            const sendBtn = document.getElementById('send-whatsapp-btn');
            const messageBox = document.getElementById('whatsapp-message');

            // Only run script if the widget exists on the page
            if (fab && widget) {
                // Toggle widget visibility
                fab.addEventListener('click', () => {
                    widget.classList.toggle('active');
                    if(widget.classList.contains('active')) {
                        messageBox.focus();
                    }
                });

                closeBtn.addEventListener('click', () => {
                    widget.classList.remove('active');
                });

                // Send message logic
                sendBtn.addEventListener('click', () => {
                    const adminPhone = widget.dataset.adminPhone;
                    const message = messageBox.value.trim();

                    if (message === '' || !adminPhone) {
                        alert('Please type a message first.');
                        return;
                    }

                    // Encode the message for the URL
                    const encodedMessage = encodeURIComponent(message);
                    
                    // Create the WhatsApp URL
                    // Note: The phone number should be in international format without '+' or '00'.
                    // e.g., for +1 (123) 456-7890, it should be 11234567890.
                    // The replace() function helps clean up common characters.
                    const cleanedPhone = adminPhone.replace(/[\s-()+]/g, '');
                    const whatsappUrl = `https://wa.me/${cleanedPhone}?text=${encodedMessage}`;

                    // Open WhatsApp in a new tab
                    window.open(whatsappUrl, '_blank');

                    // Optional: Clear the message box and close the widget after sending
                    messageBox.value = '';
                    widget.classList.remove('active');
                });
            }
        });
    </script>

    {{-- ✅ ADD NEW JAVASCRIPT FOR DYNAMIC PLANS --}}
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const plansDisplayArea = document.getElementById('plans-display-area');
            const noPlansMessage = document.getElementById('no-plans-message');
            const sliderWrapper = document.querySelector('.pricing-slider-wrapper');
            const plansUrl = document.body.dataset.plansUrl;

            // Function to handle currency change
            async function handleCurrencyChange(selectedCurrency) {
                // Show a loading state (e.g., blur the content)
                plansDisplayArea.style.opacity = '0.5';
                plansDisplayArea.style.pointerEvents = 'none';

                try {
                    const response = await fetch(`${plansUrl}/${selectedCurrency}`);
                    if (!response.ok) throw new Error('Network response was not ok.');
                    
                    const data = await response.json();
                    
                    // Update the global variable for the modal
                    window.allPlansForModal = data.allPlans;

                    const hasPlans = Object.values(data.plans).some(planType => planType.length > 0);

                    if (hasPlans) {
                        renderPlans(data.plans);
                        plansDisplayArea.style.display = 'block';
                        noPlansMessage.style.display = 'none';
                    } else {
                        plansDisplayArea.style.display = 'none';
                        noPlansMessage.style.display = 'block';
                    }

                } catch (error) {
                    console.error('Failed to fetch plans:', error);
                    // Show an error message if needed
                    plansDisplayArea.style.display = 'none';
                    noPlansMessage.style.display = 'block';
                } finally {
                    // Restore from loading state
                    plansDisplayArea.style.opacity = '1';
                    plansDisplayArea.style.pointerEvents = 'auto';
                }
            }
            
            // Function to render the plan sliders
            function renderPlans(plans) {
                let html = '';
                const planTypes = ['monthly', 'annual', 'lifetime'];

                planTypes.forEach((type, index) => {
                    const isActive = index === 0 ? 'active' : '';
                    html += `<div class="pricing-slider ${isActive}" data-plan-type="${type}">`;
                    
                    if (plans[type] && plans[type].length > 0) {
                        plans[type].forEach(plan => {
                            html += `
                                <div class="pricing-card view-plan-details" data-plan-id="${plan.id}">
                                    <h3>${plan.name}</h3>
                                    <div class="price"><sup>${plan.currency}</sup>${parseInt(plan.price)}</div>
                                    <ul class="features">
                                        <li><i class="fas fa-check-circle"></i> Dashboard & Settings Access</li>
                                        ${plan.rolebased_admin_limit !== 'none' ? `<li><i class="fas fa-check-circle"></i> ${formatAdminLimit(plan.rolebased_admin_limit)}</li>` : ''}
                                        ${plan.permissions.slice(0, 3).map(p => `<li><i class="fas fa-check-circle"></i> ${formatPermission(p)}</li>`).join('')}
                                        ${plan.permissions.length > 3 ? `<li><i class="fas fa-check-circle"></i> And more...</li>` : ''}
                                    </ul>
                                    <a href="/register?plan=${plan.id}" class="btn-choose">Choose Plan</a>
                                </div>
                            `;
                        });
                    } else {
                        html += `
                            <div class="no-plans-for-type" style="text-align: center; padding: 2rem; color: #555; width: 100%;">
                                <p>No ${type} plans are available at this time.</p>
                            </div>
                        `;
                    }
                    html += `</div>`;
                });

                sliderWrapper.innerHTML = html;
                // Important: Re-attach event listeners for the newly created modal triggers
                attachModalEventListeners();
                // Reset the slider to the first tab
                document.querySelector('.toggle-btn[data-plan="monthly"]').click();
            }

            // Helper formatters for rendering
            function formatAdminLimit(limit) {
                return ` ${limit.replace(/_/g, ' ')} Role Admins`.replace(/\b\w/g, c => c.toUpperCase());
            }
            function formatPermission(permission) {
                return ` ${permission.replace(/-/g, ' ')} Access`.replace(/\b\w/g, c => c.toUpperCase());
            }


            // Attach event listeners to both selectors
            document.querySelectorAll('.currency-selector').forEach(selector => {
                selector.addEventListener('change', (event) => {
                    const newCurrency = event.target.value;
                    // Sync both selectors
                    document.getElementById('currency-selector').value = newCurrency;
                    document.getElementById('currency-selector-fallback').value = newCurrency;
                    // Fetch and render new plans
                    handleCurrencyChange(newCurrency);
                });
            });
        });

        // We need to slightly modify the modal script to be re-callable
        // Move the part that attaches listeners into a function
        let allPlansForModal = @json($allPlans); // Initial load

        function attachModalEventListeners() {
            const planDetailsModal = document.getElementById('planDetailsModal');
            if (!planDetailsModal) return;

            const modalPlanName = document.getElementById('modalPlanName');
            const modalPlanPrice = document.getElementById('modalPlanPrice');
            // ... all other modal element selectors ...

            document.querySelectorAll('.view-plan-details').forEach(card => {
                card.addEventListener('click', function(event) {
                    if (event.target.closest('.btn-choose')) return;

                    const planId = this.dataset.planId;
                    const planData = window.allPlansForModal[planId]; // Use window scope variable
                    if (!planData) return;

                    // ... rest of your modal population logic ...
                    modalPlanName.textContent = planData.name;
                    modalPlanPrice.innerHTML = `${planData.currency} ${parseFloat(planData.price).toFixed(2)}`;
                    // etc.

                    planDetailsModal.classList.add('active');
                });
            });
        }
        
        // Initial call on page load
        document.addEventListener('DOMContentLoaded', function() {
            attachModalEventListeners();

            // The rest of your modal logic (closing the modal) can stay here
            const planDetailsModal = document.getElementById('planDetailsModal');
            if (!planDetailsModal) return;
            planDetailsModal.querySelectorAll('.plan-modal-close, .close-modal').forEach(closer => {
                closer.addEventListener('click', () => planDetailsModal.classList.remove('active'));
            });
            planDetailsModal.addEventListener('click', function(event) {
                if (event.target === this) planDetailsModal.classList.remove('active');
            });
        }); -->


{{-- ✅ FINAL CORRECTED AND CONSOLIDATED JAVASCRIPT --}}
<script>
    // Make this globally accessible for updates
    // let allPlansForModal = @json($allPlans);
    // ✅ BUG FIX: Declare the variable on the global `window` object directly.
    // This ensures that the initial data is in the same place (window.allPlansForModal)
    // that the event listeners and update functions are looking for it.
    window.allPlansForModal = @json($allPlans);

    document.addEventListener('DOMContentLoaded', function() {
        // --- Central Element Selectors ---
        const plansDisplayArea = document.getElementById('plans-display-area');
        const noPlansMessage = document.getElementById('no-plans-message');
        const sliderWrapper = document.querySelector('.pricing-slider-wrapper');
        const plansUrl = document.body.dataset.plansUrl;
        let autoScrollInterval; // To manage the slider auto-scroll

        // --- Main Initializer ---
        function initWelcomePage() {
            initializeSlider();
            initializeModals();
            initializeWhatsAppChat();
            initializeCurrencySelector();
        }

        // --- 1. Slider Functionality ---
        function initializeSlider() {
            clearInterval(autoScrollInterval); // Prevent multiple intervals

            const toggleButtons = document.querySelectorAll('#plans-display-area .toggle-btn');
            const prevArrow = document.querySelector('#plans-display-area .slider-arrow.prev');
            const nextArrow = document.querySelector('#plans-display-area .slider-arrow.next');

            function getActiveSlider() {
                return document.querySelector('#plans-display-area .pricing-slider.active');
            }

            function updateSlider(direction) {
                const slider = getActiveSlider();
                if (!slider) return;
                const card = slider.querySelector('.pricing-card');
                if (!card) return;
                const cardWidth = card.offsetWidth + parseInt(getComputedStyle(slider).gap || 0);
                slider.scrollBy({ left: direction === 'next' ? cardWidth : -cardWidth, behavior: 'smooth' });
            }

            function resetSlider() {
                const slider = getActiveSlider();
                if (slider) slider.scrollTo({ left: 0, behavior: 'smooth' });
                startAutoScroll();
            }

            function startAutoScroll() {
                clearInterval(autoScrollInterval);
                autoScrollInterval = setInterval(() => {
                    const slider = getActiveSlider();
                    if (!slider) return;
                    if (slider.scrollLeft + slider.clientWidth >= slider.scrollWidth - 10) {
                        slider.scrollTo({ left: 0, behavior: 'smooth' });
                    } else {
                        updateSlider('next');
                    }
                }, 5000);
            }

            toggleButtons.forEach(button => {
                button.addEventListener('click', function() {
                    const planType = this.dataset.plan;
                    toggleButtons.forEach(btn => btn.classList.remove('active'));
                    this.classList.add('active');
                    document.querySelectorAll('#plans-display-area .pricing-slider').forEach(slider => {
                        slider.classList.toggle('active', slider.dataset.planType === planType);
                    });
                    resetSlider();
                });
            });

            if (nextArrow && prevArrow) {
                nextArrow.addEventListener('click', () => { updateSlider('next'); startAutoScroll(); });
                prevArrow.addEventListener('click', () => { updateSlider('prev'); startAutoScroll(); });
            }

            startAutoScroll();
        }

        // --- 2. Plan Details Modal ---
        function initializeModals() {
            const planDetailsModal = document.getElementById('planDetailsModal');
            if (!planDetailsModal) return;

            // Attach listeners to open the modal
            attachModalOpenListeners();

            // Attach listeners to close the modal (these only need to be set once)
            planDetailsModal.querySelectorAll('.plan-modal-close, .close-modal').forEach(closer => {
                closer.addEventListener('click', () => planDetailsModal.classList.remove('active'));
            });
            planDetailsModal.addEventListener('click', function(event) {
                if (event.target === this) planDetailsModal.classList.remove('active');
            });
        }
        
        // ✅ BUG FIX IS HERE
        function attachModalOpenListeners() {
            // THE BUG: The previous version had a cloning loop here which was breaking the event listeners.
            // THE FIX: We remove that loop. Since renderPlans() uses innerHTML, old listeners are already gone.
            // We just need to attach new listeners to the new elements.

            document.querySelectorAll('.view-plan-details').forEach(card => {
                card.addEventListener('click', function(event) {
                    // Prevent modal from opening if the 'Choose Plan' button is clicked
                    if (event.target.closest('.btn-choose')) return;

                    const planId = this.dataset.planId;
                    const planData = window.allPlansForModal[planId];
                    if (!planData) {
                        console.error('Plan data not found for ID:', planId);
                        return;
                    }

                    populateModal(planData);
                    document.getElementById('planDetailsModal').classList.add('active');
                });
            });
        }

        function populateModal(planData) {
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
                planData.permissions.forEach(p => {
                    const formatted = p.replace(/-/g, ' ').replace(/\b\w/g, l => l.toUpperCase());
                    permissionsHtml += `<li><i class="fas fa-check-circle"></i> ${formatted}</li>`;
                });
            }
            document.getElementById('modalPlanPermissionsList').innerHTML = permissionsHtml;
        }

        // --- 3. WhatsApp Widget ---
        function initializeWhatsAppChat() {
            const fab = document.getElementById('whatsapp-fab');
            if (!fab) return;

            const widget = document.getElementById('whatsapp-widget');
            const closeBtn = document.getElementById('close-chat');
            const sendBtn = document.getElementById('send-whatsapp-btn');
            const messageBox = document.getElementById('whatsapp-message');

            fab.addEventListener('click', () => {
                widget.classList.toggle('active');
                if (widget.classList.contains('active')) messageBox.focus();
            });
            closeBtn.addEventListener('click', () => widget.classList.remove('active'));

            sendBtn.addEventListener('click', () => {
                const adminPhone = widget.dataset.adminPhone;
                const message = messageBox.value.trim();
                if (message === '' || !adminPhone) return alert('Please type a message first.');

                const cleanedPhone = adminPhone.replace(/[\s-()+]/g, '');
                const whatsappUrl = `https://wa.me/${cleanedPhone}?text=${encodeURIComponent(message)}`;
                window.open(whatsappUrl, '_blank');
                messageBox.value = '';
                widget.classList.remove('active');
            });
        }

        // --- 4. Dynamic Currency Loading ---
        function initializeCurrencySelector() {
            document.querySelectorAll('.currency-selector').forEach(selector => {
                selector.addEventListener('change', (event) => {
                    const newCurrency = event.target.value;
                    document.getElementById('currency-selector').value = newCurrency;
                    document.getElementById('currency-selector-fallback').value = newCurrency;
                    handleCurrencyChange(newCurrency);
                });
            });
        }

        async function handleCurrencyChange(selectedCurrency) {
            plansDisplayArea.style.opacity = '0.5';
            plansDisplayArea.style.pointerEvents = 'none';

            try {
                const response = await fetch(`${plansUrl}/${selectedCurrency}`);
                if (!response.ok) throw new Error('Network response failed.');
                
                const data = await response.json();
                window.allPlansForModal = data.allPlans; // Update global modal data
                const hasPlans = Object.values(data.plans).some(p => p.length > 0);

                if (hasPlans) {
                    renderPlans(data.plans);
                    plansDisplayArea.style.display = 'block';
                    noPlansMessage.style.display = 'none';
                } else {
                    plansDisplayArea.style.display = 'none';
                    noPlansMessage.style.display = 'block';
                }
            } catch (error) {
                console.error('Failed to fetch plans:', error);
                plansDisplayArea.style.display = 'none';
                noPlansMessage.style.display = 'block';
            } finally {
                plansDisplayArea.style.opacity = '1';
                plansDisplayArea.style.pointerEvents = 'auto';
            }
        }

        function renderPlans(plans) {
            let html = '';
            const planTypes = ['monthly', 'annual', 'lifetime'];

            planTypes.forEach((type, index) => {
                const isActive = document.querySelector('.toggle-btn.active')?.dataset.plan === type ? 'active' : '';
                html += `<div class="pricing-slider ${isActive}" data-plan-type="${type}">`;
                if (plans[type] && plans[type].length > 0) {
                    plans[type].forEach(plan => {
                         // ✅ ADD THE CONDITIONAL TAG LOGIC HERE
                        const saveTagHtml = plan.save_percentage 
                            ? `<div class="save-tag"><span>Save ${plan.save_percentage}%</span></div>` 
                            : '';
                        html += `
                            <div class="pricing-card view-plan-details" data-plan-id="${plan.id}">
                                ${saveTagHtml} 
                                <h3>${plan.name}</h3>
                                <div class="price"><sup>${plan.currency}</sup>${parseInt(plan.price)}</div>
                                <ul class="features">
                                    <li><i class="fas fa-check-circle"></i> Dashboard & Settings</li>
                                    ${plan.rolebased_admin_limit !== 'none' ? `<li><i class="fas fa-check-circle"></i> ${plan.rolebased_admin_limit.replace(/_/g, ' ')} Admins</li>` : ''}
                                    ${plan.permissions.slice(0, 3).map(p => `<li><i class="fas fa-check-circle"></i> ${p.replace(/-/g, ' ')}</li>`).join('')}
                                    ${plan.permissions.length > 3 ? `<li><i class="fas fa-check-circle"></i> And more...</li>` : ''}
                                </ul>
                                <a href="/register?plan=${plan.id}" class="btn-choose">Choose Plan</a>
                            </div>`;
                    });
                } else {
                    html += `<div class="no-plans-for-type" style="text-align: center; padding: 2rem; color: #555; width: 100%;"><p>No ${type} plans available.</p></div>`;
                }
                html += `</div>`;
            });

            sliderWrapper.innerHTML = html;
            
            // Re-initialize the functionality for the new elements
            initializeSlider();
            attachModalOpenListeners();
        }

        // --- Run Everything ---
        initWelcomePage();
    });
</script>
</body>
</html>