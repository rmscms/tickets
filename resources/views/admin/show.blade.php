@extends('cms::admin.layout.index')

@section('title', 'تیکت #' . $ticket->id)

@section('content')
    <div class="content h-100 d-flex flex-column">
        <div class="row flex-grow-1">
            <div class="col-12 d-flex flex-column">
                <!-- Header -->
                <div class="card mb-3 flex-shrink-0">
                    <div class="card-header">
                        <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
                            <div class="d-flex align-items-center flex-grow-1 min-w-0">
                                <a href="{{ route('admin.tickets.index') }}" class="btn btn-light btn-icon me-2 flex-shrink-0">
                                    <i class="ph-arrow-right"></i>
                                </a>
                                <div class="flex-grow-1 min-w-0">
                                    <h5 class="mb-1 text-truncate">{{ $ticket->title }}</h5>
                                    <small class="text-muted d-block text-truncate">
                                        {{ $ticket->user->name ?? 'نامشخص' }}<span class="d-none d-sm-inline"> - {{ $ticket->user->mobile ?? '' }}</span>
                                    </small>
                                </div>
                            </div>
                            <div class="d-flex align-items-center gap-1 flex-shrink-0">
                                @if($ticket->open)
                                    <span class="badge bg-success bg-opacity-10 text-success border border-success d-none d-md-inline">🟢 باز</span>
                                    <span class="badge bg-success bg-opacity-10 text-success border border-success d-md-none">🟢</span>
                                @else
                                    <span class="badge bg-secondary bg-opacity-10 text-secondary border border-secondary d-none d-md-inline">🔒 بسته</span>
                                    <span class="badge bg-secondary bg-opacity-10 text-secondary border border-secondary d-md-none">🔒</span>
                                @endif
                                <div class="dropdown">
                                    <a href="#" class="btn btn-flat-dark btn-icon btn-sm" data-bs-toggle="dropdown" style="background-color: rgba(0,0,0,0.05);">
                                        <i class="ph-dots-three-outline"></i>
                                    </a>
                                    <div class="dropdown-menu dropdown-menu-end">
                                        @if($ticket->status)
                                            <div class="dropdown-header">
                                                <span class="badge" style="background-color: {{ $ticket->status->color ?? '#6c757d' }}; color: white;">
                                                    {{ $ticket->status->name }}
                                                </span>
                                            </div>
                                        @endif
                                        @if($ticket->department)
                                            <div class="dropdown-item-text">
                                                <small class="text-muted">دپارتمان:</small> <span class="badge bg-info">{{ $ticket->department->name }}</span>
                                            </div>
                                            <div class="dropdown-divider"></div>
                                        @endif
                                        <a href="{{ route('admin.users.login',['user'=> $ticket->user_id]) }}" class="dropdown-item" target="_blank">
                                            <i class="ph-sign-in me-2"></i>
                                            ورود به پنل کاربر
                                        </a>
                                        <div class="dropdown-divider"></div>
                                        <a href="#" class="dropdown-item js-change-status" data-bs-toggle="modal" data-bs-target="#statusModal">
                                            <i class="ph-arrows-clockwise me-2"></i>
                                            تغییر وضعیت
                                        </a>
                                        <a href="#" class="dropdown-item js-assign-admin" data-bs-toggle="modal" data-bs-target="#assignModal">
                                            <i class="ph-user-plus me-2"></i>
                                            ارجاع به ادمین
                                        </a>
                                        <div class="dropdown-divider"></div>
                                        @if($ticket->open)
                                            <a href="#" class="dropdown-item text-danger js-close-ticket">
                                                <i class="ph-x-circle me-2"></i>
                                                بستن تیکت
                                            </a>
                                        @else
                                            <a href="#" class="dropdown-item text-success js-reopen-ticket">
                                                <i class="ph-check-circle me-2"></i>
                                                باز کردن مجدد
                                            </a>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- آمار کاربر -->
                <div class="card mb-3 flex-shrink-0">
                    <div class="card-body">
                        <div class="row g-3">
                            <!-- اعتبار -->
                            <div class="col-lg-3 col-md-6">
                                <div class="d-flex align-items-center">
                                    <div class="flex-shrink-0">
                                        <div class="bg-success bg-opacity-10 text-success rounded p-3">
                                            <i class="ph-wallet ph-2x"></i>
                                        </div>
                                    </div>
                                    <div class="flex-grow-1 ms-3">
                                        <div class="text-muted small">اعتبار</div>
                                        <h5 class="mb-0 text-success">
                                            {{ number_format($userStats['credit']) }}
                                            <small class="text-muted">تومان</small>
                                        </h5>
                                    </div>
                                </div>
                            </div>

                            <!-- بدهی -->
                            <div class="col-lg-3 col-md-6">
                                <div class="d-flex align-items-center">
                                    <div class="flex-shrink-0">
                                        <div class="bg-{{ $userStats['debt'] > 0 ? 'danger' : 'secondary' }} bg-opacity-10 text-{{ $userStats['debt'] > 0 ? 'danger' : 'secondary' }} rounded p-3">
                                            <i class="ph-{{ $userStats['debt'] > 0 ? 'warning' : 'check-circle' }} ph-2x"></i>
                                        </div>
                                    </div>
                                    <div class="flex-grow-1 ms-3">
                                        <div class="text-muted small">بدهی (قرض)</div>
                                        <h5 class="mb-0 text-{{ $userStats['debt'] > 0 ? 'danger' : 'secondary' }}">
                                            {{ number_format($userStats['debt']) }}
                                            <small class="text-muted">تومان</small>
                                        </h5>
                                    </div>
                                </div>
                            </div>

                            <!-- تعداد اکانت‌ها -->
                            <div class="col-lg-3 col-md-6">
                                <div class="d-flex align-items-center">
                                    <div class="flex-shrink-0">
                                        <div class="bg-primary bg-opacity-10 text-primary rounded p-3">
                                            <i class="ph-shopping-cart ph-2x"></i>
                                        </div>
                                    </div>
                                    <div class="flex-grow-1 ms-3">
                                        <div class="text-muted small">خرید 30 روز</div>
                                        <h5 class="mb-0">
                                            {{ number_format($userStats['accounts_30d']) }}
                                            <small class="text-muted">اکانت</small>
                                        </h5>
                                    </div>
                                </div>
                            </div>

                            <!-- جمع پرداختی‌ها -->
                            <div class="col-lg-3 col-md-6">
                                <div class="d-flex align-items-center">
                                    <div class="flex-shrink-0">
                                        <div class="bg-info bg-opacity-10 text-info rounded p-3">
                                            <i class="ph-credit-card ph-2x"></i>
                                        </div>
                                    </div>
                                    <div class="flex-grow-1 ms-3">
                                        <div class="text-muted small">پرداخت 30 روز</div>
                                        <h5 class="mb-0">
                                            {{ number_format($userStats['payments_30d']) }}
                                            <small class="text-muted">تومان</small>
                                        </h5>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Chat Area -->
                <div class="card flex-grow-1 d-flex flex-column">
                    <div class="card-header flex-shrink-0">
                        <h5 class="mb-0">گفتگو</h5>
                    </div>

                    <div class="card-body d-flex flex-column flex-grow-1 p-0">
                        <div class="media-chat-scrollable flex-grow-1" id="chatContainer" style="overflow-y: auto; padding: 1rem;">
                            <div class="media-chat vstack gap-3">
                                @foreach($ticket->details as $detail)
                                    @php
                                        $isSystemMessage = !$detail->admin_id && !$detail->user_id; // پیام سیستمی
                                        $isAdmin = $detail->isByAdmin();
                                        $senderName = $detail->sender_name;
                                        $senderAvatar = $detail->sender_avatar ?? asset('admin/images/default-avatar.png');
                                        $createdAt = \RMS\Helper\persian_date($detail->created_at, 'l، H:i');
                                    @endphp

                                    @if($isSystemMessage)
                                        <!-- پیام سیستمی -->
                                        <div class="text-center my-3">
                                            <div class="d-inline-block">
                                                <div class="badge bg-secondary bg-opacity-10 text-secondary px-3 py-2 rounded-pill">
                                                    <i class="ph-info me-1"></i>
                                                    {{ $detail->message }}
                                                </div>
                                                <div class="text-muted small mt-1">{{ $createdAt }}</div>
                                            </div>
                                        </div>
                                    @else
                                    <!-- Message -->
                                    <div class="media-chat-item {{ $isAdmin ? 'media-chat-item-reverse' : '' }} hstack align-items-start gap-3">
                                        <div class="d-block">
                                            <img src="{{ $senderAvatar }}" class="w-40px h-40px rounded-pill" alt="{{ $senderName }}">
                                        </div>
                                        <div class="flex-grow-1">
                                            <div class="media-chat-message">
                                                <div class="mb-2">{!! nl2br(e($detail->message)) !!}</div>

                                                @if($detail->hasAttachment())
                                                    @if($detail->attachment_type === 'image')
                                                        <!-- Image with Tap to Expand -->
                                                        <div class="chat-image-container">
                                                            <img src="{{ $detail->attachment_url }}" class="chat-image img-fluid rounded" alt="تصویر" style="max-width: 250px; max-height: 300px; object-fit: cover; cursor: pointer;" data-image-url="{{ $detail->attachment_url }}">
                                                        </div>
                                                    @elseif($detail->attachment_type === 'video')
                                                        <!-- Video -->
                                                        <div class="chat-video-container">
                                                            <video controls class="img-fluid rounded" style="max-width: 400px;">
                                                                <source src="{{ $detail->attachment_url }}" type="video/mp4">
                                                                مرورگر شما از ویدیو پشتیبانی نمی‌کند.
                                                            </video>
                                                        </div>
                                                    @else
                                                        <!-- File -->
                                                        <div class="chat-file-container">
                                                            <a href="{{ $detail->attachment_url }}" download class="d-flex align-items-center p-2 bg-light border rounded text-decoration-none">
                                                                <i class="{{ $detail->attachment_icon }} me-2 fs-4"></i>
                                                                <div class="flex-grow-1">
                                                                    <div class="fw-semibold">{{ basename($detail->attachment) }}</div>
                                                                    <small class="text-muted">فایل ضمیمه</small>
                                                                </div>
                                                                <i class="ph-download text-muted"></i>
                                                            </a>
                                                        </div>
                                                    @endif
                                                @endif
                                            </div>
                                            <div class="fs-sm text-muted mt-2">
                                                <strong>{{ $senderName }}</strong> - {{ $createdAt }}
                                            </div>
                                        </div>
                                    </div>
                                    @endif
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <!-- Reply Form -->
                    <div class="card-footer flex-shrink-0">
                        <form id="replyForm" enctype="multipart/form-data">
                            @csrf
                            <div class="mb-3">
                                <textarea name="message" id="messageInput" class="form-control" rows="3" placeholder="پیام خود را بنویسید..."></textarea>
                            </div>

                            <div class="mb-3" id="attachmentPreview" style="display: none;">
                                <div class="border rounded p-2 bg-light position-relative">
                                    <button type="button" class="btn btn-sm btn-danger position-absolute top-0 end-0 m-2" id="removeAttachment" style="z-index: 10;">
                                        <i class="ph-x"></i>
                                    </button>
                                    <div id="imagePreviewContainer" class="d-none text-center mb-2">
                                        <img id="previewImage" src="" class="img-thumbnail" style="max-width: 200px; max-height: 200px; object-fit: contain;">
                                    </div>
                                    <div class="d-flex align-items-center gap-2">
                                        <i class="ph-paperclip fs-4 text-primary"></i>
                                        <div class="flex-grow-1">
                                            <div class="fw-semibold" id="attachmentName">فایل انتخاب شده</div>
                                            <small class="text-muted" id="attachmentSize"></small>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="d-flex align-items-center justify-content-between">
                                <div class="d-flex gap-2">
                                    <input type="file" id="attachmentInput" name="attachment" class="d-none" accept="image/*,video/*,.pdf,.doc,.docx,.xls,.xlsx,.zip">
                                    <button type="button" class="btn btn-light btn-icon border-transparent rounded-pill btn-sm" id="attachBtn" title="ارسال فایل">
                                        <i class="ph-paperclip"></i>
                                    </button>

                                    <select name="status_id" class="form-select form-select-sm" style="width: auto;">
                                        @foreach($statuses as $status)
                                            <option value="{{ $status->id }}" {{ $ticket->status_id == $status->id ? 'selected' : '' }}>
                                                {{ $status->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                <button type="submit" class="btn btn-primary" id="sendBtn">
                                    ارسال
                                    <i class="ph-paper-plane-tilt ms-2"></i>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Status Change Modal -->
    <div class="modal fade" id="statusModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">تغییر وضعیت تیکت</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <select id="statusSelect" class="form-select">
                        @foreach($statuses as $status)
                            <option value="{{ $status->id }}" {{ $ticket->status_id == $status->id ? 'selected' : '' }}>
                                {{ $status->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">انصراف</button>
                    <button type="button" class="btn btn-primary" id="saveStatus">ذخیره</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Assign Admin Modal -->
    <div class="modal fade" id="assignModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">ارجاع به ادمین</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <select id="adminSelect" class="form-select">
                        <option value=""> -- بدون انتساب --</option>
                        @foreach($admins as $admin)
                            <option value="{{ $admin->id }}" {{ $ticket->admin_id == $admin->id ? 'selected' : '' }}>
                                {{ $admin->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">بستن</button>
                    <button type="button" class="btn btn-primary" id="saveAssign">ذخیره</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Image Expand Modal -->
    <div class="modal fade" id="imageExpandModal" tabindex="-1">
        <div class="modal-dialog modal-fullscreen-md-down modal-lg">
            <div class="modal-content bg-dark">
                <div class="modal-header bg-dark border-secondary">
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body text-center bg-dark p-0 d-flex align-items-center justify-content-center" style="min-height: 400px;">
                    <img id="expandedImage" src="" class="img-fluid" style="max-height: 90vh; object-fit: contain;">
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Image tap-to-expand functionality
    document.querySelectorAll('.chat-image').forEach(function(img) {
        img.addEventListener('click', function() {
            const imageUrl = this.getAttribute('data-image-url');
            const expandedImg = document.getElementById('expandedImage');
            expandedImg.src = imageUrl;
            const modal = new bootstrap.Modal(document.getElementById('imageExpandModal'));
            modal.show();
        });
    });
});
</script>
@endpush

@push('styles')
<style>
/* Telegram-style Chat Messages */
/* پیام ادمین (سمت راست) - آبی روشن */
.media-chat-item.media-chat-item-reverse .media-chat-message {
    background-color: #E3F2FD !important; /* آبی خیلی روشن تلگرام */
    color: #1a1a1a !important; /* متن تیره برای خوانایی */
    border-radius: 12px;
    padding: 10px 14px;
    box-shadow: 0 1px 2px rgba(0,0,0,0.08);
}

/* پیام کاربر (سمت چپ) - خاکستری روشن */
.media-chat-item:not(.media-chat-item-reverse) .media-chat-message {
    background-color: #F5F5F5 !important;
    color: #1a1a1a !important; /* متن تیره برای خوانایی */
    border-radius: 12px;
    padding: 10px 14px;
    box-shadow: 0 1px 2px rgba(0,0,0,0.08);
}

/* Dark Mode */
[data-color-theme="dark"] .media-chat-item .media-chat-message {
    background-color: #3F4246 !important;
    color: #ffffff !important; /* متن روشن برای دارک مود */
}

/* Preview Container */
#attachmentPreview .border {
    background-color: var(--body-bg, #f8f9fa);
    border-color: var(--border-color, #dee2e6) !important;
}

[data-color-theme="dark"] #attachmentPreview .border {
    background-color: #2d2f33;
    border-color: #404245 !important;
}

[data-color-theme="dark"] #attachmentPreview .bg-light {
    background-color: #2d2f33 !important;
}

/* Image Thumbnail */
#attachmentPreview .img-thumbnail {
    background-color: white;
    border-color: var(--border-color, #dee2e6);
}

[data-color-theme="dark"] #attachmentPreview .img-thumbnail {
    background-color: #1a1c1e;
    border-color: #404245;
}

/* Remove Button */
#removeAttachment {
    box-shadow: 0 2px 8px rgba(0,0,0,0.15);
}

#removeAttachment:hover {
    transform: scale(1.1);
    box-shadow: 0 4px 12px rgba(220, 53, 69, 0.3);
}

/* بهینه‌سازی برای موبایل */
.min-w-0 {
    min-width: 0;
}

@media (max-width: 576px) {
    .card-header h5 {
        font-size: 0.95rem;
    }

    .card-header small {
        font-size: 0.75rem;
    }

    .badge {
        font-size: 0.7rem;
        padding: 0.25rem 0.4rem;
    }
}

/* استایل دکمه dropdown برای Dark Mode */
[data-color-theme="dark"] .btn-flat-dark {
    background-color: rgba(255,255,255,0.08) !important;
    color: rgba(255,255,255,0.8) !important;
}

[data-color-theme="dark"] .btn-flat-dark:hover {
    background-color: rgba(255,255,255,0.12) !important;
}
</style>
@endpush

