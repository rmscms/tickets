@extends('panel.layout.index')

@section('title', 'تیکت #' . $ticket->id)

@section('content')
    <div class="content h-100 d-flex flex-column">
        <div class="row flex-grow-1">
            <div class="col-12 d-flex flex-column">
                <!-- Header -->
                <div class="card mb-3 flex-shrink-0">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <div class="d-flex align-items-center">
                            <a href="{{ route('panel.tickets.index') }}" class="btn btn-light btn-icon me-3">
                                <i class="ph-arrow-right"></i>
                            </a>
                            <div>
                                <h5 class="mb-0">{{ $ticket->title }}</h5>
                                <small class="text-muted">
                                    {{ $ticket->department->name ?? 'بدون دپارتمان' }}
                                </small>
                            </div>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            @if($ticket->status)
                                <span class="badge" style="background-color: {{ $ticket->status->color ?? '#6c757d' }}; color: white;">
                                    {{ $ticket->status->name }}
                                </span>
                            @endif
                            @if($ticket->open)
                                <span class="badge bg-success">🟢 باز</span>
                            @else
                                <span class="badge bg-secondary">🔒 بسته</span>
                            @endif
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
                                        $isSystemMessage = !$detail->admin_id && !$detail->user_id;
                                        $isAdmin = $detail->isByAdmin();
                                        $senderName = $detail->sender_name;
                                        $senderAvatar = $detail->sender_avatar ?? asset('panel/images/default-avatar.png');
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
                                                        <!-- Image (tap-to-expand) -->
                                                        <img src="{{ $detail->attachment_url }}" class="rounded chat-image" alt="تصویر" data-image-url="{{ $detail->attachment_url }}" style="max-width: 250px; max-height: 300px; object-fit: cover; cursor: pointer;">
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
                                                {{ $createdAt }}
                                                @if(!$isAdmin)
                                                    <i class="ph-checks text-primary ms-1"></i>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                    @endif
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <!-- Reply Form -->
                    @if($ticket->open)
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
                                    <div>
                                        <input type="file" id="attachmentInput" name="attachment" class="d-none" accept="image/*,video/*,.pdf,.doc,.docx,.xls,.xlsx,.zip">
                                        <button type="button" class="btn btn-light btn-icon border-transparent rounded-pill btn-sm" id="attachBtn" title="ارسال فایل">
                                            <i class="ph-paperclip"></i>
                                        </button>
                                    </div>

                                    <button type="submit" class="btn btn-primary" id="sendBtn">
                                        ارسال
                                        <i class="ph-paper-plane-tilt ms-2"></i>
                                    </button>
                                </div>
                            </form>
                        </div>
                    @else
                        <div class="card-footer">
                            <div class="alert alert-warning mb-0">
                                <i class="ph-warning me-2"></i>
                                این تیکت بسته شده است. برای ادامه گفتگو، تیکت جدیدی ایجاد کنید.
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection

@push('styles')
<style>
/* Chat images */
.chat-image { max-width: 250px; max-height: 300px; object-fit: cover; cursor: pointer; }

/* Telegram-style Chat Messages */
/* پیام کاربر (سمت راست) - آبی روشن */
.media-chat-item:not(.media-chat-item-reverse) .media-chat-message {
    background-color: #E3F2FD !important; /* آبی خیلی روشن تلگرام */
    border-radius: 12px;
    padding: 10px 14px;
    box-shadow: 0 1px 2px rgba(0,0,0,0.08);
}

/* پیام ادمین (سمت چپ) - خاکستری روشن */
.media-chat-item.media-chat-item-reverse .media-chat-message {
    background-color: #F5F5F5 !important;
    color: var(--bs-body-color, #212529) !important;
    border-radius: 12px;
    padding: 10px 14px;
    box-shadow: 0 1px 2px rgba(0,0,0,0.08);
}

/* تضمین خوانایی در لایت‌تم برای هر پیام */
.media-chat-message { color: var(--bs-body-color, #212529); }

/* Dark Mode */
[data-color-theme="dark"] .media-chat-item:not(.media-chat-item-reverse) .media-chat-message {
    background-color: #3F4246 !important;
}

[data-color-theme="dark"] .media-chat-item.media-chat-item-reverse .media-chat-message {
    background-color: #3F4246 !important;
}

/* Force readable chat text color in dark theme */
[data-color-theme="dark"] .media-chat-message > .mb-2 {
    color: #fff !important;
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
</style>
@endpush

@push('scripts')
<!-- Image Expand Modal -->
<div class="modal fade" id="imageExpandModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-fullscreen-md-down modal-lg modal-dialog-centered">
        <div class="modal-content bg-dark">
            <div class="modal-body p-0 d-flex align-items-center justify-content-center">
                <img id="expandedImage" src="#" alt="image" style="max-width: 100%; max-height: 90vh; object-fit: contain; cursor: pointer;" />
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    console.log('🎫 Ticket chat JS loaded');
    
    const attachBtn = document.getElementById('attachBtn');
    const attachmentInput = document.getElementById('attachmentInput');
    const attachmentPreview = document.getElementById('attachmentPreview');
    const attachmentName = document.getElementById('attachmentName');
    const removeAttachment = document.getElementById('removeAttachment');
    
    console.log('Elements found:', {
        attachBtn: !!attachBtn,
        attachmentInput: !!attachmentInput,
        attachmentPreview: !!attachmentPreview
    });
    
    // دکمه انتخاب فایل
    if (attachBtn && attachmentInput) {
        attachBtn.addEventListener('click', function(e) {
            e.preventDefault();
            console.log('📎 Attach button clicked');
            attachmentInput.click();
        });
    }
    
    // تغییر فایل
    if (attachmentInput) {
        attachmentInput.addEventListener('change', function(e) {
            const file = e.target.files[0];
            console.log('📁 File selected:', file?.name);
            
            if (file) {
                const attachmentSize = document.getElementById('attachmentSize');
                const imagePreviewContainer = document.getElementById('imagePreviewContainer');
                const previewImage = document.getElementById('previewImage');
                
                // نمایش نام و حجم فایل
                if (attachmentName) {
                    attachmentName.textContent = file.name;
                }
                if (attachmentSize) {
                    attachmentSize.textContent = formatBytes(file.size);
                }
                
                // اگر تصویر بود، پیش‌نمایش نشون بده
                if (file.type.startsWith('image/')) {
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        if (previewImage) {
                            previewImage.src = e.target.result;
                        }
                        if (imagePreviewContainer) {
                            imagePreviewContainer.classList.remove('d-none');
                        }
                    };
                    reader.readAsDataURL(file);
                } else {
                    // اگر تصویر نبود، پیش‌نمایش رو مخفی کن
                    if (imagePreviewContainer) {
                        imagePreviewContainer.classList.add('d-none');
                    }
                }
                
                if (attachmentPreview) {
                    attachmentPreview.style.display = 'block';
                }
            }
        });
    }
    
    // حذف فایل
    if (removeAttachment) {
        removeAttachment.addEventListener('click', function() {
            console.log('🗑️ Remove attachment clicked');
            if (attachmentInput) {
                attachmentInput.value = '';
            }
            if (attachmentPreview) {
                attachmentPreview.style.display = 'none';
            }
            const imagePreviewContainer = document.getElementById('imagePreviewContainer');
            const previewImage = document.getElementById('previewImage');
            if (imagePreviewContainer) {
                imagePreviewContainer.classList.add('d-none');
            }
            if (previewImage) {
                previewImage.src = '';
            }
        });
    }
    
    // Tap-to-expand image handlers
    (function(){
        const chatImages = document.querySelectorAll('.chat-image');
        const modalEl = document.getElementById('imageExpandModal');
        const fullImg = document.getElementById('expandedImage');
        if (modalEl && fullImg && chatImages.length){
            const modal = new bootstrap.Modal(modalEl, { keyboard:true, backdrop:true });
            chatImages.forEach(img => img.addEventListener('click', function(){
                const src = this.getAttribute('data-image-url');
                if (!src) return;
                fullImg.src = src;
                modal.show();
            }));
            fullImg.addEventListener('click', ()=>{ try { modal.hide(); } catch(_){} });
        }
    })();

    // ارسال فرم
    const replyForm = document.getElementById('replyForm');
    const messageInput = document.getElementById('messageInput');
    const sendBtn = document.getElementById('sendBtn');
    
    if (replyForm) {
        replyForm.addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const message = messageInput?.value?.trim();
            if (!message) {
                showToast('❌ لطفاً پیام خود را وارد کنید', 'error');
                return;
            }
            
            const formData = new FormData(replyForm);
            
            // غیرفعال کردن دکمه
            if (sendBtn) {
                sendBtn.disabled = true;
                sendBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>در حال ارسال...';
            }
            
            try {
                const response = await fetch('{{ route('panel.tickets.reply', $ticket->id) }}', {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: formData,
                });
                
                const data = await response.json();
                
                if (data.success) {
                    showToast(data.message || '✅ پاسخ با موفقیت ارسال شد', 'success');
                    
                    // پاک کردن فرم
                    if (messageInput) messageInput.value = '';
                    if (attachmentInput) attachmentInput.value = '';
                    if (attachmentPreview) attachmentPreview.style.display = 'none';
                    
                    // رفرش صفحه
                    setTimeout(() => {
                        location.reload();
                    }, 500);
                } else {
                    showToast(data.message || '❌ خطا در ارسال پاسخ', 'error');
                }
            } catch (error) {
                console.error('Error:', error);
                showToast('❌ خطا در ارسال پاسخ', 'error');
            } finally {
                if (sendBtn) {
                    sendBtn.disabled = false;
                    sendBtn.innerHTML = 'ارسال <i class="ph-paper-plane-tilt ms-2"></i>';
                }
            }
        });
    }
    
    // اسکرول به آخرین پیام
    const chatContainer = document.getElementById('chatContainer');
    if (chatContainer) {
        chatContainer.scrollTop = chatContainer.scrollHeight;
    }
    
    // تابع نمایش Toast
    function showToast(message, type = 'info') {
        if (typeof new_noty === 'function') {
            new_noty({text: message, type: type});
        } else {
            console.log(`[${type}] ${message}`);
        }
    }
    
    // تابع فرمت کردن حجم فایل
    function formatBytes(bytes, decimals = 2) {
        if (bytes === 0) return '0 بایت';
        const k = 1024;
        const dm = decimals < 0 ? 0 : decimals;
        const sizes = ['بایت', 'کیلوبایت', 'مگابایت', 'گیگابایت'];
        const i = Math.floor(Math.log(bytes) / Math.log(k));
        return parseFloat((bytes / Math.pow(k, i)).toFixed(dm)) + ' ' + sizes[i];
    }
});
</script>
@endpush
