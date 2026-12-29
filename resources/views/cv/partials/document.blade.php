@php
    $schema = $schema ?? app(\App\Services\Cv\CvSchemaService::class);
    $templateKey = $schema->templateExists($template ?? 'executive') ? $template : 'executive';
    $templateMeta = $schema->templateMeta($templateKey);
    $pairings = $schema->fontPairings();
    $fontPairing = $pairings[$design['font_pairing'] ?? 'jakarta-jakarta'] ?? $pairings['jakarta-jakarta'];
    $ui = $schema->uiStrings($locale ?? 'fr');
    $enabledSections = array_values(array_filter($sections ?? [], fn ($s) => (bool) ($s['enabled'] ?? true)));
    $mainSections = array_values(array_filter($enabledSections, fn ($s) => ($s['column'] ?? 'main') !== 'sidebar'));
    $sidebarSections = array_values(array_filter($enabledSections, fn ($s) => ($s['column'] ?? 'main') === 'sidebar'));

    $summarySection = null;
    $bodyMainSections = $mainSections;
    if ($templateMeta['header_summary'] ?? false) {
        foreach ($mainSections as $idx => $sec) {
            if (($sec['type'] ?? '') === 'summary' && filled($sec['content'] ?? '')) {
                $summarySection = $sec;
                unset($bodyMainSections[$idx]);
                $bodyMainSections = array_values($bodyMainSections);
                break;
            }
        }
    }

    $photoShape = $design['photo_shape'] ?? 'rounded';
    $showPhoto = (bool) ($design['show_photo'] ?? true) && filled($photoUrl ?? null);
    $isDarkSidebar = $schema->isDarkColor($design['sidebar_bg'] ?? '#f5f5e9');
    $dividerClass = 'cv-div-'.($design['divider_style'] ?? 'underline-thin');
    $photoStateClass = $showPhoto ? 'cv-has-photo' : 'cv-no-photo';
    $sheetClasses = trim("cv-sheet cv-tpl-{$templateKey} {$dividerClass} {$photoStateClass}");
@endphp

@include('cv.templates.'.$templateKey, [
    'basics' => $basics,
    'sections' => $enabledSections,
    'mainSections' => $mainSections,
    'bodyMainSections' => $bodyMainSections,
    'summarySection' => $summarySection,
    'sidebarSections' => $sidebarSections,
    'design' => $design,
    'locale' => $locale ?? 'fr',
    'ui' => $ui,
    'photoUrl' => $photoUrl ?? null,
    'showPhoto' => $showPhoto,
    'photoShape' => $photoShape,
    'isDarkSidebar' => $isDarkSidebar,
    'sheetClasses' => $sheetClasses,
    'schema' => $schema,
])
