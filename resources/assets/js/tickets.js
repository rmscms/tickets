(function() {
    'use strict';

    console.log('🎫 Tickets JS loading...');

    // Initialize function
    function initTickets() {
        console.log('🎫 Tickets JS initializing...');
        
        const ticketId = window.RMS?.ticketId;
        const apiEndpoints = window.RMS?.apiEndpoints || {};
        
        const elements = {
            replyForm: document.getElementById('replyForm'),
            messageInput: document.getElementById('messageInput'),
            sendBtn: document.getElementById('sendBtn'),
            attachBtn: document.getElementById('attachBtn'),
            attachmentInput: document.getElementById('attachmentInput'),
            attachmentPreview: document.getElementById('attachmentPreview'),
            attachmentName: document.getElementById('attachmentName'),
            removeAttachment: document.getElementById('removeAttachment'),
            chatContainer: document.getElementById('chatContainer'),
            statusSelect: document.getElementById('statusSelect'),
            saveStatus: document.getElementById('saveStatus'),
            adminSelect: document.getElementById('adminSelect'),
            saveAssign: document.getElementById('saveAssign'),
            closeTicketBtn: document.querySelector('.js-close-ticket'),
            reopenTicketBtn: document.querySelector('.js-reopen-ticket'),
        };

    // Auto scroll to bottom
    function scrollToBottom() {
        if (elements.chatContainer) {
            elements.chatContainer.scrollTop = elements.chatContainer.scrollHeight;
        }
    }

    // Initial scroll
    scrollToBottom();

    // تابع فشرده‌سازی تصویر (بدون افت کیفیت)
    async function compressImage(file) {
        // فقط برای تصاویر
        if (!file.type.startsWith('image/')) {
            return file;
        }

        return new Promise((resolve) => {
            const reader = new FileReader();
            reader.onload = (e) => {
                const img = new Image();
                img.onload = () => {
                    const canvas = document.createElement('canvas');
                    let width = img.width;
                    let height = img.height;
                    
                    // محدود کردن به 1920px حداکثر (برای کیفیت عالی)
                    const maxSize = 1920;
                    if (width > maxSize || height > maxSize) {
                        if (width > height) {
                            height = (height / width) * maxSize;
                            width = maxSize;
                        } else {
                            width = (width / height) * maxSize;
                            height = maxSize;
                        }
                    }
                    
                    canvas.width = width;
                    canvas.height = height;
                    
                    const ctx = canvas.getContext('2d');
                    ctx.drawImage(img, 0, 0, width, height);
                    
                    // تبدیل به blob با کیفیت 0.85 (کیفیت عالی + حجم کم)
                    canvas.toBlob(
                        (blob) => {
                            const compressedFile = new File([blob], file.name, {
                                type: file.type,
                                lastModified: Date.now(),
                            });
                            console.log(`✅ فشرده‌سازی: ${(file.size / 1024 / 1024).toFixed(2)}MB → ${(compressedFile.size / 1024 / 1024).toFixed(2)}MB`);
                            resolve(compressedFile);
                        },
                        file.type,
                        0.85
                    );
                };
                img.src = e.target.result;
            };
            reader.readAsDataURL(file);
        });
    }

    // Handle attachment button
    if (elements.attachBtn && elements.attachmentInput) {
        elements.attachBtn.addEventListener('click', () => {
            elements.attachmentInput.click();
        });

        elements.attachmentInput.addEventListener('change', async (e) => {
            const file = e.target.files[0];
            if (file) {
                // فشرده‌سازی تصویر (فقط برای عکس‌ها)
                const processedFile = await compressImage(file);
                
                // جایگزینی فایل در input
                const dataTransfer = new DataTransfer();
                dataTransfer.items.add(processedFile);
                elements.attachmentInput.files = dataTransfer.files;
                
                elements.attachmentName.textContent = processedFile.name;
                elements.attachmentPreview.style.display = 'block';
            }
        });
    }

    // Remove attachment
    if (elements.removeAttachment) {
        elements.removeAttachment.addEventListener('click', () => {
            elements.attachmentInput.value = '';
            elements.attachmentPreview.style.display = 'none';
        });
    }

    // Handle reply form submission
    if (elements.replyForm) {
        elements.replyForm.addEventListener('submit', async (e) => {
            e.preventDefault();

            const message = elements.messageInput.value.trim();
            if (!message) {
                showToast('لطفاً پیام خود را وارد کنید', 'error');
                return;
            }

            const formData = new FormData(elements.replyForm);
            
            // Disable button
            elements.sendBtn.disabled = true;
            elements.sendBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>در حال ارسال...';

            try {
                const response = await fetch(apiEndpoints.reply, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: formData,
                });

                const data = await response.json();

                if (data.success) {
                    showToast(data.message || 'پاسخ با موفقیت ارسال شد', 'success');
                    
                    // Clear form
                    elements.messageInput.value = '';
                    elements.attachmentInput.value = '';
                    elements.attachmentPreview.style.display = 'none';

                    // Reload page to show new message
                    setTimeout(() => {
                        location.reload();
                    }, 500);
                } else {
                    showToast(data.message || 'خطا در ارسال پاسخ', 'error');
                }
            } catch (error) {
                console.error('Error:', error);
                showToast('خطا در ارسال پاسخ', 'error');
            } finally {
                elements.sendBtn.disabled = false;
                elements.sendBtn.innerHTML = 'ارسال <i class="ph-paper-plane-tilt ms-2"></i>';
            }
        });
    }

    // Handle status change
    if (elements.saveStatus) {
        elements.saveStatus.addEventListener('click', async () => {
            const statusId = elements.statusSelect.value;
            
            if (!statusId) {
                showToast('لطفاً وضعیت را انتخاب کنید', 'error');
                return;
            }

            try {
                const response = await fetch(apiEndpoints.updateStatus, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: JSON.stringify({ status_id: statusId }),
                });

                const data = await response.json();

                if (data.success) {
                    showToast(data.message || 'وضعیت با موفقیت تغییر کرد', 'success');
                    // Close modal
                    const modal = bootstrap.Modal.getInstance(document.getElementById('statusModal'));
                    if (modal) modal.hide();
                    setTimeout(() => location.reload(), 500);
                } else {
                    showToast(data.message || 'خطا در تغییر وضعیت', 'error');
                }
            } catch (error) {
                console.error('Error:', error);
                showToast('خطا در تغییر وضعیت', 'error');
            }
        });
    }

    // Handle assign admin
    if (elements.saveAssign) {
        elements.saveAssign.addEventListener('click', async () => {
            const adminId = elements.adminSelect.value;
            if (!adminId) {
                showToast('لطفاً ادمین را انتخاب کنید', 'error');
                return;
            }

            try {
                const response = await fetch(apiEndpoints.assign, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: JSON.stringify({ admin_id: adminId }),
                });

                const data = await response.json();

                if (data.success) {
                    showToast(data.message || 'تیکت با موفقیت ارجاع شد', 'success');
                    // Close modal
                    const modal = bootstrap.Modal.getInstance(document.getElementById('assignModal'));
                    if (modal) modal.hide();
                    setTimeout(() => location.reload(), 500);
                } else {
                    showToast(data.message || 'خطا در ارجاع تیکت', 'error');
                }
            } catch (error) {
                console.error('Error:', error);
                showToast('خطا در ارجاع تیکت', 'error');
            }
        });
    }

    // Handle close ticket
    if (elements.closeTicketBtn) {
        elements.closeTicketBtn.addEventListener('click', async (e) => {
            e.preventDefault();
            e.stopPropagation();
            
            // Use confirmAction from plugin
            if (typeof window.confirmAction !== 'function') {
                alert('خطا: Plugin confirm-modal لود نشده است!');
                return;
            }
            
            const confirmed = await window.confirmAction(
                'بستن تیکت',
                'آیا از بستن این تیکت اطمینان دارید؟',
                {
                    icon: 'ph-lock',
                    confirmText: 'بله، ببند',
                    confirmClass: 'btn-danger',
                    description: 'تیکت بسته شده و کاربر نمی‌تواند پیام جدید ارسال کند'
                }
            );
            
            if (!confirmed) return;

            try {
                const response = await fetch(apiEndpoints.close, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                });

                const data = await response.json();

                if (data.success) {
                    showToast('تیکت بسته شد', 'success');
                    setTimeout(() => location.reload(), 500);
                } else {
                    showToast('خطا در بستن تیکت', 'error');
                }
            } catch (error) {
                console.error('Error:', error);
                showToast('خطا در بستن تیکت', 'error');
            }
        });
    }

    // Handle reopen ticket
    if (elements.reopenTicketBtn) {
        elements.reopenTicketBtn.addEventListener('click', async (e) => {
            e.preventDefault();
            
            // Use confirmAction from plugin
            if (typeof window.confirmAction !== 'function') {
                alert('خطا: Plugin confirm-modal لود نشده است!');
                return;
            }
            
            const confirmed = await window.confirmAction(
                'بازکردن تیکت',
                'آیا می‌خواهید این تیکت را مجدداً باز کنید؟',
                {
                    icon: 'ph-lock-open',
                    confirmText: 'بله، باز کن',
                    confirmClass: 'btn-success'
                }
            );
            
            if (!confirmed) return;

            try {
                const response = await fetch(apiEndpoints.reopen, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                });

                const data = await response.json();

                if (data.success) {
                    showToast('تیکت مجدداً باز شد', 'success');
                    setTimeout(() => location.reload(), 500);
                } else {
                    showToast('خطا در باز کردن تیکت', 'error');
                }
            } catch (error) {
                console.error('Error:', error);
                showToast('خطا در باز کردن تیکت', 'error');
            }
        });
    }

    // Helper function for toast notifications
    function showToast(message, type = 'info') {
        if (typeof new_noty === 'function') {
            new_noty({text: message, type: type});
        } else if (typeof window.showToast === 'function') {
            window.showToast(message, type);
        } else {
            console.log(`[${type}] ${message}`);
        }
    }
    
    // Helper function for formatting file size
    function formatBytes(bytes, decimals = 2) {
        if (bytes === 0) return '0 بایت';
        const k = 1024;
        const dm = decimals < 0 ? 0 : decimals;
        const sizes = ['بایت', 'کیلوبایت', 'مگابایت', 'گیگابایت'];
        const i = Math.floor(Math.log(bytes) / Math.log(k));
        return parseFloat((bytes / Math.pow(k, i)).toFixed(dm)) + ' ' + sizes[i];
    }
    
    // Enhanced attachment handling with image preview
    if (elements.attachmentInput) {
        elements.attachmentInput.addEventListener('change', function(e) {
            const file = e.target.files[0];
            
            if (file) {
                // Show file name and size
                if (elements.attachmentName) {
                    elements.attachmentName.textContent = file.name;
                }
                
                const sizeElement = document.getElementById('attachmentSize');
                if (sizeElement) {
                    sizeElement.textContent = formatBytes(file.size);
                }
                
                // Show image preview if it's an image
                if (file.type.startsWith('image/')) {
                    const reader = new FileReader();
                    const previewImage = document.getElementById('previewImage');
                    const imagePreviewContainer = document.getElementById('imagePreviewContainer');
                    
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
                    const imagePreviewContainer = document.getElementById('imagePreviewContainer');
                    if (imagePreviewContainer) {
                        imagePreviewContainer.classList.add('d-none');
                    }
                }
            }
        });
    }
    }

    // Initialize on DOM ready
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initTickets);
    } else {
        initTickets();
    }
})();
