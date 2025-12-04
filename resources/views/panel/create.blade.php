@extends('panel.layout.index')

@section('title', 'ایجاد تیکت جدید')

@section('content')
    <div class="content h-100 d-flex flex-column">
        <div class="row flex-grow-1">
            <div class="col-12 d-flex flex-column">
                <!-- Header -->
                <div class="card mb-3 flex-shrink-0">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="mb-0">ایجاد تیکت جدید</h5>
                            <small class="text-muted">لطفاً فرم زیر را تکمیل کنید</small>
                        </div>
                        <div>
                            <span class="badge bg-primary">تیکت جدید</span>
                        </div>
                    </div>
                </div>

                <!-- Create Form -->
                <div class="card flex-grow-1">
                    <div class="card-body">
                        <form action="{{ route('panel.tickets.ajax-store') }}" method="POST" id="ticketCreateForm">
                            @csrf
                            
                            <!-- عنوان تیکت -->
                            <div class="mb-3">
                                <label for="title" class="form-label fw-semibold">
                                    عنوان تیکت
                                    <span class="text-danger">*</span>
                                </label>
                                <input 
                                    type="text" 
                                    class="form-control @error('title') is-invalid @enderror" 
                                    id="title" 
                                    name="title" 
                                    value="{{ old('title') }}" 
                                    placeholder="مثال: مشکل در اتصال به سرور"
                                    required
                                    minlength="5"
                                    maxlength="191"
                                >
                                @error('title')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                <div class="form-text">حداقل 5 کاراکتر و حداکثر 191 کاراکتر</div>
                            </div>

                            <!-- دپارتمان -->
                            <div class="mb-3">
                                <label for="department_id" class="form-label fw-semibold">
                                    دپارتمان
                                    <span class="text-danger">*</span>
                                </label>
                                <select 
                                    class="form-select @error('department_id') is-invalid @enderror" 
                                    id="department_id" 
                                    name="department_id" 
                                    required
                                >
                                    <option value="">انتخاب دپارتمان...</option>
                                    @foreach($departments as $department)
                                        <option 
                                            value="{{ $department->id }}" 
                                            {{ old('department_id') == $department->id ? 'selected' : '' }}
                                        >
                                            {{ $department->name }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('department_id')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- متن پیام -->
                            <div class="mb-3">
                                <label for="message" class="form-label fw-semibold">
                                    متن پیام
                                    <span class="text-danger">*</span>
                                </label>
                                <textarea 
                                    class="form-control @error('message') is-invalid @enderror" 
                                    id="message" 
                                    name="message" 
                                    rows="8" 
                                    placeholder="توضیحات کامل مشکل یا درخواست خود را بنویسید..."
                                    required
                                    minlength="10"
                                >{{ old('message') }}</textarea>
                                @error('message')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                <div class="form-text">حداقل 10 کاراکتر</div>
                            </div>

                            <!-- فایل ضمیمه (اختیاری) -->
                            <div class="mb-3">
                                <label for="attachment" class="form-label fw-semibold">
                                    فایل ضمیمه
                                    <span class="text-muted">(اختیاری)</span>
                                </label>
                                <div class="border rounded p-3 ticket-upload-area" id="imageUploadArea">
                                    <input 
                                        type="file" 
                                        class="d-none" 
                                        id="attachment" 
                                        name="attachment"
                                        accept="image/*,video/*,.pdf,.doc,.docx,.xls,.xlsx,.zip"
                                    >
                                    <div id="uploadPreview" class="d-none mb-3">
                                        <div class="position-relative d-inline-block">
                                            <img id="previewImage" src="" class="img-thumbnail" style="max-width: 200px; max-height: 200px;">
                                            <button type="button" class="btn btn-sm btn-danger position-absolute top-0 end-0 m-1" id="removeImage">
                                                <i class="ph-x"></i>
                                            </button>
                                        </div>
                                        <div class="mt-2">
                                            <small id="fileInfo" class="text-muted"></small>
                                        </div>
                                    </div>
                                    <button type="button" class="btn btn-outline-primary" id="selectFileBtn">
                                        <i class="ph-paperclip me-2"></i>
                                        انتخاب فایل
                                    </button>
                                    <div class="form-text mt-2">
                                        عکس، ویدیو یا سند • حداکثر 10MB • عکس‌ها به صورت خودکار فشرده می‌شوند
                                    </div>
                                </div>
                                @error('attachment')
                                    <div class="text-danger small mt-1">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- راهنما -->
                            <div class="alert alert-info border-0">
                                <div class="d-flex align-items-start gap-2">
                                    <i class="ph-info fs-4"></i>
                                    <div>
                                        <strong class="d-block mb-1">راهنما:</strong>
                                        <ul class="mb-0 ps-3">
                                            <li>مشکل یا درخواست خود را با جزئیات کامل توضیح دهید</li>
                                            <li>پس از ایجاد تیکت، می‌توانید فایل ضمیمه ارسال کنید</li>
                                            <li>شما از طریق صفحه چت می‌توانید با پشتیبانی گفتگو کنید</li>
                                        </ul>
                                    </div>
                                </div>
                            </div>

                            <!-- دکمه‌ها -->
                            <div class="d-flex justify-content-between align-items-center pt-3 border-top">
                                <a href="{{ route('panel.tickets.index') }}" class="btn btn-light">
                                    <i class="ph-arrow-right me-2"></i>
                                    انصراف
                                </a>
                                <button type="submit" class="btn btn-primary">
                                    <i class="ph-paper-plane-tilt me-2"></i>
                                    ارسال تیکت
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('styles')
<style>
/* سازگاری با Dark Theme */
.ticket-upload-area {
    background-color: var(--body-bg, #f5f5f5);
    border-color: var(--border-color, #ddd) !important;
    transition: all 0.2s ease;
}

[data-color-theme="dark"] .ticket-upload-area {
    background-color: #2d2f33;
    border-color: #404245 !important;
}

.ticket-upload-area:hover {
    border-color: var(--primary, #2196F3) !important;
}

[data-color-theme="dark"] .ticket-upload-area:hover {
    background-color: #32353a;
    border-color: #2196F3 !important;
}

/* Preview image */
#uploadPreview .img-thumbnail {
    background-color: transparent;
    border-color: var(--border-color, #ddd);
}

[data-color-theme="dark"] #uploadPreview .img-thumbnail {
    border-color: #404245;
}

/* Form text in dark mode */
[data-color-theme="dark"] .form-text {
    color: #999 !important;
}

/* Alert info in dark mode */
[data-color-theme="dark"] .alert-info {
    background-color: rgba(33, 150, 243, 0.1);
    border-color: rgba(33, 150, 243, 0.2);
    color: #e0e0e0;
}
</style>
@endpush

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('ticketCreateForm');
    const attachmentInput = document.getElementById('attachment');
    const selectFileBtn = document.getElementById('selectFileBtn');
    const uploadPreview = document.getElementById('uploadPreview');
    const previewImage = document.getElementById('previewImage');
    const removeImage = document.getElementById('removeImage');
    const fileInfo = document.getElementById('fileInfo');
    let compressedFile = null;

    // کلیک روی دکمه انتخاب فایل
    selectFileBtn.addEventListener('click', () => {
        attachmentInput.click();
    });

    // انتخاب فایل
    attachmentInput.addEventListener('change', async function(e) {
        const file = e.target.files[0];
        if (!file) return;

        // چک حجم (10MB)
        if (file.size > 10 * 1024 * 1024) {
            alert('حجم فایل نباید بیش از 10MB باشد');
            attachmentInput.value = '';
            return;
        }

        // اگر عکس بود -> کمپرس
        if (file.type.startsWith('image/')) {
            try {
                selectFileBtn.disabled = true;
                selectFileBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>در حال فشرده‌سازی...';
                
                compressedFile = await compressImage(file);
                const compressPercent = Math.round((1 - compressedFile.size / file.size) * 100);
                
                // پیش‌نمایش
                const reader = new FileReader();
                reader.onload = (e) => {
                    previewImage.src = e.target.result;
                    uploadPreview.classList.remove('d-none');
                    selectFileBtn.classList.add('d-none');
                    fileInfo.textContent = `${compressedFile.name} • ${formatBytes(compressedFile.size)} • فشرده ${compressPercent}%`;
                };
                reader.readAsDataURL(compressedFile);
                
                selectFileBtn.disabled = false;
                selectFileBtn.innerHTML = '<i class="ph-paperclip me-2"></i>انتخاب فایل';
            } catch (err) {
                console.error(err);
                alert('خطا در فشرده‌سازی تصویر');
                selectFileBtn.disabled = false;
                selectFileBtn.innerHTML = '<i class="ph-paperclip me-2"></i>انتخاب فایل';
            }
        } else {
            // غیر عکس (ویدیو، PDF، ...)
            compressedFile = file;
            uploadPreview.classList.remove('d-none');
            selectFileBtn.classList.add('d-none');
            previewImage.src = 'data:image/svg+xml,%3Csvg xmlns="http://www.w3.org/2000/svg" width="200" height="200"%3E%3Ctext x="50%25" y="50%25" text-anchor="middle" dy=".3em" fill="%23666" font-size="48"%3E%F0%9F%93%84%3C/text%3E%3C/svg%3E';
            fileInfo.textContent = `${file.name} • ${formatBytes(file.size)}`;
        }
    });

    // حذف فایل
    removeImage.addEventListener('click', () => {
        attachmentInput.value = '';
        compressedFile = null;
        uploadPreview.classList.add('d-none');
        selectFileBtn.classList.remove('d-none');
        previewImage.src = '';
        fileInfo.textContent = '';
    });

    // ارسال فرم با AJAX
    form.addEventListener('submit', async function(e) {
        e.preventDefault();
        
        const title = document.getElementById('title').value.trim();
        const message = document.getElementById('message').value.trim();
        const department = document.getElementById('department_id').value;
        
        // Validation
        if (!title || title.length < 5) {
            alert('عنوان تیکت باید حداقل 5 کاراکتر باشد');
            return false;
        }
        
        if (!department) {
            alert('لطفاً دپارتمان را انتخاب کنید');
            return false;
        }
        
        if (!message || message.length < 10) {
            alert('متن پیام باید حداقل 10 کاراکتر باشد');
            return false;
        }

        // ساخت FormData
        const formData = new FormData();
        formData.append('_token', document.querySelector('input[name="_token"]').value);
        formData.append('title', title);
        formData.append('department_id', department);
        formData.append('message', message);
        
        // اضافه کردن فایل (کمپرس شده یا اصلی)
        if (compressedFile) {
            formData.append('attachment', compressedFile, compressedFile.name);
        }
        
        // غیرفعال کردن دکمه ارسال
        const submitBtn = form.querySelector('button[type="submit"]');
        const originalText = submitBtn.innerHTML;
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>در حال ارسال...';
        
        // ارسال AJAX
        try {
            const response = await fetch(form.action, {
                method: 'POST',
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });
            
            if (response.ok) {
                const result = await response.json();
                if (result.success) {
                    // نمایش پیام موفقیت
                    showSuccessToast(result.message || 'تیکت با موفقیت ایجاد شد');
                    // ریدایرکت
                    setTimeout(() => {
                        window.location.href = result.data?.redirect_url || '{{ route("panel.tickets.index") }}';
                    }, 500);
                } else {
                    throw new Error(result.message || 'خطا در ذخیره‌سازی');
                }
            } else {
                const error = await response.json();
                let errorMsg = 'خطا در ذخیره‌سازی';
                if (error.errors) {
                    errorMsg = Object.values(error.errors).flat().join('\n');
                } else if (error.message) {
                    errorMsg = error.message;
                }
                showErrorToast(errorMsg);
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalText;
            }
        } catch (err) {
            console.error(err);
            showErrorToast(err.message || 'خطا در ارسال درخواست');
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalText;
        }
    });

    // تابع کمپرس تصویر
    async function compressImage(file, maxWidth = 1920, maxHeight = 1080, quality = 0.8) {
        return new Promise((resolve, reject) => {
            const reader = new FileReader();
            reader.readAsDataURL(file);
            reader.onload = (event) => {
                const img = new Image();
                img.src = event.target.result;
                img.onload = () => {
                    let width = img.width;
                    let height = img.height;

                    // محاسبه ابعاد جدید
                    if (width > maxWidth) {
                        height = (height * maxWidth) / width;
                        width = maxWidth;
                    }
                    if (height > maxHeight) {
                        width = (width * maxHeight) / height;
                        height = maxHeight;
                    }

                    const canvas = document.createElement('canvas');
                    canvas.width = width;
                    canvas.height = height;
                    const ctx = canvas.getContext('2d');
                    ctx.drawImage(img, 0, 0, width, height);

                    canvas.toBlob(
                        (blob) => {
                            if (!blob) {
                                reject(new Error('Canvas to Blob failed'));
                                return;
                            }
                            const compressedFile = new File([blob], file.name, {
                                type: 'image/jpeg',
                                lastModified: Date.now(),
                            });
                            resolve(compressedFile);
                        },
                        'image/jpeg',
                        quality
                    );
                };
                img.onerror = reject;
            };
            reader.onerror = reject;
        });
    }

    // تبدیل بایت به فرمت خوانا
    function formatBytes(bytes, decimals = 2) {
        if (bytes === 0) return '0 Bytes';
        const k = 1024;
        const dm = decimals < 0 ? 0 : decimals;
        const sizes = ['Bytes', 'KB', 'MB', 'GB'];
        const i = Math.floor(Math.log(bytes) / Math.log(k));
        return parseFloat((bytes / Math.pow(k, i)).toFixed(dm)) + ' ' + sizes[i];
    }
    
    // Toast helper functions
    function showSuccessToast(message) {
        if (typeof new_noty === 'function') {
            new_noty({text: message, type: 'success'});
        } else if (window.showToast) {
            window.showToast('success', message);
        } else {
            console.log('✅ ' + message);
        }
    }
    
    function showErrorToast(message) {
        if (typeof new_noty === 'function') {
            new_noty({text: message, type: 'error'});
        } else if (window.showToast) {
            window.showToast('error', message);
        } else {
            alert(message);
        }
    }
});
</script>
@endpush
