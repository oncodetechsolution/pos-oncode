@extends('layouts.admin')

@push('styles')
<link rel="stylesheet" href="{{ asset('admin/support-tickets.css') }}">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
@endpush

@section('content')
<div class="support-tickets-container">
    <h1 class="page-title">Support Tickets</h1>

    <div class="tickets-table-container">
        <table class="tickets-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Tenant</th>
                    <th>Subject</th>
                    <th>Status</th>
                    <th>Date Received</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($tickets as $ticket)
                <tr id="ticket-row-{{ $ticket->id }}">
                    <td>#{{ $ticket->id }}</td>
                    <td>{{ $ticket->tenant->name ?? 'N/A' }}</td>
                    <td>{{ Str::limit($ticket->subject, 50) }}</td>
                    <td>
                        <span class="badge {{ $ticket->status }}" id="status-badge-{{ $ticket->id }}">
                            {{ ucfirst($ticket->status) }}
                        </span>
                    </td>
                    <td>{{ $ticket->created_at->format('M d, Y H:i A') }}</td>
                    <td class="action-cell">
                        <button class="action-btn view" data-id="{{ $ticket->id }}" title="View Message">
                            <i class="fas fa-eye"></i>
                        </button>
                        @if($ticket->status === 'open')
                        <button class="action-btn close-ticket" data-id="{{ $ticket->id }}" title="Close Ticket">
                            <i class="fas fa-check-circle"></i>
                        </button>
                        @endif
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" style="text-align: center; padding: 20px;">No support tickets found.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- View Ticket Modal --}}
<div id="view-modal" class="modal-overlay">
    <div class="modal-content">
        <div class="modal-header">
            <h3 id="view-modal-title">Ticket Details</h3>
            <button class="modal-close">&times;</button>
        </div>
        <div class="modal-body">
            <div class="info-grid">
                <strong>From:</strong> <span id="view-tenant-name"></span>
                <strong>Email:</strong> <span id="view-tenant-email"></span>
                <strong>Subject:</strong> <span id="view-subject"></span>
            </div>
            <hr>
            <p id="view-message"></p>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary modal-close">Close</button>
        </div>
    </div>
</div>

{{-- Confirm Close Modal --}}
<div id="confirm-modal" class="modal-overlay">
    <div class="modal-content" style="max-width: 400px;">
        <div class="modal-header">
            <h3>Confirm Closure</h3>
            <button class="modal-close">&times;</button>
        </div>
        <div class="modal-body">
            <p>Are you sure you want to close this ticket? An email will be sent to the tenant notifying them.</p>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary modal-close">Cancel</button>
            <button type="button" class="btn btn-danger" id="confirm-close-btn">Confirm & Close</button>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const viewModal = document.getElementById('view-modal');
    const confirmModal = document.getElementById('confirm-modal');
    let ticketToCloseId = null;

    // --- Modal Opening Logic ---
    document.body.addEventListener('click', async function(event) {
        const viewBtn = event.target.closest('.action-btn.view');
        const closeBtn = event.target.closest('.action-btn.close-ticket');

        if (viewBtn) {
            const ticketId = viewBtn.dataset.id;
            try {
                const response = await fetch(`/admin/support-tickets/${ticketId}/json`);
                if (!response.ok) throw new Error('Failed to fetch ticket data.');
                const data = await response.json();
                populateViewModal(data);
                viewModal.classList.add('active');
            } catch (error) {
                console.error('Error fetching ticket:', error);
                alert('Could not load ticket details.');
            }
        }

        if (closeBtn) {
            ticketToCloseId = closeBtn.dataset.id;
            confirmModal.classList.add('active');
        }
    });

    // --- Modal Closing Logic ---
    [viewModal, confirmModal].forEach(modal => {
        if (!modal) return;
        modal.querySelectorAll('.modal-close').forEach(closer => {
            closer.addEventListener('click', () => modal.classList.remove('active'));
        });
        modal.addEventListener('click', e => {
            if (e.target === modal) modal.classList.remove('active');
        });
    });

    // --- Data Population for View Modal ---
    function populateViewModal(data) {
        document.getElementById('view-modal-title').textContent = `Ticket #${data.id}`;
        document.getElementById('view-tenant-name').textContent = data.tenant ? data.tenant.name : 'N/A';
        document.getElementById('view-tenant-email').textContent = data.tenant ? data.tenant.email : 'N/A';
        document.getElementById('view-subject').textContent = data.subject;
        document.getElementById('view-message').textContent = data.message;
    }

    // --- Confirm Close Logic ---
    document.getElementById('confirm-close-btn').addEventListener('click', async function() {
        if (!ticketToCloseId) return;

        this.disabled = true;
        this.textContent = 'Closing...';

        try {
            const response = await fetch(`/admin/support-tickets/${ticketToCloseId}/close`, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json',
                }
            });

            const data = await response.json();
            if (!response.ok) throw new Error(data.message || 'Failed to close ticket.');
            
            // UI Update on success
            const row = document.getElementById(`ticket-row-${ticketToCloseId}`);
            const badge = document.getElementById(`status-badge-${ticketToCloseId}`);
            const closeButton = row.querySelector('.action-btn.close-ticket');

            row.classList.add('fading-out');
            badge.textContent = 'Closed';
            badge.className = 'badge closed';
            if (closeButton) closeButton.remove();
            
            confirmModal.classList.remove('active');

        } catch (error) {
            console.error('Error closing ticket:', error);
            alert(`Could not close ticket: ${error.message}`);
        } finally {
            this.disabled = false;
            this.textContent = 'Confirm & Close';
            ticketToCloseId = null;
        }
    });
});
</script>
@endpush