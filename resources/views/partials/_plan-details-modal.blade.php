{{-- resources/views/partials/_plan-details-modal.blade.php --}}

<style>
    /* 
     * Self-contained styles for the Plan Details Modal.
     * Using unique class names like 'plan-modal-overlay' to avoid conflicts.
    */
    .plan-modal-overlay {
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background-color: rgba(30, 41, 59, 0.8);
        display: none;
        align-items: center;
        justify-content: center;
        z-index: 2000;
        opacity: 0;
        transition: opacity 0.2s ease-in-out;
    }
    .plan-modal-overlay.active {
        display: flex;
        opacity: 1;
    }
    .plan-modal-content {
        background-color: #FFFFFF;
        border-radius: 12px;
        width: 90%;
        max-width: 550px;
        max-height: 90vh;
        display: flex;
        flex-direction: column;
        box-shadow: 0 10px 25px rgba(0, 0, 0, 0.2);
        transform: scale(0.95);
        transition: transform 0.2s ease-in-out;
        overflow: hidden;
    }
    .plan-modal-overlay.active .plan-modal-content {
        transform: scale(1);
    }
    .plan-modal-header {
        padding: 1rem 1.5rem;
        border-bottom: 1px solid #E8F1FA;
        display: flex;
        justify-content: space-between;
        align-items: center;
        background-color: #0F4C81; /* Primary Navy Blue */
        color: #FFFFFF;
    }
    .plan-modal-header h3 {
        margin: 0;
        font-size: 1.2rem;
        font-weight: 600;
    }
    .plan-modal-close {
        background: none;
        border: none;
        font-size: 1.75rem;
        cursor: pointer;
        color: rgba(255, 255, 255, 0.8);
        padding: 0;
        line-height: 1;
        transition: color 0.2s ease, transform 0.2s ease;
    }
    .plan-modal-close:hover {
        color: #FFFFFF;
        transform: rotate(90deg);
    }
    .plan-modal-body {
        padding: 1.5rem;
        overflow-y: auto;
        flex-grow: 1;
        background-color: #F7F9FB; /* Light Gray Background */
    }
    .plan-modal-body .detail-group {
        display: flex;
        justify-content: space-between;
        padding: 0.75rem 0;
        border-bottom: 1px solid #E8F1FA;
    }
    .plan-modal-body .detail-group:last-of-type {
        border-bottom: none;
    }
    .plan-modal-body .detail-label {
        font-weight: 500;
        color: #2E2E2E; /* Dark Charcoal */
    }
    .plan-modal-body .detail-value {
        font-weight: 600;
        color: #0F4C81; /* Primary Navy Blue */
        background-color: #E8F1FA; /* Light Blue */
        padding: 0.1rem 0.6rem;
        border-radius: 12px;
        font-size: 0.9rem;
    }
    .plan-modal-body h4 {
        margin-top: 1.5rem;
        margin-bottom: 0.75rem;
        font-size: 1rem;
        font-weight: 600;
        color: #2E2E2E;
        border-bottom: 2px solid #0F4C81;
        padding-bottom: 0.5rem;
    }
    .plan-modal-permissions-list {
        list-style: none;
        padding: 0;
        margin: 0;
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
        gap: 0.75rem;
    }
    .plan-modal-permissions-list li {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        font-size: 0.9rem;
        color: #2E2E2E;
    }
    .plan-modal-permissions-list .fa-check-circle {
        color: #00B388; /* Emerald Green */
    }
    /* ✅ ADD THESE NEW STYLES for the description block */
    .plan-modal-description {
        margin-top: 1.5rem;
        padding-top: 1.5rem;
        border-top: 1px solid #E8F1FA;
    }
    .plan-modal-description h4 {
        margin-top: 0;
        margin-bottom: 0.5rem;
        font-size: 1rem;
        font-weight: 600;
        color: #2E2E2E;
        border-bottom: none; /* Override the default h4 style */
        padding-bottom: 0;
    }
    .plan-modal-description p {
        margin: 0;
        font-size: 0.9rem;
        line-height: 1.6;
        color: #555;
    }
</style>

<div class="plan-modal-overlay" id="planDetailsModal">
    <div class="plan-modal-content">
        <div class="plan-modal-header">
            <h3 id="modalPlanName">Package Details</h3>
            <button class="plan-modal-close">&times;</button>
        </div>
        <div class="plan-modal-body">
            <div class="detail-group">
                <span class="detail-label">Price</span>
                <span class="detail-value" id="modalPlanPrice">USD 0</span>
            </div>
            <div class="detail-group">
                <span class="detail-label">Billing Cycle</span>
                <span class="detail-value" id="modalPlanType">N/A</span>
            </div>
            <div class="detail-group">
                <span class="detail-label">Role-Based Admins</span>
                <span class="detail-value" id="modalPlanAdminLimit">None</span>
            </div>

             {{-- ✅ NEW: Description block. It will be hidden by JS if empty. --}}
            <div class="plan-modal-description" id="modalPlanDescriptionBlock" style="display: none;">
                <h4>Plan Description</h4>
                <p id="modalPlanDescription"></p>
            </div>

            <h4>Included Permissions</h4>
            <ul class="plan-modal-permissions-list" id="modalPlanPermissionsList">
                {{-- Permissions will be injected by JavaScript --}}
            </ul>
        </div>
    </div>
</div>