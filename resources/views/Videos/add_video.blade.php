@extends('Layouts.master')
@section('link')
    <style>
        .insta-box {
            border: 1px solid color-mix(in srgb, var(--default-color), transparent 80%);
            border-radius: 12px;
            padding: 16px 20px;
        }

        .insta-question {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            font-weight: 600;
        }

        .insta-icon {
            color: #e1306c;
            margin-left: 6px;
        }

        .insta-choices {
            display: flex;
            gap: 8px;
        }

        .insta-choice {
            min-width: 72px;
            padding: 8px 20px;
            text-align: center;
            cursor: pointer;
            border: 1px solid color-mix(in srgb, var(--default-color), transparent 75%);
            border-radius: 10px;
        }

        .btn-check:checked+.insta-choice {
            background-color: var(--accent-color);
            border-color: var(--accent-color);
            color: var(--contrast-color);
        }

        .btn-check:focus-visible+.insta-choice {
            outline: 3px solid color-mix(in srgb, var(--accent-color), transparent 60%);
        }

        .insta-label {
            font-weight: 600;
            margin-bottom: 6px;
        }

        .insta-caption {
            border-radius: 12px;
            padding: 12px 16px;
            background-color: var(--surface-color);
            color: var(--default-color);
        }

        .insta-hint {
            display: flex;
            justify-content: space-between;
            gap: 12px;
            margin-top: 6px;
            font-size: 13px;
            color: color-mix(in srgb, var(--default-color), transparent 35%);
        }
    </style>
@endsection
@section('content')

    <!-- Contact Section -->
    <section id="contact" class="contact section">
        <div class="col-lg-8 offset-lg-2 text-center">
            <div class="section-title">
                <h3>
                    @if (!isset($editVideo)) Add @else Update @endif
                    <span class="orange-text">Video</span>
                </h3>
            </div>
        </div>
       
        <div class="container my-5" style="direction: rtl; text-align: right">
          <div class="row justify-content-center">
            <div class="col-14 col-md-10 col-lg-8">
                
                <div class="form-container">
                    <h3>{{ isset($editVideo) ? 'نموذج تعديل الفيديو' : 'نموذج إضافة فيديو' }}</h3>

                    @if (isset($editVideo))
                        <div class="text-start">
                            <a href="{{ url()->previous() }}">
                                <i class="bi bi-arrow-left fs-4 text-dark"></i>
                            </a>
                        </div>
                    @endif

                    <form id="dataForm" action="{{ url('/add-video/' . ($productID ?? '')) }}"
                        method="POST" enctype="multipart/form-data">
                        @csrf
                        
                        <!-- عرض اسم المنتج (قراءة فقط) إذا كان موجوداً -->
                        @if(isset($productName))
                        <div class="form-floating mb-3">
                            <input type="text" class="form-control" id="product_name" value="{{ $productName }}" readonly style="background-color: #e9ecef;">
                            <label for="product_name">المنتج المرتبط بالفيديو</label>
                        </div>
                        @endif

                        <!-- حقل رفع الفيديو -->
                        <div class="form-floating mb-3">
                            <input type="file" class="form-control" id="video_file" name="video_file" 
                                   accept="video/*" {{ isset($editVideo) ? '' : 'required' }}>
                            <label for="video_file">اختر ملف الفيديو</label>
                            
                            @if(isset($editVideo))
                                <div class="mt-2 text-muted small">
                                    <i class="bi bi-info-circle"></i> اترك الحقل فارغاً إذا كنت لا تريد تغيير الفيديو الحالي.
                                </div>
                            @endif

                            @error('video_file')
                                <div class="form-error text-danger mt-1">
                                    <i class="bi bi-exclamation-circle"></i>
                                    {{ $message }}
                                </div>
                            @enderror
                        </div>

                        <!-- سؤال النشر على إنستغرام -->
                        @if (!isset($editVideo))
                            <div class="insta-box mb-4">
                                <div class="insta-question">
                                    <span><i class="bi bi-instagram insta-icon"></i> هل تريد نشر الريلز على إنستغرام؟</span>

                                    <div class="insta-choices">
                                        <input type="radio" class="btn-check" name="publish_instagram" id="insta_yes"
                                            value="1" autocomplete="off" @checked(old('publish_instagram') === '1')>
                                        <label class="insta-choice" for="insta_yes">نعم</label>

                                        <input type="radio" class="btn-check" name="publish_instagram" id="insta_no"
                                            value="0" autocomplete="off" @checked(old('publish_instagram', '0') !== '1')>
                                        <label class="insta-choice" for="insta_no">لا</label>
                                    </div>
                                </div>

                                <!-- يظهر فقط عند اختيار نعم -->
                                <div id="insta_details" class="mt-3" style="display: none">
                                    <label for="instagram_caption" class="insta-label">معلومات الريلز</label>
                                    <textarea class="form-control insta-caption" id="instagram_caption" name="instagram_caption"
                                        rows="6" maxlength="2200"
                                        placeholder="مثال: عباية كريب بتطريز يدوي، متوفرة بكل المقاسات. اطلبيها الآن من متجرنا #عبايات">{{ old('instagram_caption') }}</textarea>

                                    <div class="insta-hint">
                                        <span>هذا النص سيظهر كوصف للفيديو في إنستغرام</span>
                                        <span dir="ltr" class="text-nowrap"><span id="insta_count">0</span> / 2200</span>
                                    </div>

                                    @error('instagram_caption')
                                        <div class="form-error text-danger mt-1">
                                            <i class="bi bi-exclamation-circle"></i>
                                            {{ $message }}
                                        </div>
                                    @enderror
                                </div>
                            </div>
                        @endif

                        <!-- الأزرار -->
                        <div class="d-grid" style="direction: ltr">
                            <button type="button" class="btn-submit" id="saveBtn" onclick="activateLoading('dataForm', 'saveBtn');">
                                @if (!isset($editVideo))
                                    إضافة الفيديو <i class="bi bi-plus ms-2"></i>
                                @else
                                    تحديث الفيديو <i class="bi bi-pencil-square ms-2"></i>
                                @endif
                            </button>
                        </div>
                    </form>
                </div>

            </div> 
          </div> 
        </div>
    </section>
@endsection

@section('jsfile')
    <script>
        (function () {
            const yes = document.getElementById('insta_yes');
            const no = document.getElementById('insta_no');
            const details = document.getElementById('insta_details');
            const caption = document.getElementById('instagram_caption');
            const count = document.getElementById('insta_count');
            if (!yes || !no) return;

            // إظهار حقل المعلومات عند "نعم" وجعله مطلوباً، وإخفاؤه عند "لا"
            function toggleDetails() {
                details.style.display = yes.checked ? 'block' : 'none';
                caption.required = yes.checked;
            }

            function updateCount() {
                count.textContent = caption.value.length;
            }

            yes.addEventListener('change', function () {
                toggleDetails();
                caption.focus();
            });
            no.addEventListener('change', toggleDetails);
            caption.addEventListener('input', updateCount);

            toggleDetails();
            updateCount();
        })();
    </script>
@endsection
