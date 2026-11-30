@php
    $approvedBannerImage = '/design/gulzoda/assets/approved-atelier-reference.png';
    $bannerImage = \App\Support\UploadedMedia::url($formData['image'] ?? null) ?: $approvedBannerImage;
    $usesApprovedBanner = $bannerImage === $approvedBannerImage;
    $bannerVisible = session()->hasOldInput() ? old('is_active', false) : ($formData['is_active'] ?? true);
@endphp
<aside class="admin-banner-preview" aria-labelledby="banner-preview-heading" data-banner-preview data-current-image="{{ $bannerImage }}" data-approved-image="{{ $approvedBannerImage }}">
    <div class="admin-banner-preview-head">
        <h2 id="banner-preview-heading">Taxminiy ko‘rinish</h2>
        <p>Matn yoki rasmni o‘zgartirsangiz, shu yerda ko‘rinadi.</p>
    </div>
    <div class="admin-banner-mock">
        <div class="admin-banner-visual">
            <div class="admin-banner-reference" data-banner-reference @if (!$usesApprovedBanner) hidden @endif>
                <div class="admin-banner-reference-crop"><img src="{{ $approvedBannerImage }}" alt="Tasdiqlangan bordo libosli banner" width="921" height="1708"></div>
            </div>
            <img class="admin-banner-photo" data-banner-photo src="{{ $bannerImage }}" alt="Banner rasmi" @if ($usesApprovedBanner) hidden @endif>
        </div>
        <div class="admin-banner-mock-copy">
            <span class="admin-banner-mock-eyebrow" data-banner-text="subtitle">{{ old('subtitle', $formData['subtitle'] ?? 'GULZODA ATELYESI') }}</span>
            <strong class="admin-banner-mock-title" data-banner-text="title">{{ old('title', $formData['title'] ?? '') }}</strong>
            <p data-banner-text="content">{{ old('content', $formData['content'] ?? '') }}</p>
            <div class="admin-banner-mock-buttons" aria-hidden="true">
                <span data-banner-text="primary_label">{{ old('primary_label', $formData['primary_label'] ?? 'Katalogni ko‘rish') }}</span>
                <span data-banner-text="secondary_label">{{ old('secondary_label', $formData['secondary_label'] ?? 'Kashta buyurtmasi') }}</span>
            </div>
        </div>
    </div>
    <p class="admin-banner-hidden-note" data-banner-hidden @if ($bannerVisible) hidden @endif>Banner saytda yashiriladi.</p>
    <p class="admin-banner-preview-note">O‘zgarishlar <strong>Saqlash</strong> tugmasini bosgandan keyin saytga chiqadi.</p>
</aside>
