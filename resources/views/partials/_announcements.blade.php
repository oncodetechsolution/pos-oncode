{{-- This partial is now "dumb" and simply renders what it's given. --}}
{{-- The logic to hide read items is handled by CSS on non-notification pages. --}}

@if($announcements->isNotEmpty())
    {{-- Use @once to ensure the stylesheet is only loaded once per page render --}}
    @once
        <link rel="stylesheet" href="{{ asset('css/announcements.css') }}">
        <style>
            /* This style will only apply on pages that are NOT the notifications page */
            body:not(.page-notifications) .announcement-banner.read {
                display: none;
            }
        </style>
    @endonce

    <div class="tenant-announcements-container screen-only">
        @foreach($announcements as $ann)
            @php($isRead = $ann->isRead())
            <div class="announcement-banner level-{{ $ann->level }} {{ $isRead ? 'read' : 'unread' }}">
                <div class="text">
                    <div class="announcement-title"><strong>{{ $ann->title }}</strong></div>
                    <div class="announcement-body">{!! nl2br(e($ann->body)) !!}</div>
                    @if($ann->starts_at)
                        <div class="announcement-timing">
                            <small>
                                <strong>From:</strong> {{ $ann->starts_at->format('M d, Y, h:i A') }}
                                @if($ann->ends_at)
                                    <span class="separator">|</span>
                                    <strong>To:</strong> {{ $ann->ends_at->format('M d, Y, h:i A') }}
                                @endif
                            </small>
                        </div>
                    @endif
                </div>
                <div class="actions">
                    @if(!$isRead)
                        <form method="POST" action="{{ route('tenant.announcements.mark-read', $ann) }}">
                            @csrf
                            <button type="submit" class="mark-read">Mark as read</button>
                        </form>
                    @else
                        <span class="badge">Read</span>
                    @endif
                </div>
            </div>
        @endforeach
    </div>
@endif